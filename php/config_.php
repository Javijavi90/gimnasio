<?php
/**
 * IronLab GymApp — Configuración central
 * Compatible con PHP 8.4 (PDO, sesiones, helpers).
 * Lee credenciales desde .env (parse_ini_file).
 */

// ============================================================
// POLYFILL: http_response_code (PHP < 5.4)
// ============================================================
if (!function_exists('http_response_code')) {
    function http_response_code($new_code = null) {
        static $code = 200;
        if ($new_code !== null) {
            $code = (int) $new_code;
            $protocol = isset($_SERVER['SERVER_PROTOCOL']) ? $_SERVER['SERVER_PROTOCOL'] : 'HTTP/1.0';
            @header($protocol . ' ' . $code);
        }
        return $code;
    }
}

// ============================================================
// POLYFILL: password_hash / password_verify (PHP < 5.5)
// ============================================================
if (!function_exists('password_hash')) {
    require_once __DIR__ . '/password_compat/password.php';
}

// ============================================================
// CARGA DEL ARCHIVO .env
// ============================================================
$_gymEnvFile = dirname(__DIR__) . '/.env';
if (is_readable($_gymEnvFile)) {
    $__envVars = parse_ini_file($_gymEnvFile);
    if (is_array($__envVars)) {
        foreach ($__envVars as $__k => $__v) {
            if (!getenv($__k)) {
                putenv($__k . '=' . $__v);
            }
        }
    }
    unset($__envVars, $__k, $__v);
}
unset($_gymEnvFile);

// Helper para leer .env
function env($key, $default = '') {
    $v = getenv($key);
    return ($v !== false && $v !== '') ? $v : $default;
}

// ============================================================
// CONSTANTES DE BASE DE DATOS
// ============================================================
define('DB_HOST',    env('DB_HOST',    'localhost'));
define('DB_NAME',    env('DB_NAME',    'bddcoman_gimnasio'));
define('DB_USER',    env('DB_USER',    ''));
define('DB_PASS',    env('DB_PASS',    ''));
define('DB_CHARSET', env('DB_CHARSET', 'utf8mb4'));

// ============================================================
// CONSTANTES DE SITIO Y GIMNASIO
// ============================================================
define('GYM_NAME',  env('SITE_NAME', 'IronLab'));
define('SITE_NAME', GYM_NAME);
define('SITE_URL',  env('SITE_URL',  'https://www.bddcomando.net/gimnasio'));

if (!defined('APP_TIMEZONE')) {
    define('APP_TIMEZONE', env('APP_TIMEZONE', 'America/Santiago'));
}
if (function_exists('date_default_timezone_set')) {
    @date_default_timezone_set(APP_TIMEZONE);
}

// ============================================================
// CONSTANTES WHATSAPP
// ============================================================
if (!defined('WHATSAPP_API_URL')) {
    define('WHATSAPP_API_URL', env('WHATSAPP_API_URL', ''));
}
if (!defined('WHATSAPP_API_KEY')) {
    define('WHATSAPP_API_KEY', env('WHATSAPP_API_KEY', ''));
}

// ============================================================
// CONSTANTES SMTP (opcional)
// ============================================================
define('SMTP_HOST',      env('SMTP_HOST', ''));
define('SMTP_PORT',      (int) env('SMTP_PORT', 587));
define('SMTP_USER',      env('SMTP_USER', ''));
define('SMTP_PASS',      env('SMTP_PASS', ''));
define('SMTP_FROM',      env('SMTP_FROM', ''));
define('SMTP_FROM_NAME', env('SMTP_FROM_NAME', GYM_NAME));

// ============================================================
// CONSTANTES GENERALES
// ============================================================
define('SESSION_LIFETIME', 28800); // 8 horas
define('CRON_KEY', env('CRON_KEY', 'ironlab_cron_2026'));

// ============================================================
// HORARIOS POR PLAN (validación de inscripciones)
// ============================================================
// Bronce: mañana (06:00 - 11:59)
// Plata:  tarde  (12:00 - 17:59)
// Oro:    todo   (06:00 - 22:00)
// Nota: Estos valores se usan solo como respaldo (fallback) si la BD falla.
define('PLAN_HORARIOS_DEFAULT', array(
    'bronce' => array('inicio' => '06:00', 'fin' => '15:00'),
    'plata'  => array('inicio' => '12:00', 'fin' => '19:00'),
    'oro'    => array('inicio' => '06:00', 'fin' => '00:00'),
));

// ============================================================
// CONEXIÓN PDO
// ============================================================
function getDBConnection() {
    try {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = array(
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        );
        return new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        error_log('GymApp DB error: ' . $e->getMessage());
        return null;
    }
}

// Lee un valor de configuracion de la BD
function getConfig($db, $clave, $default = '') {
    try {
        $stmt = $db->prepare("SELECT valor FROM configuracion WHERE clave = :clave LIMIT 1");
        $stmt->execute(array(':clave' => $clave));
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return ($row && isset($row['valor'])) ? $row['valor'] : $default;
    } catch (Exception $e) {
        return $default;
    }
}

// ============================================================
// SESIÓN
// ============================================================
$__skipSession = defined('GYM_SKIP_SESSION') && GYM_SKIP_SESSION;
if (!$__skipSession) {
    if (function_exists('session_status')) {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
            session_set_cookie_params(array('lifetime' => SESSION_LIFETIME));
            session_start();
        }
    } else {
        if (session_id() === '') {
            ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
            session_set_cookie_params(array('lifetime' => SESSION_LIFETIME));
            session_start();
        }
    }
}
unset($__skipSession);

// ============================================================
// FUNCIONES AUXILIARES
// ============================================================

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['perfil']) && in_array(
        strtolower($_SESSION['perfil']),
        array('administrador', 'superadmin')
    );
}

function requireLogin() {
    if (!isLoggedIn()) {
        if (
            isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
        ) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array('success' => false, 'message' => 'session_expired'));
            exit;
        }
        header('Location: ' . SITE_URL . '/login.html?error=session');
        exit;
    }
}

function jsonResponse($success, $message, $data = null) {
    if ($data === null) {
        $data = array();
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');
    echo json_encode(array_merge(
        array('success' => $success, 'message' => $message),
        $data
    ));
    exit;
}

function sanitize($input) {
    return htmlspecialchars(trim((string) $input), ENT_QUOTES, 'UTF-8');
}

/**
 * Valida si una hora (HH:MM o HH:MM:SS) está dentro del rango permitido para un plan.
 */
function validarHorarioPlan($plan, $hora) {
    $plan = strtolower(trim((string) $plan));
    $planKey = isset(PLAN_HORARIOS_DEFAULT[$plan]) ? $plan : 'bronce';
    $defaults = PLAN_HORARIOS_DEFAULT[$planKey];
    $db = getDBConnection();
    
    // Obtener horarios de la base de datos
    $inicio = getConfig($db, "plan_{$plan}_inicio", $defaults['inicio']);
    $fin    = getConfig($db, "plan_{$plan}_fin",    $defaults['fin']);

    // Normaliza la hora a HH:MM
    $h = substr(trim((string) $hora), 0, 5);

    // Caso especial para medianoche (00:00)
    if ($fin === '00:00') {
        $fin = '23:59';
    }

    return ($h >= $inicio && $h <= $fin);
}

/**
 * Devuelve el nombre display del plan.
 */
function nombrePlan($plan) {
    $planes = array(
        'bronce' => 'Bronce',
        'plata'  => 'Plata',
        'oro'    => 'Oro',
    );
    return isset($planes[$plan]) ? $planes[$plan] : ucfirst($plan);
}

/**
 * Devuelve el horario permitido del plan como string legible.
 */
function horarioPlan($plan) {
    $plan = strtolower(trim((string) $plan));
    $planKey = isset(PLAN_HORARIOS_DEFAULT[$plan]) ? $plan : 'bronce';
    $defaults = PLAN_HORARIOS_DEFAULT[$planKey];
    $db = getDBConnection();
    
    $inicio = getConfig($db, "plan_{$plan}_inicio", $defaults['inicio']);
    $fin    = getConfig($db, "plan_{$plan}_fin",    $defaults['fin']);

    return $inicio . ' – ' . $fin;
}
?>
