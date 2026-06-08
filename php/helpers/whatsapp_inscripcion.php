<?php
/**
 * Resuelve qué inscripción pendiente corresponde a SI/NO tras un recordatorio WhatsApp.
 * Prioridad: último recordatorio enviado → próxima clase por hora (no por id).
 */

if (!function_exists('gym_now_local_string')) {
    function gym_now_local_string() {
        $tzName = 'America/Santiago';
        if (defined('APP_TIMEZONE') && trim((string) APP_TIMEZONE) !== '') {
            $tzName = APP_TIMEZONE;
        } elseif (function_exists('gym_router_env')) {
            $fromEnv = gym_router_env('APP_TIMEZONE', '');
            if ($fromEnv !== '') {
                $tzName = $fromEnv;
            }
        }
        try {
            $dt = new DateTime('now', new DateTimeZone($tzName));
            return $dt->format('Y-m-d H:i:s');
        } catch (Exception $e) {
            return date('Y-m-d H:i:s');
        }
    }
}

if (!function_exists('gym_find_inscripcion_para_respuesta')) {
    /**
     * Inscripción pendiente asociada a la respuesta SI/NO del socio.
     *
     * @return array|false fila con id, clase_id, fecha, estado
     */
    function gym_find_inscripcion_para_respuesta($db, $socioId) {
        $socioId = (int) $socioId;
        if ($socioId <= 0) {
            return false;
        }

        // 1) La misma inscripción del recordatorio WhatsApp más reciente enviado
        try {
            $stmt = $db->prepare("
                SELECT i.id, i.clase_id, i.fecha, i.estado
                FROM inscripciones i
                INNER JOIN notificaciones_gym ng ON ng.inscripcion_id = i.id
                WHERE i.socio_id = :sid
                  AND i.estado = 'pendiente'
                  AND ng.estado = 'enviada'
                  AND ng.enviada_en IS NOT NULL
                  AND ng.enviada_en >= DATE_SUB(NOW(), INTERVAL 72 HOUR)
                ORDER BY ng.enviada_en DESC, ng.id DESC
                LIMIT 1
            ");
            $stmt->execute(array(':sid' => $socioId));
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return $row;
            }
        } catch (Exception $e) {
            error_log('[GymApp] find_inscripcion recordatorio: ' . $e->getMessage());
        }

        // 2) Respaldo: próxima clase pendiente por fecha+hora (no por id de inscripción)
        $ahora = gym_now_local_string();
        try {
            $stmt = $db->prepare("
                SELECT i.id, i.clase_id, i.fecha, i.estado
                FROM inscripciones i
                INNER JOIN clases c ON c.id = i.clase_id
                WHERE i.socio_id = :sid
                  AND i.estado = 'pendiente'
                  AND CONCAT(i.fecha, ' ', c.hora_inicio) >= :ahora
                ORDER BY i.fecha ASC, c.hora_inicio ASC, i.id ASC
                LIMIT 1
            ");
            $stmt->execute(array(':sid' => $socioId, ':ahora' => $ahora));
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return $row;
            }
        } catch (Exception $e) {
            error_log('[GymApp] find_inscripcion proxima: ' . $e->getMessage());
        }

        return false;
    }
}
