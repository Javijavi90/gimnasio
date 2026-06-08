<?php
/**
 * Calendario público — semana móvil (7 días desde hoy) con clases por hora.
 * Compatible con PHP 8.4
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../helpers/socio_auth.php';
require_once __DIR__ . '/../helpers/inscripcion_core.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

$db = getDBConnection();
if (!$db) {
    jsonResponse(false, 'Error de conexión a la base de datos.');
}

$action = isset($_REQUEST['action']) ? trim($_REQUEST['action']) : 'semana';
if ($action !== 'semana') {
    jsonResponse(false, 'Acción no reconocida.');
}

$gymNombre = GYM_NAME;
$gymNombre = getConfig($db, 'gym_nombre', $gymNombre);

$diasLabels = array('Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb');
$mesesCorto = array('ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic');

$dias = array();
$fechas = array();
for ($i = 0; $i < 7; $i++) {
    $ts = strtotime('+' . $i . ' days');
    $fecha = date('Y-m-d', $ts);
    $fechas[] = $fecha;
    $dias[] = array(
        'fecha'       => $fecha,
        'dia_semana'  => gym_dia_semana_es($fecha),
        'label_corto' => $diasLabels[(int) date('w', $ts)],
        'label_dia'   => (int) date('j', $ts),
        'label_mes'   => $mesesCorto[(int) date('n', $ts) - 1],
        'es_hoy'      => ($i === 0),
    );
}

$stmtClases = $db->query("
    SELECT id, nombre, tipo, instructor, hora_inicio, hora_fin, dias_semana, cupo_maximo, descripcion
    FROM clases WHERE activa = 1 ORDER BY hora_inicio ASC
");
$clases = $stmtClases->fetchAll(PDO::FETCH_ASSOC);

$horaMin = 23;
$horaMax = 0;
$eventos = array();
$misInscripciones = array();

if (isSocioLoggedIn()) {
    $stmtMis = $db->prepare("
        SELECT clase_id, fecha, estado
        FROM inscripciones
        WHERE socio_id = :sid AND fecha BETWEEN :d1 AND :d2 AND estado NOT IN ('cancelado')
    ");
    $stmtMis->execute(array(
        ':sid' => (int) $_SESSION['socio_id'],
        ':d1'  => $fechas[0],
        ':d2'  => $fechas[6],
    ));
    foreach ($stmtMis->fetchAll(PDO::FETCH_ASSOC) as $m) {
        $misInscripciones[$m['clase_id'] . '|' . $m['fecha']] = $m['estado'];
    }
}

foreach ($fechas as $fecha) {
    $diaSemana = gym_dia_semana_es($fecha);
    foreach ($clases as $clase) {
        $diasPermitidos = array_map('trim', array_map('strtolower', explode(',', $clase['dias_semana'])));
        if (!in_array($diaSemana, $diasPermitidos, true)) {
            continue;
        }

        $hi = substr($clase['hora_inicio'], 0, 5);
        $hf = substr($clase['hora_fin'], 0, 5);
        $horaSlot = (int) substr($hi, 0, 2);
        if ($horaSlot < $horaMin) {
            $horaMin = $horaSlot;
        }
        $horaFinSlot = (int) substr($hf, 0, 2);
        if ($horaFinSlot > $horaMax) {
            $horaMax = $horaFinSlot;
        }

        $stmtCupo = $db->prepare("
            SELECT COUNT(*) AS ocupados FROM inscripciones
            WHERE clase_id = :cid AND fecha = :fecha AND estado NOT IN ('cancelado')
        ");
        $stmtCupo->execute(array(':cid' => (int) $clase['id'], ':fecha' => $fecha));
        $ocupados = (int) $stmtCupo->fetchColumn();
        $maximo   = (int) $clase['cupo_maximo'];
        $key      = (int) $clase['id'] . '|' . $fecha;
        $yaInscrito = isset($misInscripciones[$key]);
        $estadoInscripcion = $yaInscrito ? $misInscripciones[$key] : null;

        $eventos[] = array(
            'clase_id'           => (int) $clase['id'],
            'fecha'              => $fecha,
            'nombre'             => $clase['nombre'],
            'tipo'               => $clase['tipo'],
            'instructor'         => $clase['instructor'],
            'hora_inicio'        => $hi,
            'hora_fin'           => $hf,
            'hora_slot'          => $horaSlot,
            'cupo_maximo'        => $maximo,
            'ocupados'           => $ocupados,
            'libres'             => max(0, $maximo - $ocupados),
            'lleno'              => ($ocupados >= $maximo),
            'ya_inscrito'        => $yaInscrito,
            'estado_inscripcion' => $estadoInscripcion,
        );
    }
}

if ($horaMin > $horaMax) {
    $horaMin = 6;
    $horaMax = 22;
}

$horas = array();
for ($h = $horaMin; $h <= $horaMax; $h++) {
    $horas[] = array(
        'valor' => $h,
        'label' => str_pad((string) $h, 2, '0', STR_PAD_LEFT) . ':00',
    );
}

jsonResponse(true, '', array(
    'gym_nombre' => $gymNombre,
    'semana'     => array(
        'inicio' => $fechas[0],
        'fin'    => $fechas[6],
        'dias'   => $dias,
        'horas'  => $horas,
    ),
    'eventos'    => $eventos,
    'socio'      => gym_socio_datos_sesion(),
));
