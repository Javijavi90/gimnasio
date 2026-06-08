<?php
/**
 * IronLab GymApp — API de Inscripciones
 * Acciones: listar, crear, cancelar, listar_por_fecha, marcar_asistencia
 * Compatible con PHP 8.4
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../helpers/inscripcion_core.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');
$db     = getDBConnection();
$action = isset($_REQUEST['action']) ? trim($_REQUEST['action']) : '';
if (!$db) { jsonResponse(false, 'Error de conexión.'); }

switch ($action) {

    // Lista inscripciones con filtros
    case 'listar':
        $fecha   = isset($_GET['fecha'])    ? trim($_GET['fecha'])    : date('Y-m-d');
        $claseId = (int)(isset($_GET['clase_id']) ? $_GET['clase_id'] : 0);
        $where   = array('i.fecha = :fecha');
        $params  = array(':fecha' => $fecha);
        if ($claseId > 0) {
            $where[] = 'i.clase_id = :cid';
            $params[':cid'] = $claseId;
        }
        $stmt = $db->prepare("
            SELECT i.id, i.socio_id, i.clase_id, i.fecha, i.estado, i.respuesta_wa, i.respuesta_en, i.created_at,
                   s.nombre AS socio_nombre, s.apellido AS socio_apellido, s.telefono AS socio_telefono, s.plan AS socio_plan,
                   c.nombre AS clase_nombre, c.tipo AS clase_tipo, c.hora_inicio, c.hora_fin, c.instructor, c.cupo_maximo
            FROM inscripciones i
            JOIN socios s ON s.id = i.socio_id
            JOIN clases c ON c.id = i.clase_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY c.hora_inicio ASC, s.nombre ASC
        ");
        $stmt->execute($params);
        jsonResponse(true, '', array('inscripciones' => $stmt->fetchAll(PDO::FETCH_ASSOC)));
        break;

    // Resumen por clase en una fecha (para vista de cupos)
    case 'resumen_dia':
        $fecha = isset($_GET['fecha']) ? trim($_GET['fecha']) : date('Y-m-d');
        $stmt = $db->prepare("
            SELECT c.id AS clase_id, c.nombre AS clase_nombre, c.tipo, c.instructor,
                   c.hora_inicio, c.hora_fin, c.cupo_maximo,
                   COUNT(CASE WHEN i.estado NOT IN ('cancelado') THEN 1 END) AS inscritos,
                   COUNT(CASE WHEN i.estado = 'confirmado' THEN 1 END) AS confirmados,
                   COUNT(CASE WHEN i.estado = 'cancelado'  THEN 1 END) AS cancelados
            FROM clases c
            LEFT JOIN inscripciones i ON i.clase_id = c.id AND i.fecha = :fecha
            WHERE c.activa = 1
            GROUP BY c.id
            ORDER BY c.hora_inicio ASC
        ");
        $stmt->execute(array(':fecha' => $fecha));
        jsonResponse(true, '', array('resumen' => $stmt->fetchAll(PDO::FETCH_ASSOC)));
        break;

    // Crear nueva inscripción validando plan y cupo
    case 'crear':
        $socioId = (int)(isset($_POST['socio_id']) ? $_POST['socio_id'] : 0);
        $claseId = (int)(isset($_POST['clase_id']) ? $_POST['clase_id'] : 0);
        $fecha   = sanitize(isset($_POST['fecha'])    ? $_POST['fecha']    : '');
        $result  = gym_registrar_inscripcion($db, $socioId, $claseId, $fecha);
        if (!$result['ok']) {
            jsonResponse(false, $result['message']);
        }
        jsonResponse(true, 'Inscripción creada correctamente.', array('id' => $result['id']));
        break;

    // Cancelar inscripción (cambio de estado)
    case 'cancelar':
        $id = (int)(isset($_POST['id']) ? $_POST['id'] : 0);
        if ($id <= 0) { jsonResponse(false, 'ID inválido.'); }
        $stmt = $db->prepare("UPDATE inscripciones SET estado='cancelado', updated_at=NOW() WHERE id=:id");
        $stmt->execute(array(':id' => $id));
        jsonResponse(true, 'Inscripción cancelada.');
        break;

    // Eliminar inscripción permanentemente
    case 'eliminar':
        $id = (int)(isset($_POST['id']) ? $_POST['id'] : 0);
        if ($id <= 0) { jsonResponse(false, 'ID inválido.'); }
        // Primero eliminar notificaciones relacionadas
        $db->prepare("DELETE FROM notificaciones_gym WHERE inscripcion_id = :id")->execute(array(':id' => $id));
        // Luego eliminar la inscripción
        $stmt = $db->prepare("DELETE FROM inscripciones WHERE id = :id");
        $stmt->execute(array(':id' => $id));
        jsonResponse(true, 'Socio quitado de la clase.');
        break;

    // Marcar asistencia real (post-clase)
    case 'marcar_asistencia':
        $id     = (int)(isset($_POST['id'])     ? $_POST['id']     : 0);
        $asistio = isset($_POST['asistio']) ? (int)$_POST['asistio'] : 0;
        if ($id <= 0) { jsonResponse(false, 'ID inválido.'); }
        $estado = $asistio ? 'asistio' : 'no_asistio';
        $stmt = $db->prepare("UPDATE inscripciones SET estado=:est, updated_at=NOW() WHERE id=:id");
        $stmt->execute(array(':est' => $estado, ':id' => $id));
        jsonResponse(true, 'Asistencia registrada.');
        break;

    // Socios inscritos en una clase+fecha específica (para ver detalle)
    case 'detalle_clase':
        $claseId = (int)(isset($_GET['clase_id']) ? $_GET['clase_id'] : 0);
        $fecha   = isset($_GET['fecha']) ? trim($_GET['fecha']) : date('Y-m-d');
        if ($claseId <= 0) { jsonResponse(false, 'Clase inválida.'); }
        $stmt = $db->prepare("
            SELECT i.id, i.estado, i.respuesta_wa, i.respuesta_en,
                   s.id AS socio_id, s.nombre, s.apellido, s.telefono, s.plan,
                   (SELECT COUNT(*) FROM notificaciones_gym WHERE inscripcion_id = i.id AND estado = 'enviado') AS wa_enviados
            FROM inscripciones i
            JOIN socios s ON s.id = i.socio_id
            WHERE i.clase_id = :cid AND i.fecha = :fecha
            ORDER BY s.nombre ASC
        ");
        $stmt->execute(array(':cid' => $claseId, ':fecha' => $fecha));
        jsonResponse(true, '', array('socios' => $stmt->fetchAll(PDO::FETCH_ASSOC)));
        break;

    default:
        jsonResponse(false, 'Acción no reconocida.');
}
