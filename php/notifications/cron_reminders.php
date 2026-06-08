<?php
/**
 * IronLab GymApp — Cron de recordatorios
 * Envía recordatorios WhatsApp a socios según la configuración global.
 *
 * Uso en cPanel Cron:
 *   php /home/usuario/public_html/gimnasio/php/notifications/cron_reminders.php
 *   O por curl:
 *   curl "https://www.bddcomando.net/gimnasio/php/notifications/cron_reminders.php?cron_key=ironlab_cron_2026"
 *
 * Compatible con PHP 8.4
 */

define('GYM_SKIP_SESSION', true);

// Seguridad mínima: cron_key si se invoca por HTTP
if (php_sapi_name() !== 'cli') {
    $key = isset($_GET['cron_key']) ? trim($_GET['cron_key']) : '';
    // Cargamos config para comparar CRON_KEY
    require_once dirname(__DIR__) . '/config.php';
    if ($key !== CRON_KEY) {
        http_response_code(403);
        echo 'Acceso denegado.';
        exit;
    }
} else {
    require_once dirname(__DIR__) . '/config.php';
}

require_once dirname(dirname(__DIR__)) . '/librerias/whatsapp/envioWhatsapp.php';
require_once dirname(dirname(__DIR__)) . '/librerias/whatsapp/plantillas_whatsapp.php';

$db = getDBConnection();
if (!$db) {
    echo '[CRON] Error: No se pudo conectar a la base de datos.' . PHP_EOL;
    exit(1);
}

// ============================================================
// LEER CONFIGURACIÓN GLOBAL DE RECORDATORIOS
// ============================================================
$recordatorioActivo = (int) getConfig($db, 'recordatorio_activo', '1');
if (!$recordatorioActivo) {
    echo '[CRON] Recordatorios desactivados en configuración.' . PHP_EOL;
    exit(0);
}

$gymNombre      = getConfig($db, 'gym_nombre', GYM_NAME);
$horasAntes     = getConfig($db, 'recordatorio_horas', '24,2');
$listHoras      = array();
foreach (explode(',', $horasAntes) as $h) {
    $h = trim($h);
    if (is_numeric($h) && (int) $h > 0) {
        $listHoras[] = (int) $h;
    }
}
if (empty($listHoras)) {
    $listHoras = array(24);
}

echo '[CRON] Iniciando — ' . date('Y-m-d H:i:s') . PHP_EOL;
echo '[CRON] Recordatorio configurado para: ' . implode('h, ', $listHoras) . 'h antes de la clase.' . PHP_EOL;

// ============================================================
// PROCESAR CADA VENTANA DE TIEMPO
// ============================================================
$totalEnviados = 0;
$totalFallidos = 0;

foreach ($listHoras as $horas) {
    // Rango de envío: entre (ahora) y (ahora + 5 minutos)
    // Para una clase a las 10:00, si horas=24, buscamos inscripciones donde
    // la clase es mañana a las 10:00 ± 5 min.
    $ventanaInicio = date('Y-m-d H:i:s', time() + ($horas * 3600));
    $ventanaFin    = date('Y-m-d H:i:s', time() + ($horas * 3600) + 300); // +5 min

    echo '[CRON] Buscando clases entre ' . $ventanaInicio . ' y ' . $ventanaFin . ' (' . $horas . 'h)' . PHP_EOL;

    try {
        // Buscar inscripciones cuya clase está en la ventana y notif pendiente
        $stmt = $db->prepare("
            SELECT
                i.id          AS inscripcion_id,
                i.socio_id,
                i.clase_id,
                i.fecha,
                i.estado,
                s.nombre      AS socio_nombre,
                s.apellido    AS socio_apellido,
                s.telefono    AS socio_telefono,
                s.plan        AS socio_plan,
                s.estado      AS socio_estado,
                c.nombre      AS clase_nombre,
                c.tipo        AS clase_tipo,
                c.instructor  AS clase_instructor,
                c.hora_inicio AS clase_hora_inicio,
                c.hora_fin    AS clase_hora_fin,
                c.cupo_maximo AS clase_cupo,
                -- Concatenar fecha + hora para comparar con la ventana
                CONCAT(i.fecha, ' ', c.hora_inicio) AS fecha_hora_clase
            FROM inscripciones i
            JOIN socios  s ON s.id = i.socio_id
            JOIN clases  c ON c.id = i.clase_id
            WHERE i.estado = 'pendiente'
              AND s.estado = 'activo'
              AND CONCAT(i.fecha, ' ', c.hora_inicio) >= :vinicio
              AND CONCAT(i.fecha, ' ', c.hora_inicio) <  :vfin
              AND i.id NOT IN (
                  SELECT inscripcion_id
                  FROM notificaciones_gym
                  WHERE horas_antes = :horas
                    AND estado IN ('enviada')
              )
            ORDER BY i.fecha ASC, c.hora_inicio ASC
        ");
        $stmt->execute(array(
            ':vinicio' => $ventanaInicio,
            ':vfin'    => $ventanaFin,
            ':horas'   => $horas,
        ));
        $inscripciones = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        echo '[CRON] Error al consultar inscripciones: ' . $e->getMessage() . PHP_EOL;
        continue;
    }

    if (empty($inscripciones)) {
        echo '[CRON] No hay inscripciones para notificar en esta ventana.' . PHP_EOL;
        continue;
    }

    foreach ($inscripciones as $row) {
        $telefono = normalizarNumeroWhatsapp($row['socio_telefono']);
        if ($telefono === '') {
            echo '[CRON] Socio #' . $row['socio_id'] . ' sin teléfono, omitido.' . PHP_EOL;
            continue;
        }

        $socio = array(
            'id'       => $row['socio_id'],
            'nombre'   => $row['socio_nombre'],
            'apellido' => $row['socio_apellido'],
            'telefono' => $row['socio_telefono'],
            'plan'     => $row['socio_plan'],
        );
        $clase = array(
            'id'          => $row['clase_id'],
            'nombre'      => $row['clase_nombre'],
            'tipo'        => $row['clase_tipo'],
            'instructor'  => $row['clase_instructor'],
            'hora_inicio' => $row['clase_hora_inicio'],
            'hora_fin'    => $row['clase_hora_fin'],
            'cupo_maximo' => $row['clase_cupo'],
        );

        // Registrar notificación en BD (estado pendiente)
        $notifId = gym_cron_registrar_notif($db, (int) $row['inscripcion_id'], $horas);

        // Construir y enviar mensaje
        $texto = gym_wa_recordatorio($socio, $clase, $row['fecha'], $gymNombre);
        $res   = enviarWhatsappTexto($telefono, $texto);

        if (isset($res['success']) && $res['success']) {
            gym_cron_marcar_notif($db, $notifId, 'enviada', null);
            echo '[CRON] ✅ Recordatorio enviado a ' . $row['socio_nombre'] . ' (' . $telefono . ') — ' . $row['clase_nombre'] . ' el ' . $row['fecha'] . PHP_EOL;
            $totalEnviados++;
        } else {
            $error = isset($res['error']) ? $res['error'] : 'sin detalle';
            gym_cron_marcar_notif($db, $notifId, 'fallida', $error);
            echo '[CRON] ❌ Fallo al enviar a ' . $telefono . ': ' . $error . PHP_EOL;
            $totalFallidos++;
        }
    }
}

echo '[CRON] Finalizado — Enviados: ' . $totalEnviados . ' | Fallidos: ' . $totalFallidos . ' — ' . date('Y-m-d H:i:s') . PHP_EOL;

// ============================================================
// FUNCIONES AUXILIARES DEL CRON
// ============================================================

function gym_cron_registrar_notif($db, $inscripcionId, $horasAntes) {
    try {
        $fechaEnvio = date('Y-m-d H:i:s');
        $stmt = $db->prepare("
            INSERT INTO notificaciones_gym (inscripcion_id, horas_antes, fecha_envio, estado, created_at)
            VALUES (:iid, :horas, :fe, 'pendiente', NOW())
        ");
        $stmt->execute(array(
            ':iid'   => $inscripcionId,
            ':horas' => $horasAntes,
            ':fe'    => $fechaEnvio,
        ));
        return (int) $db->lastInsertId();
    } catch (Exception $e) {
        error_log('[GymApp cron] registrar_notif: ' . $e->getMessage());
        return 0;
    }
}

function gym_cron_marcar_notif($db, $notifId, $estado, $error) {
    if ($notifId <= 0) {
        return;
    }
    try {
        $stmt = $db->prepare("
            UPDATE notificaciones_gym
            SET estado = :estado,
                enviada_en = :en,
                ultimo_error = :err
            WHERE id = :id
        ");
        $stmt->execute(array(
            ':estado' => $estado,
            ':en'     => ($estado === 'enviada') ? date('Y-m-d H:i:s') : null,
            ':err'    => $error,
            ':id'     => $notifId,
        ));
    } catch (Exception $e) {
        error_log('[GymApp cron] marcar_notif: ' . $e->getMessage());
    }
}
