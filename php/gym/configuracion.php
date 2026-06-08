<?php
/**
 * IronLab GymApp — API de Configuración global
 * Permite al admin gestionar ajustes del sistema, incluyendo recordatorios.
 * Compatible con PHP 8.4
 */
require_once __DIR__ . '/../config.php';
requireLogin();

header('Content-Type: application/json; charset=utf-8');
$db     = getDBConnection();
$action = isset($_REQUEST['action']) ? trim($_REQUEST['action']) : '';
if (!$db) { jsonResponse(false, 'Error de conexión.'); }

switch ($action) {

    case 'obtener':
        $stmt = $db->query("SELECT clave, valor, descripcion FROM configuracion ORDER BY clave ASC");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $config = array();
        foreach ($rows as $r) {
            $config[$r['clave']] = $r['valor'];
        }
        jsonResponse(true, '', array('config' => $config));
        break;

    case 'guardar':
        $permitidas = array(
            'gym_nombre', 'gym_direccion', 'gym_telefono',
            'recordatorio_activo', 'recordatorio_horas',
        );
        $actualizados = 0;
        foreach ($permitidas as $clave) {
            if (isset($_POST[$clave])) {
                $valor = trim((string) $_POST[$clave]);
                // Validaciones específicas
                if ($clave === 'recordatorio_horas') {
                    // Solo números separados por comas
                    $partes = explode(',', $valor);
                    $valid  = array();
                    foreach ($partes as $p) {
                        $p = trim($p);
                        if (is_numeric($p) && (int)$p > 0 && (int)$p <= 168) {
                            $valid[] = (int)$p;
                        }
                    }
                    if (empty($valid)) {
                        jsonResponse(false, 'Debes ingresar al menos una hora válida (ej: 24 o 24,2).');
                    }
                    $valor = implode(',', $valid);
                }
                if ($clave === 'recordatorio_activo') {
                    $valor = $valor ? '1' : '0';
                }
                $stmt = $db->prepare("
                    INSERT INTO configuracion (clave, valor) VALUES (:c, :v)
                    ON DUPLICATE KEY UPDATE valor = VALUES(valor), updated_at = NOW()
                ");
                $stmt->execute(array(':c' => $clave, ':v' => $valor));
                $actualizados++;
            }
        }
        jsonResponse(true, 'Configuración guardada correctamente.', array('actualizados' => $actualizados));
        break;

    default:
        jsonResponse(false, 'Acción no reconocida.');
}
