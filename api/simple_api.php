<?php
/**
 * API Simple sin dependencias complejas
 * Archivo: simple_api.php
 * 
 * SUBIR A: /api/simple_api.php
 * USO: https://elreydelosbunuelos.com/api/simple_api.php?token=TOKEN
 */

// Headers básicos
header('Content-Type: application/json');

// Función simple para responder
function respond($data) {
    echo json_encode($data);
    exit;
}

// Verificar token
$token = $_GET['token'] ?? $_POST['token'] ?? '';
$expectedToken = hash('sha256', 'EL_REY_DE_LOS_BUNUELOS' . date('Y-m-d'));

if ($token !== $expectedToken) {
    respond(['success' => false, 'error' => 'Token inválido']);
}

// Conectar a base de datos de forma simple
try {
    // Intentar diferentes métodos de conexión
    if (file_exists('../config/config.php')) {
        require_once '../config/config.php';
    }
    
    // Conexión manual si es necesario
    if (defined('DB_TYPE') && DB_TYPE === 'mysql') {
        $pdo = new PDO(
            "mysql:host=" . (defined('DB_HOST') ? DB_HOST : 'localhost') . ";dbname=" . (defined('DB_NAME') ? DB_NAME : 'elreydel_buenuelos'),
            defined('DB_USER') ? DB_USER : 'elreydel_rey_septiembre2025',
            defined('DB_PASS') ? DB_PASS : 'V2B.Y_CS3vMp[dM+'
        );
    } else {
        // SQLite fallback
        $dbFile = '../database/bunuelos.sqlite';
        if (file_exists($dbFile)) {
            $pdo = new PDO("sqlite:$dbFile");
        } else {
            respond(['success' => false, 'error' => 'Base de datos no encontrada']);
        }
    }
    
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
} catch (Exception $e) {
    respond(['success' => false, 'error' => 'Error de conexión: ' . $e->getMessage()]);
}

// Procesar solicitud
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Obtener trabajos pendientes
    try {
        $stmt = $pdo->prepare("
            SELECT 
                id, 
                order_id, 
                print_type, 
                created_at, 
                attempts
            FROM print_queue 
            WHERE status = 'pending' 
            ORDER BY created_at ASC 
            LIMIT 5
        ");
        $stmt->execute();
        $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        respond([
            'success' => true,
            'data' => $jobs,
            'count' => count($jobs),
            'server_time' => date('Y-m-d H:i:s'),
            'api_version' => 'simple_1.0'
        ]);
        
    } catch (Exception $e) {
        respond(['success' => false, 'error' => 'Error obteniendo trabajos: ' . $e->getMessage()]);
    }
    
} else {
    // Actualizar estado de trabajo
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        respond(['success' => false, 'error' => 'Datos JSON inválidos']);
    }
    
    try {
        $queueId = (int)($input['queue_id'] ?? 0);
        $status = $input['status'] ?? '';
        
        if ($queueId <= 0 || !in_array($status, ['printed', 'failed'])) {
            respond(['success' => false, 'error' => 'Parámetros inválidos']);
        }
        
        if ($status === 'printed') {
            $stmt = $pdo->prepare("UPDATE print_queue SET status = 'printed', printed_at = ? WHERE id = ?");
            $stmt->execute([date('Y-m-d H:i:s'), $queueId]);
        } else {
            $error = $input['error'] ?? 'Error desconocido';
            $stmt = $pdo->prepare("UPDATE print_queue SET status = 'failed', attempts = attempts + 1, error_message = ? WHERE id = ?");
            $stmt->execute([$error, $queueId]);
        }
        
        respond(['success' => true, 'message' => 'Estado actualizado']);
        
    } catch (Exception $e) {
        respond(['success' => false, 'error' => 'Error actualizando: ' . $e->getMessage()]);
    }
}
?>