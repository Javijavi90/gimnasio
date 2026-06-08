<?php
/**
 * IronLab GymApp — Login de administradores
 * Compatible con PHP 8.4
 */
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Método no permitido.');
}

$usuario = sanitize(isset($_POST['usuario']) ? $_POST['usuario'] : '');
$clave   = isset($_POST['clave']) ? $_POST['clave'] : '';

if (empty($usuario) || empty($clave)) {
    jsonResponse(false, 'Usuario y contraseña son requeridos.');
}

$db = getDBConnection();
if (!$db) {
    jsonResponse(false, 'Error de conexión a la base de datos.');
}

try {
    $stmt = $db->prepare("
        SELECT id, nombre, apellido, nombre_usuario, clave, correo, perfil, estado
        FROM usuarios
        WHERE nombre_usuario = ? OR correo = ?
        LIMIT 1
    ");
    $stmt->execute(array($usuario, $usuario));
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        jsonResponse(false, 'Usuario no encontrado.');
    }

    if ($user['estado'] !== 'activo') {
        jsonResponse(false, 'Esta cuenta está desactivada. Contacta al administrador.');
    }

    // Verificación ultra-flexible (Hash Bcrypt, MD5, SHA-1 o Texto Plano)
    $password_valida = false;
    $hash_db = $user['clave'];

    if (password_verify($clave, $hash_db)) {
        // Es un hash Bcrypt válido
        $password_valida = true;
    } elseif (md5($clave) === $hash_db) {
        // Es un hash MD5 (32 caracteres)
        $password_valida = true;
    } elseif (sha1($clave) === $hash_db) {
        // Es un hash SHA-1 (40 caracteres)
        $password_valida = true;
    } elseif ($clave === $hash_db) {
        // Es texto plano
        $password_valida = true;
    }

    if (!$password_valida) {
        jsonResponse(false, 'Contraseña incorrecta.');
    }

    // Establecer sesión
    $_SESSION['user_id']        = $user['id'];
    $_SESSION['perfil']         = $user['perfil'];
    $_SESSION['nombre_usuario'] = $user['nombre_usuario'];
    $_SESSION['nombre']         = $user['nombre'];
    $_SESSION['apellido']       = isset($user['apellido']) ? $user['apellido'] : '';
    $_SESSION['correo']         = $user['correo'];

    // Actualizar último login
    $stmt2 = $db->prepare("UPDATE usuarios SET last_login = NOW() WHERE id = :id");
    $stmt2->execute(array(':id' => $user['id']));

    jsonResponse(true, '¡Bienvenido, ' . htmlspecialchars($user['nombre']) . '!', array(
        'redirect' => 'dashboard.php',
        'perfil'   => $user['perfil']
    ));

} catch (PDOException $e) {
    error_log('GymApp login error: ' . $e->getMessage());
    jsonResponse(false, 'Error interno del servidor.');
}
?>
