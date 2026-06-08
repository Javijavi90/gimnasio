<?php
/**
 * IronLab GymApp — API de Socios
 * Acciones: listar, crear, editar, desactivar, reactivar
 * Compatible con PHP 8.4
 */
require_once __DIR__ . '/../config.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');

$db     = getDBConnection();
$action = isset($_REQUEST['action']) ? trim($_REQUEST['action']) : '';

if (!$db) { jsonResponse(false, 'Error de conexión a la base de datos.'); }

switch ($action) {

    // ----------------------------------------------------------
    case 'listar':
        $buscar = isset($_GET['q']) ? trim($_GET['q']) : '';
        $plan   = isset($_GET['plan']) ? trim($_GET['plan']) : '';
        $estado = isset($_GET['estado']) ? trim($_GET['estado']) : '';

        $where  = array('1=1');
        $params = array();

        if ($buscar !== '') {
            $where[]          = "(nombre LIKE :q OR apellido LIKE :q OR cedula LIKE :q OR telefono LIKE :q)";
            $params[':q']     = '%' . $buscar . '%';
        }
        if ($plan !== '') {
            $where[]          = "plan = :plan";
            $params[':plan']  = $plan;
        }
        if ($estado !== '') {
            $where[]           = "estado = :estado";
            $params[':estado'] = $estado;
        }

        $sql  = "SELECT id, nombre, apellido, cedula, telefono, correo, plan, fecha_inicio, fecha_vencimiento, fecha_pago, estado, created_at "
              . "FROM socios WHERE " . implode(' AND ', $where) . " ORDER BY nombre ASC, apellido ASC";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $socios = $stmt->fetchAll(PDO::FETCH_ASSOC);
        jsonResponse(true, '', array('socios' => $socios));
        break;

    // ----------------------------------------------------------
    case 'obtener':
        $id = (int) (isset($_GET['id']) ? $_GET['id'] : 0);
        if ($id <= 0) { jsonResponse(false, 'ID inválido.'); }
        $stmt = $db->prepare("SELECT * FROM socios WHERE id = :id LIMIT 1");
        $stmt->execute(array(':id' => $id));
        $s = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$s) { jsonResponse(false, 'Socio no encontrado.'); }
        jsonResponse(true, '', array('socio' => $s));
        break;

    // ----------------------------------------------------------
    case 'crear':
        $nombre   = sanitize(isset($_POST['nombre'])   ? $_POST['nombre']   : '');
        $apellido = sanitize(isset($_POST['apellido']) ? $_POST['apellido'] : '');
        $telefono = sanitize(isset($_POST['telefono']) ? $_POST['telefono'] : '');
        $correo   = sanitize(isset($_POST['correo'])   ? $_POST['correo']   : '');
        $cedula   = sanitize(isset($_POST['cedula'])   ? $_POST['cedula']   : '');
        $plan     = sanitize(isset($_POST['plan'])     ? $_POST['plan']     : 'bronce');
        $fechaInicio = sanitize(isset($_POST['fecha_inicio']) ? $_POST['fecha_inicio'] : date('Y-m-d'));
        $fechaVencimiento = sanitize(isset($_POST['fecha_vencimiento']) ? $_POST['fecha_vencimiento'] : date('Y-m-d', strtotime('+30 days')));
        $fechaPago = sanitize(isset($_POST['fecha_pago']) ? $_POST['fecha_pago'] : '');
        $notas     = sanitize(isset($_POST['notas'])   ? $_POST['notas']   : '');

        if ($nombre === '' || $apellido === '' || $telefono === '') {
            jsonResponse(false, 'Nombre, apellido y teléfono son obligatorios.');
        }
        if (!in_array($plan, array('bronce', 'plata', 'oro'))) {
            jsonResponse(false, 'Plan no válido.');
        }

        $stmt = $db->prepare("
            INSERT INTO socios (nombre, apellido, telefono, correo, cedula, plan, fecha_inicio, fecha_vencimiento, fecha_pago, estado, notas, created_at, updated_at)
            VALUES (:nombre, :apellido, :tel, :correo, :cedula, :plan, :fi, :fv, :fp, 'activo', :notas, NOW(), NOW())
        ");
        $stmt->execute(array(
            ':nombre'   => $nombre,
            ':apellido' => $apellido,
            ':tel'      => $telefono,
            ':correo'   => $correo,
            ':cedula'   => $cedula,
            ':plan'     => $plan,
            ':fi'       => $fechaInicio,
            ':fv'       => $fechaVencimiento,
            ':fp'       => ($fechaPago !== '') ? $fechaPago : null,
            ':notas'    => $notas,
        ));
        $newId = (int) $db->lastInsertId();
        jsonResponse(true, 'Socio creado correctamente.', array('id' => $newId));
        break;

    // ----------------------------------------------------------
    case 'editar':
        $id       = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
        if ($id <= 0) { jsonResponse(false, 'ID inválido.'); }

        $nombre   = sanitize(isset($_POST['nombre'])   ? $_POST['nombre']   : '');
        $apellido = sanitize(isset($_POST['apellido']) ? $_POST['apellido'] : '');
        $telefono = sanitize(isset($_POST['telefono']) ? $_POST['telefono'] : '');
        $correo   = sanitize(isset($_POST['correo'])   ? $_POST['correo']   : '');
        $cedula   = sanitize(isset($_POST['cedula'])   ? $_POST['cedula']   : '');
        $plan     = sanitize(isset($_POST['plan'])     ? $_POST['plan']     : 'bronce');
        $fechaInicio      = sanitize(isset($_POST['fecha_inicio'])      ? $_POST['fecha_inicio']      : '');
        $fechaVencimiento = sanitize(isset($_POST['fecha_vencimiento']) ? $_POST['fecha_vencimiento'] : '');
        $fechaPago        = sanitize(isset($_POST['fecha_pago'])        ? $_POST['fecha_pago']        : '');
        $estado           = sanitize(isset($_POST['estado'])            ? $_POST['estado']            : 'activo');
        $notas            = sanitize(isset($_POST['notas'])             ? $_POST['notas']             : '');

        if ($nombre === '' || $apellido === '' || $telefono === '') {
            jsonResponse(false, 'Nombre, apellido y teléfono son obligatorios.');
        }
        if (!in_array($plan, array('bronce', 'plata', 'oro'))) {
            jsonResponse(false, 'Plan no válido.');
        }

        $stmt = $db->prepare("
            UPDATE socios SET
                nombre = :nombre, apellido = :apellido, telefono = :tel,
                correo = :correo, cedula = :cedula, plan = :plan,
                fecha_inicio = :fi, fecha_vencimiento = :fv, fecha_pago = :fp,
                estado = :estado, notas = :notas, updated_at = NOW()
            WHERE id = :id
        ");
        $stmt->execute(array(
            ':nombre'   => $nombre,
            ':apellido' => $apellido,
            ':tel'      => $telefono,
            ':correo'   => $correo,
            ':cedula'   => $cedula,
            ':plan'     => $plan,
            ':fi'       => $fechaInicio,
            ':fv'       => $fechaVencimiento,
            ':fp'       => ($fechaPago !== '') ? $fechaPago : null,
            ':estado'   => $estado,
            ':notas'    => $notas,
            ':id'       => $id,
        ));
        jsonResponse(true, 'Socio actualizado correctamente.');
        break;

    // ----------------------------------------------------------
    case 'cambiar_estado':
        $id     = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
        $estado = sanitize(isset($_POST['estado']) ? $_POST['estado'] : '');
        if ($id <= 0 || !in_array($estado, array('activo', 'inactivo'))) {
            jsonResponse(false, 'Datos inválidos.');
        }
        $stmt = $db->prepare("UPDATE socios SET estado = :estado, updated_at = NOW() WHERE id = :id");
        $stmt->execute(array(':estado' => $estado, ':id' => $id));
        $label = ($estado === 'activo') ? 'activado' : 'desactivado';
        jsonResponse(true, 'Socio ' . $label . ' correctamente.');
        break;

    // ----------------------------------------------------------
    default:
        jsonResponse(false, 'Acción no reconocida.');
}
