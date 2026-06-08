<?php
/**
 * Autenticación de socios en el portal público.
 * Método: RUT (cédula) + últimos 4 dígitos del teléfono registrado.
 * Compatible con PHP 8.4
 */

if (!function_exists('gym_normalizar_rut')) {
    function gym_normalizar_rut($rut) {
        $rut = strtoupper(preg_replace('/[^0-9K]/', '', trim((string) $rut)));
        return $rut;
    }
}

if (!function_exists('gym_normalizar_telefono_digitos')) {
    function gym_normalizar_telefono_digitos($telefono) {
        return preg_replace('/\D/', '', trim((string) $telefono));
    }
}

if (!function_exists('gym_socio_pin_valido')) {
    function gym_socio_pin_valido($telefono, $pin) {
        $digitos = gym_normalizar_telefono_digitos($telefono);
        $pin     = gym_normalizar_telefono_digitos($pin);
        if (strlen($pin) !== 4 || strlen($digitos) < 4) {
            return false;
        }
        return substr($digitos, -4) === $pin;
    }
}

if (!function_exists('isSocioLoggedIn')) {
    function isSocioLoggedIn() {
        return isset($_SESSION['socio_id']) && (int) $_SESSION['socio_id'] > 0;
    }
}

if (!function_exists('requireSocioLogin')) {
    function requireSocioLogin() {
        if (!isSocioLoggedIn()) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array(
                'success' => false,
                'message' => 'Debes identificarte para inscribirte.',
                'auth_required' => true,
            ));
            exit;
        }
    }
}

if (!function_exists('gym_socio_establecer_sesion')) {
    function gym_socio_establecer_sesion($socio) {
        $_SESSION['socio_id']      = (int) $socio['id'];
        $_SESSION['socio_nombre']  = $socio['nombre'];
        $_SESSION['socio_apellido']= isset($socio['apellido']) ? $socio['apellido'] : '';
        $_SESSION['socio_plan']    = $socio['plan'];
        $_SESSION['socio_telefono']= $socio['telefono'];
    }
}

if (!function_exists('gym_socio_cerrar_sesion')) {
    function gym_socio_cerrar_sesion() {
        unset(
            $_SESSION['socio_id'],
            $_SESSION['socio_nombre'],
            $_SESSION['socio_apellido'],
            $_SESSION['socio_plan'],
            $_SESSION['socio_telefono']
        );
    }
}

if (!function_exists('gym_socio_datos_sesion')) {
    function gym_socio_datos_sesion() {
        if (!isSocioLoggedIn()) {
            return null;
        }
        return array(
            'id'      => (int) $_SESSION['socio_id'],
            'nombre'  => isset($_SESSION['socio_nombre']) ? $_SESSION['socio_nombre'] : '',
            'apellido'=> isset($_SESSION['socio_apellido']) ? $_SESSION['socio_apellido'] : '',
            'plan'    => isset($_SESSION['socio_plan']) ? $_SESSION['socio_plan'] : '',
        );
    }
}

if (!function_exists('gym_buscar_socio_por_rut')) {
    function gym_buscar_socio_por_rut($db, $rutNormalizado) {
        if ($rutNormalizado === '') {
            return null;
        }
        $stmt = $db->query("
            SELECT id, nombre, apellido, telefono, cedula, plan, estado, fecha_vencimiento
            FROM socios
            WHERE cedula IS NOT NULL AND TRIM(cedula) <> ''
        ");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            if (gym_normalizar_rut($row['cedula']) === $rutNormalizado) {
                return $row;
            }
        }
        return null;
    }
}
