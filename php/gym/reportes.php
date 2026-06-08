<?php
/**
 * IronLab GymApp — API de Reportes
 * Compatible con PHP 8.4
 */
require_once __DIR__ . '/../config.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');
$db     = getDBConnection();
$action = isset($_REQUEST['action']) ? trim($_REQUEST['action']) : '';
if (!$db) { jsonResponse(false, 'Error de conexión.'); }

switch ($action) {

    // Resumen general (dashboard home)
    case 'resumen_general':
        $hoy = date('Y-m-d');
        $mesInicio = date('Y-m-01');
        $mesFin    = date('Y-m-t');

        $socios    = $db->query("SELECT COUNT(*) FROM socios WHERE estado='activo'")->fetchColumn();
        $sociosMes = $db->query("SELECT COUNT(*) FROM socios WHERE DATE(created_at) BETWEEN '$mesInicio' AND '$mesFin'")->fetchColumn();
        $clasesHoy = $db->query("SELECT COUNT(*) FROM inscripciones WHERE fecha='$hoy' AND estado NOT IN ('cancelado')")->fetchColumn();
        $confirmHoy = $db->query("SELECT COUNT(*) FROM inscripciones WHERE fecha='$hoy' AND estado='confirmado'")->fetchColumn();
        $cancelHoy = $db->query("SELECT COUNT(*) FROM inscripciones WHERE fecha='$hoy' AND estado='cancelado'")->fetchColumn();
        
        // Nueva métrica: En espera de confirmación (hoy, pendiente, y con al menos un WhatsApp enviado)
        $esperaHoy = 0;
        try {
            $esperaHoy = $db->query("
                SELECT COUNT(DISTINCT i.id) 
                FROM inscripciones i
                JOIN notificaciones n ON i.id = n.inscripcion_id
                WHERE i.fecha = '$hoy' 
                AND i.estado = 'pendiente'
                AND n.estado = 'enviado'
            ")->fetchColumn();
        } catch (Exception $e) {
            $esperaHoy = 0;
        }

        $vencidos  = $db->query("SELECT COUNT(*) FROM socios WHERE estado='activo' AND fecha_vencimiento < '$hoy'")->fetchColumn();

        jsonResponse(true, '', array(
            'socios_activos'      => (int)$socios,
            'nuevos_mes'          => (int)$sociosMes,
            'inscritos_hoy'       => (int)$clasesHoy,
            'confirmados_hoy'     => (int)$confirmHoy,
            'cancelados_hoy'      => (int)$cancelHoy,
            'espera_hoy'          => (int)$esperaHoy,
            'membresias_vencidas' => (int)$vencidos,
        ));
        break;

    // Asistencia por clase en un rango de fechas
    case 'asistencia_clases':
        $desde = isset($_GET['desde']) ? trim($_GET['desde']) : date('Y-m-01');
        $hasta = isset($_GET['hasta']) ? trim($_GET['hasta']) : date('Y-m-t');
        $clase_id = isset($_GET['clase_id']) ? trim($_GET['clase_id']) : 'todas';
        
        $whereClase = ($clase_id !== 'todas' && $clase_id !== '') ? " AND c.id = " . (int)$clase_id : "";

        $stmt  = $db->prepare("
            SELECT c.nombre AS clase, c.instructor,
                   COUNT(i.id) AS total_inscritos,
                   SUM(CASE WHEN i.estado='confirmado' OR i.estado='asistio' THEN 1 ELSE 0 END) AS confirmados,
                   SUM(CASE WHEN i.estado='cancelado' THEN 1 ELSE 0 END) AS cancelados
            FROM inscripciones i
            JOIN clases c ON c.id = i.clase_id
            WHERE i.fecha BETWEEN :desde AND :hasta $whereClase
            GROUP BY c.id
            ORDER BY total_inscritos DESC
        ");
        $stmt->execute(array(':desde' => $desde, ':hasta' => $hasta));
        jsonResponse(true, '', array('datos' => $stmt->fetchAll(PDO::FETCH_ASSOC)));
        break;

    // Asistencia por socio
    case 'asistencia_socios':
        $desde = isset($_GET['desde']) ? trim($_GET['desde']) : date('Y-m-01');
        $hasta = isset($_GET['hasta']) ? trim($_GET['hasta']) : date('Y-m-t');
        $stmt  = $db->prepare("
            SELECT s.nombre, s.apellido, s.plan,
                   COUNT(i.id) AS total,
                   SUM(CASE WHEN i.estado IN ('confirmado','asistio') THEN 1 ELSE 0 END) AS asistencias,
                   SUM(CASE WHEN i.estado='cancelado' THEN 1 ELSE 0 END) AS cancelaciones,
                   GROUP_CONCAT(DISTINCT c.nombre SEPARATOR ', ') AS clases_detalle
            FROM inscripciones i
            JOIN socios s ON s.id = i.socio_id
            JOIN clases c ON c.id = i.clase_id
            WHERE i.fecha BETWEEN :desde AND :hasta
            GROUP BY s.id
            ORDER BY asistencias DESC
        ");
        $stmt->execute(array(':desde' => $desde, ':hasta' => $hasta));
        jsonResponse(true, '', array('datos' => $stmt->fetchAll(PDO::FETCH_ASSOC)));
        break;

    // Historial detallado de un socio
    case 'historial_socio':
        $socio_id = isset($_GET['socio_id']) ? (int)$_GET['socio_id'] : 0;
        $desde = isset($_GET['desde']) ? trim($_GET['desde']) : date('Y-m-01');
        $hasta = isset($_GET['hasta']) ? trim($_GET['hasta']) : date('Y-m-t');

        // Obtener info del socio
        $stmtS = $db->prepare("SELECT nombre, apellido, plan, fecha_vencimiento FROM socios WHERE id = ?");
        $stmtS->execute(array($socio_id));
        $socio = $stmtS->fetch(PDO::FETCH_ASSOC);

        // Obtener historial
        $stmt = $db->prepare("
            SELECT i.fecha, i.estado, c.nombre AS clase_nombre, c.hora_inicio
            FROM inscripciones i
            JOIN clases c ON c.id = i.clase_id
            WHERE i.socio_id = :sid AND i.fecha BETWEEN :desde AND :hasta
            ORDER BY i.fecha DESC, c.hora_inicio DESC
        ");
        $stmt->execute(array(':sid' => $socio_id, ':desde' => $desde, ':hasta' => $hasta));
        $datos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        jsonResponse(true, '', array('socio' => $socio, 'datos' => $datos));
        break;

    // Socios con membresía próxima a vencer (próximos 7 días)
    case 'por_vencer':
        $hoy    = date('Y-m-d');
        $limite = date('Y-m-d', strtotime('+7 days'));
        $stmt   = $db->prepare("
            SELECT id, nombre, apellido, telefono, plan, fecha_vencimiento
            FROM socios
            WHERE estado='activo' AND fecha_vencimiento BETWEEN :hoy AND :lim
            ORDER BY fecha_vencimiento ASC
        ");
        $stmt->execute(array(':hoy' => $hoy, ':lim' => $limite));
        jsonResponse(true, '', array('socios' => $stmt->fetchAll(PDO::FETCH_ASSOC)));
        break;

    default:
        jsonResponse(false, 'Acción no reconocida.');
}
