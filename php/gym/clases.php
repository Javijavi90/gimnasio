<?php
/**
 * IronLab GymApp — API de Clases
 * Acciones: listar, obtener, crear, editar, activar/desactivar
 * Compatible con PHP 8.4
 */
require_once __DIR__ . '/../config.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');
$db     = getDBConnection();
$action = isset($_REQUEST['action']) ? trim($_REQUEST['action']) : '';
if (!$db) { jsonResponse(false, 'Error de conexión.'); }

switch ($action) {

    case 'listar':
        $soloActivas = isset($_GET['activas']) ? (int)$_GET['activas'] : 0;
        $where = $soloActivas ? "WHERE activa = 1" : "";
        $stmt = $db->query("SELECT * FROM clases $where ORDER BY hora_inicio ASC, nombre ASC");
        jsonResponse(true, '', array('clases' => $stmt->fetchAll(PDO::FETCH_ASSOC)));
        break;

    case 'obtener':
        $id = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
        if ($id <= 0) { jsonResponse(false, 'ID inválido.'); }
        $stmt = $db->prepare("SELECT * FROM clases WHERE id = :id LIMIT 1");
        $stmt->execute(array(':id' => $id));
        $c = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$c) { jsonResponse(false, 'Clase no encontrada.'); }
        jsonResponse(true, '', array('clase' => $c));
        break;

    case 'crear':
    case 'editar':
        $id           = (int)(isset($_POST['id']) ? $_POST['id'] : 0);
        $nombre       = sanitize(isset($_POST['nombre'])      ? $_POST['nombre']      : '');
        $tipo         = sanitize(isset($_POST['tipo'])        ? $_POST['tipo']        : '');
        $instructor   = sanitize(isset($_POST['instructor'])  ? $_POST['instructor']  : '');
        $horaInicio   = sanitize(isset($_POST['hora_inicio']) ? $_POST['hora_inicio'] : '');
        $horaFin      = sanitize(isset($_POST['hora_fin'])    ? $_POST['hora_fin']    : '');
        $diasSemana   = isset($_POST['dias_semana']) && is_array($_POST['dias_semana'])
                            ? implode(',', array_map('sanitize', $_POST['dias_semana']))
                            : sanitize(isset($_POST['dias_semana']) ? $_POST['dias_semana'] : '');
        $cupoMaximo   = (int)(isset($_POST['cupo_maximo'])    ? $_POST['cupo_maximo']    : 20);
        $descripcion  = sanitize(isset($_POST['descripcion']) ? $_POST['descripcion'] : '');

        if ($nombre === '' || $horaInicio === '' || $horaFin === '' || $diasSemana === '') {
            jsonResponse(false, 'Nombre, horario y días son obligatorios.');
        }
        if ($cupoMaximo < 1) { $cupoMaximo = 1; }

        if ($action === 'crear') {
            $stmt = $db->prepare("
                INSERT INTO clases (nombre, tipo, instructor, hora_inicio, hora_fin, dias_semana, cupo_maximo, descripcion, activa, created_at, updated_at)
                VALUES (:nom,:tipo,:inst,:hi,:hf,:dias,:cupo,:desc,1,NOW(),NOW())
            ");
            $stmt->execute(array(':nom'=>$nombre,':tipo'=>$tipo,':inst'=>$instructor,
                ':hi'=>$horaInicio,':hf'=>$horaFin,':dias'=>$diasSemana,
                ':cupo'=>$cupoMaximo,':desc'=>$descripcion));
            jsonResponse(true, 'Clase creada correctamente.', array('id' => (int)$db->lastInsertId()));
        } else {
            if ($id <= 0) { jsonResponse(false, 'ID inválido.'); }
            $stmt = $db->prepare("
                UPDATE clases SET nombre=:nom, tipo=:tipo, instructor=:inst,
                    hora_inicio=:hi, hora_fin=:hf, dias_semana=:dias,
                    cupo_maximo=:cupo, descripcion=:desc, updated_at=NOW()
                WHERE id=:id
            ");
            $stmt->execute(array(':nom'=>$nombre,':tipo'=>$tipo,':inst'=>$instructor,
                ':hi'=>$horaInicio,':hf'=>$horaFin,':dias'=>$diasSemana,
                ':cupo'=>$cupoMaximo,':desc'=>$descripcion,':id'=>$id));
            jsonResponse(true, 'Clase actualizada correctamente.');
        }
        break;

    case 'cambiar_estado':
        $id     = (int)(isset($_POST['id']) ? $_POST['id'] : 0);
        $activa = (int)(isset($_POST['activa']) ? $_POST['activa'] : 0);
        if ($id <= 0) { jsonResponse(false, 'ID inválido.'); }
        $stmt = $db->prepare("UPDATE clases SET activa=:a, updated_at=NOW() WHERE id=:id");
        $stmt->execute(array(':a' => $activa, ':id' => $id));
        jsonResponse(true, $activa ? 'Clase activada.' : 'Clase desactivada.');
        break;

    // Cupos disponibles en una fecha específica
    case 'cupos':
        $id    = (int)(isset($_GET['id'])   ? $_GET['id']   : 0);
        $fecha = isset($_GET['fecha']) ? trim($_GET['fecha']) : '';
        if ($id <= 0 || $fecha === '') { jsonResponse(false, 'Parámetros inválidos.'); }
        $stmt  = $db->prepare("SELECT cupo_maximo FROM clases WHERE id=:id LIMIT 1");
        $stmt->execute(array(':id' => $id));
        $c = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$c) { jsonResponse(false, 'Clase no encontrada.'); }
        $stmt2 = $db->prepare("SELECT COUNT(*) AS ocupados FROM inscripciones WHERE clase_id=:id AND fecha=:fecha AND estado NOT IN ('cancelado')");
        $stmt2->execute(array(':id'=>$id,':fecha'=>$fecha));
        $r = $stmt2->fetch(PDO::FETCH_ASSOC);
        $ocupados  = (int)$r['ocupados'];
        $maximo    = (int)$c['cupo_maximo'];
        $libres    = max(0, $maximo - $ocupados);
        jsonResponse(true, '', array('cupo_maximo'=>$maximo,'ocupados'=>$ocupados,'libres'=>$libres));
        break;

    default:
        jsonResponse(false, 'Acción no reconocida.');
}
