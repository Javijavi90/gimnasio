<?php
/**
 * Autenticación pública de socios (RUT + PIN teléfono).
 * Compatible con PHP 8.4
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../helpers/socio_auth.php';

header('Content-Type: application/json; charset=utf-8');

$db     = getDBConnection();
$action = isset($_REQUEST['action']) ? trim($_REQUEST['action']) : '';

if (!$db) {
    jsonResponse(false, 'Error de conexión a la base de datos.');
}

switch ($action) {

    case 'estado':
        jsonResponse(true, '', array('socio' => gym_socio_datos_sesion()));
        break;

    case 'login':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            jsonResponse(false, 'Método no permitido.');
        }
        $rut = gym_normalizar_rut(isset($_POST['rut']) ? $_POST['rut'] : '');
        $pin = gym_normalizar_telefono_digitos(isset($_POST['pin']) ? $_POST['pin'] : '');

        if ($rut === '' || strlen($pin) !== 4) {
            jsonResponse(false, 'Ingresa tu RUT y los últimos 4 dígitos de tu teléfono registrado.');
        }

        $socio = gym_buscar_socio_por_rut($db, $rut);
        if (!$socio) {
            jsonResponse(false, 'RUT no registrado. Si eres socio, contacta recepción.');
        }
        if ($socio['estado'] !== 'activo') {
            jsonResponse(false, 'Tu membresía no está activa. Contacta recepción.');
        }
        if (!gym_socio_pin_valido($socio['telefono'], $pin)) {
            jsonResponse(false, 'Los últimos 4 dígitos del teléfono no coinciden con nuestros registros.');
        }

        gym_socio_establecer_sesion($socio);
        jsonResponse(true, '¡Hola, ' . $socio['nombre'] . '!', array('socio' => gym_socio_datos_sesion()));
        break;

    case 'logout':
        gym_socio_cerrar_sesion();
        jsonResponse(true, 'Sesión cerrada.');
        break;

    default:
        jsonResponse(false, 'Acción no reconocida.');
}
