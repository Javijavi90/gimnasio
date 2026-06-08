<?php
/**
 * Lógica compartida de inscripciones (admin y portal público).
 * Compatible con PHP 8.4
 */

if (!function_exists('gym_crear_notificaciones')) {
    function gym_crear_notificaciones($db, $inscripcionId, $fecha, $horaInicio) {
        $horasConfig = getConfig($db, 'recordatorio_horas', '24,2');
        foreach (explode(',', $horasConfig) as $h) {
            $h = trim($h);
            if (!is_numeric($h) || (int) $h <= 0) {
                continue;
            }
            $horas = (int) $h;
            $fechaHoraClase = strtotime($fecha . ' ' . $horaInicio);
            $fechaEnvio     = date('Y-m-d H:i:s', $fechaHoraClase - ($horas * 3600));
            try {
                $stmt = $db->prepare("
                    INSERT INTO notificaciones_gym (inscripcion_id, horas_antes, fecha_envio, estado, created_at)
                    VALUES (:iid, :horas, :fe, 'pendiente', NOW())
                ");
                $stmt->execute(array(
                    ':iid'   => $inscripcionId,
                    ':horas' => $horas,
                    ':fe'    => $fechaEnvio,
                ));
            } catch (Exception $e) {
                error_log('[GymApp inscripciones] crear_notificaciones: ' . $e->getMessage());
            }
        }
    }
}

if (!function_exists('gym_dia_semana_es')) {
    function gym_dia_semana_es($fechaYmd) {
        $dias = array('domingo', 'lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado');
        return $dias[(int) date('w', strtotime($fechaYmd))];
    }
}

if (!function_exists('gym_registrar_inscripcion')) {
    /**
     * @return array{ok:bool,message:string,id?:int}
     */
    function gym_registrar_inscripcion($db, $socioId, $claseId, $fecha) {
        $socioId = (int) $socioId;
        $claseId = (int) $claseId;
        $fecha   = trim((string) $fecha);

        if ($socioId <= 0 || $claseId <= 0 || $fecha === '') {
            return array('ok' => false, 'message' => 'Datos incompletos.');
        }

        $stmtS = $db->prepare("SELECT id, nombre, plan, estado, fecha_vencimiento FROM socios WHERE id = :id LIMIT 1");
        $stmtS->execute(array(':id' => $socioId));
        $socio = $stmtS->fetch(PDO::FETCH_ASSOC);
        if (!$socio || $socio['estado'] !== 'activo') {
            return array('ok' => false, 'message' => 'Socio no encontrado o inactivo.');
        }
        if (!empty($socio['fecha_vencimiento']) && $socio['fecha_vencimiento'] < date('Y-m-d')) {
            return array('ok' => false, 'message' => 'Tu membresía está vencida. Contacta recepción para renovarla.');
        }

        $stmtC = $db->prepare("SELECT id, nombre, hora_inicio, hora_fin, cupo_maximo, activa, dias_semana FROM clases WHERE id = :id LIMIT 1");
        $stmtC->execute(array(':id' => $claseId));
        $clase = $stmtC->fetch(PDO::FETCH_ASSOC);
        if (!$clase || !(int) $clase['activa']) {
            return array('ok' => false, 'message' => 'Clase no encontrada o inactiva.');
        }

        if ($fecha < date('Y-m-d')) {
            return array('ok' => false, 'message' => 'No puedes inscribirte en fechas pasadas.');
        }

        $diaSemana = gym_dia_semana_es($fecha);
        $diasPermitidos = array_map('trim', array_map('strtolower', explode(',', $clase['dias_semana'])));
        if (!in_array($diaSemana, $diasPermitidos, true)) {
            $diasTraducidos = array(
                'lunes' => 'Lunes', 'martes' => 'Martes', 'miercoles' => 'Miércoles',
                'jueves' => 'Jueves', 'viernes' => 'Viernes', 'sabado' => 'Sábado', 'domingo' => 'Domingo',
            );
            $disponibles = array();
            foreach ($diasPermitidos as $dp) {
                if (isset($diasTraducidos[$dp])) {
                    $disponibles[] = $diasTraducidos[$dp];
                }
            }
            return array(
                'ok'      => false,
                'message' => 'Esta clase solo se imparte: ' . implode(', ', $disponibles) . '.',
            );
        }

        if (!validarHorarioPlan($socio['plan'], $clase['hora_inicio'])) {
            $horario = horarioPlan($socio['plan']);
            return array(
                'ok'      => false,
                'message' => 'Tu plan ' . nombrePlan($socio['plan']) . ' solo permite clases de ' . $horario
                    . '. Esta clase comienza a las ' . substr($clase['hora_inicio'], 0, 5) . '.',
            );
        }

        $stmtCupo = $db->prepare("
            SELECT COUNT(*) AS ocupados FROM inscripciones
            WHERE clase_id = :cid AND fecha = :fecha AND estado NOT IN ('cancelado')
        ");
        $stmtCupo->execute(array(':cid' => $claseId, ':fecha' => $fecha));
        $cupo = $stmtCupo->fetch(PDO::FETCH_ASSOC);
        if ((int) $cupo['ocupados'] >= (int) $clase['cupo_maximo']) {
            return array('ok' => false, 'message' => 'No hay cupos disponibles para esta clase.');
        }

        $stmtDup = $db->prepare("
            SELECT id, estado FROM inscripciones
            WHERE socio_id = :sid AND clase_id = :cid AND fecha = :fecha LIMIT 1
        ");
        $stmtDup->execute(array(':sid' => $socioId, ':cid' => $claseId, ':fecha' => $fecha));
        $existente = $stmtDup->fetch(PDO::FETCH_ASSOC);
        if ($existente) {
            if ($existente['estado'] === 'cancelado') {
                $stmtUp = $db->prepare("
                    UPDATE inscripciones SET estado = 'pendiente', respuesta_wa = NULL, respuesta_en = NULL, updated_at = NOW()
                    WHERE id = :id
                ");
                $stmtUp->execute(array(':id' => $existente['id']));
                $inscripcionId = (int) $existente['id'];
                $db->prepare("DELETE FROM notificaciones_gym WHERE inscripcion_id = :id")->execute(array(':id' => $inscripcionId));
                gym_crear_notificaciones($db, $inscripcionId, $fecha, $clase['hora_inicio']);
                return array(
                    'ok'      => true,
                    'message' => 'Inscripción reactivada. Recibirás recordatorio por WhatsApp.',
                    'id'      => $inscripcionId,
                );
            }
            return array('ok' => false, 'message' => 'Ya estás inscrito en esta clase para esa fecha.');
        }

        $stmtIns = $db->prepare("
            INSERT INTO inscripciones (socio_id, clase_id, fecha, estado, created_at, updated_at)
            VALUES (:sid, :cid, :fecha, 'pendiente', NOW(), NOW())
        ");
        $stmtIns->execute(array(':sid' => $socioId, ':cid' => $claseId, ':fecha' => $fecha));
        $newId = (int) $db->lastInsertId();
        gym_crear_notificaciones($db, $newId, $fecha, $clase['hora_inicio']);

        return array(
            'ok'      => true,
            'message' => '¡Inscripción exitosa! Te enviaremos recordatorio por WhatsApp para confirmar (SI/NO).',
            'id'      => $newId,
        );
    }
}
