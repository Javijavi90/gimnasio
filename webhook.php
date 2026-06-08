<?php
/**
 * IronLab GymApp — Webhook WhatsApp
 * Procesa respuestas SI/NO de socios para confirmar o cancelar su asistencia.
 * Compatible con PHP 8.4
 *
 * Ruta en cPanel: /gimnasio/webhook.php
 * Este archivo recibe los mensajes entrantes desde Evolution API.
 */

require_once __DIR__ . '/php/config.php';
require_once __DIR__ . '/php/helpers/whatsapp_inscripcion.php';
require_once __DIR__ . '/librerias/whatsapp/envioWhatsapp.php';
require_once __DIR__ . '/librerias/whatsapp/plantillas_whatsapp.php';

// --- Leer payload ---
$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

$numero  = gym_wh_extract_number($data);
$mensaje = trim((string) gym_wh_extract_message($data));
$cmd     = strtoupper(trim($mensaje));

// Si no hay número o mensaje, salir silenciosamente
if ($numero === '' || $mensaje === '') {
    gym_wh_ok();
}

$db = getDBConnection();
if (!$db) {
    gym_wh_ok();
}

$gymNombre = getConfig($db, 'gym_nombre', GYM_NAME);
$telefono  = normalizarNumeroWhatsapp($numero);

// --- Buscar socio por teléfono ---
$socio = gym_wh_find_socio($db, $telefono);

if (!$socio) {
    // Número no registrado — solo responder, no loguear
    gym_wh_reply($telefono, gym_wa_no_registrado($gymNombre));
    gym_wh_ok();
}

if ($socio['estado'] !== 'activo') {
    gym_wh_reply($telefono, 'Tu membresía en *' . $gymNombre . '* no está activa. Por favor contacta con recepción.');
    gym_wh_ok();
}

// --- Inscripción del recordatorio enviado (o la próxima por hora de clase) ---
$inscripcion = gym_find_inscripcion_para_respuesta($db, (int) $socio['id']);

if (!$inscripcion) {
    gym_wh_reply($telefono, gym_wa_sin_inscripcion($socio, $gymNombre));
    gym_wh_ok();
}

// --- Procesar respuesta ---
$claseId = (int) $inscripcion['clase_id'];
$clase   = gym_wh_get_clase($db, $claseId);
$fecha   = $inscripcion['fecha'];

if ($cmd === 'SI' || $cmd === 'SÍ' || $cmd === 'S' || $cmd === '1') {
    // Confirmar asistencia
    gym_wh_actualizar_inscripcion($db, (int) $inscripcion['id'], 'confirmado', 'SI');
    gym_wh_reply($telefono, gym_wa_confirmacion($socio, $clase, $fecha, $gymNombre));
    gym_wh_log($db, $socio, $inscripcion, 'confirmacion');
    gym_wh_ok();
}

if ($cmd === 'NO' || $cmd === 'N' || $cmd === '0') {
    // Cancelar asistencia
    gym_wh_actualizar_inscripcion($db, (int) $inscripcion['id'], 'cancelado', 'NO');
    gym_wh_reply($telefono, gym_wa_cancelacion($socio, $clase, $fecha, $gymNombre));
    gym_wh_log($db, $socio, $inscripcion, 'cancelacion');
    gym_wh_ok();
}

// --- Respuesta a mensajes no reconocidos ---
$nombreSocio = trim((string) $socio['nombre']);
$tipoClase   = ($clase && isset($clase['nombre'])) ? $clase['nombre'] : 'tu clase';
$horaClase   = ($clase && isset($clase['hora_inicio'])) ? gym_wa_hora($clase['hora_inicio']) : '';
$labelFecha  = gym_wa_label_fecha($fecha);

$respuesta  = 'Hola *' . $nombreSocio . '*, tienes una clase pendiente de confirmar:' . "\n";
$respuesta .= "\n" . '🏃 *' . $tipoClase . '*  ' . ucfirst($labelFecha) . ' a las *' . $horaClase . ' hrs*';
$respuesta .= "\n\n" . 'Para *confirmar* tu asistencia responde: *SI*';
$respuesta .= "\n" . 'Para *cancelar* responde: *NO*';

gym_wh_reply($telefono, $respuesta);
gym_wh_ok();

// ============================================================
// FUNCIONES INTERNAS
// ============================================================

function gym_wh_ok() {
    http_response_code(200);
    echo 'OK';
    exit;
}

function gym_wh_reply($numero, $texto) {
    $numero = normalizarNumeroWhatsapp($numero);
    if ($numero === '' || trim((string) $texto) === '') {
        return;
    }
    $res = enviarWhatsappTexto($numero, $texto);
    if (!isset($res['success']) || !$res['success']) {
        error_log('[GymApp webhook] Error al enviar WA a ' . $numero . ': ' .
                  (isset($res['error']) ? $res['error'] : 'sin detalle'));
    }
}

function gym_wh_extract_message($data) {
    if (is_array($data) && isset($data['data']['message'])) {
        $m = $data['data']['message'];
        if (isset($m['conversation'])) {
            return (string) $m['conversation'];
        }
        if (isset($m['extendedTextMessage']['text'])) {
            return (string) $m['extendedTextMessage']['text'];
        }
    }
    if (is_array($data) && isset($data['message'])) {
        return (string) $data['message'];
    }
    return '';
}

function gym_wh_extract_number($data) {
    $jid = '';
    if (is_array($data) && isset($data['data']['key']['remoteJid'])) {
        $jid = (string) $data['data']['key']['remoteJid'];
    } elseif (is_array($data) && isset($data['from'])) {
        $jid = (string) $data['from'];
    }
    $tmp = explode('@', $jid);
    return isset($tmp[0]) ? $tmp[0] : '';
}

function gym_wh_find_socio($db, $telefono) {
    $telefono = normalizarNumeroWhatsapp($telefono);
    if ($telefono === '') {
        return false;
    }
    try {
        $stmt = $db->query("SELECT id, nombre, apellido, telefono, plan, estado FROM socios WHERE estado = 'activo'");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $stored = normalizarNumeroWhatsapp(isset($row['telefono']) ? $row['telefono'] : '');
            // Comparación flexible: últimos 9 dígitos
            if ($stored !== '' && strlen($stored) >= 9 && strlen($telefono) >= 9) {
                if (substr($telefono, -9) === substr($stored, -9)) {
                    return $row;
                }
            }
            if ($telefono === $stored) {
                return $row;
            }
        }
    } catch (Exception $e) {
        error_log('[GymApp webhook] find_socio: ' . $e->getMessage());
    }
    return false;
}

function gym_wh_get_clase($db, $claseId) {
    try {
        $stmt = $db->prepare("SELECT id, nombre, tipo, instructor, hora_inicio, hora_fin FROM clases WHERE id = :id LIMIT 1");
        $stmt->execute(array(':id' => $claseId));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $row : array();
    } catch (Exception $e) {
        return array();
    }
}

function gym_wh_actualizar_inscripcion($db, $id, $estado, $respuesta) {
    try {
        $stmt = $db->prepare("
            UPDATE inscripciones
            SET estado = :estado, respuesta_wa = :rwa, respuesta_en = NOW(), updated_at = NOW()
            WHERE id = :id
        ");
        $stmt->execute(array(':estado' => $estado, ':rwa' => $respuesta, ':id' => $id));
    } catch (Exception $e) {
        error_log('[GymApp webhook] actualizar_inscripcion: ' . $e->getMessage());
    }
}

function gym_wh_log($db, $socio, $inscripcion, $origen) {
    try {
        $stmt = $db->prepare("
            INSERT INTO mensajes_envio_log (canal, origen, socio_id, inscripcion_id, created_at)
            VALUES ('whatsapp', :origen, :sid, :iid, NOW())
        ");
        $stmt->execute(array(
            ':origen' => $origen,
            ':sid'    => (int) $socio['id'],
            ':iid'    => (int) $inscripcion['id'],
        ));
    } catch (Exception $e) {
        error_log('[GymApp webhook] log: ' . $e->getMessage());
    }
}