<?php
/**
 * IronLab GymApp — Cierre de sesión
 * Compatible con PHP 8.4
 */
require_once __DIR__ . '/../config.php';

// Limpiar todas las variables de sesión
$_SESSION = array();

// Destruir la cookie de sesión si existe
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Destruir la sesión
session_destroy();

// Redirigir a la landing page (index.html)
header('Location: ../../index.html');
exit;
?>
