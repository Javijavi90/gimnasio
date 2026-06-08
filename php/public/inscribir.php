<?php
/**
 * Inscripción pública de socios autenticados.
 * Compatible con PHP 8.4
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../helpers/socio_auth.php';
require_once __DIR__ . '/../helpers/inscripcion_core.php';

header('Content-Type: application/json; charset=utf-8');

$db     = getDBConnection();
$action = isset($_REQUEST['action']) ? trim($_REQUEST['action']) : '';

if (!$db) {
    jsonResponse(false, 'Error de conexión a la base de datos.');
}

switch ($action) {

    case 'inscribir':
        requireSocioLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(false, 'Método no permitido.');
        }
        $claseId = (int) (isset($_POST['clase_id']) ? $_POST['clase_id'] : 0);
        $fecha   = trim(isset($_POST['fecha']) ? $_POST['fecha'] : '');
        if ($claseId <= 0 || $fecha === '') {
            jsonResponse(false, 'Datos incompletos.');
        }
        $result = gym_registrar_inscripcion($db, (int) $_SESSION['socio_id'], $claseId, $fecha);
        if (!$result['ok']) {
            jsonResponse(false, $result['message']);
        }
        jsonResponse(true, $result['message'], array(
            'inscripcion_id' => isset($result['id']) ? $result['id'] : 0,
        ));
        break;

    case 'cancelar':
        requireSocioLogin();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(false, 'Método no permitido.');
        }
        $claseId = (int) (isset($_POST['clase_id']) ? $_POST['clase_id'] : 0);
        $fecha   = trim(isset($_POST['fecha']) ? $_POST['fecha'] : '');
        if ($claseId <= 0 || $fecha === '') {
            jsonResponse(false, 'Datos incompletos.');
        }
        $stmt = $db->prepare("
            SELECT id, estado FROM inscripciones
            WHERE socio_id = :sid AND clase_id = :cid AND fecha = :fecha LIMIT 1
        ");
        $stmt->execute(array(
            ':sid' => (int) $_SESSION['socio_id'],
            ':cid' => $claseId,
            ':fecha' => $fecha,
        ));
        $ins = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$ins) {
            jsonResponse(false, 'No tienes inscripción en esta clase.');
        }
        if ($ins['estado'] === 'cancelado') {
            jsonResponse(false, 'Esta inscripción ya está cancelada.');
        }
        $db->prepare("UPDATE inscripciones SET estado = 'cancelado', respuesta_wa = 'NO', respuesta_en = NOW(), updated_at = NOW() WHERE id = :id")
            ->execute(array(':id' => $ins['id']));
        jsonResponse(true, 'Inscripción cancelada. El cupo quedó liberado.');
        break;

    case 'mis_inscripciones':
        requireSocioLogin();
        $stmt = $db->prepare("
            SELECT i.id, i.fecha, i.estado, i.respuesta_wa,
                   c.nombre AS clase_nombre, c.hora_inicio, c.hora_fin, c.instructor
            FROM inscripciones i
            JOIN clases c ON c.id = i.clase_id
            WHERE i.socio_id = :sid AND i.fecha >= CURDATE() AND i.estado NOT IN ('cancelado')
            ORDER BY i.fecha ASC, c.hora_inicio ASC
            LIMIT 30
        ");
        $stmt->execute(array(':sid' => (int) $_SESSION['socio_id']));
        jsonResponse(true, '', array('inscripciones' => $stmt->fetchAll(PDO::FETCH_ASSOC)));
        break;

    default:
        jsonResponse(false, 'Acción no reconocida.');
}
