<?php
/**
 * Archivo corregido para el servidor: api/pending_prints.php
 * 
 * NOTA: Reemplazar el archivo actual en tu servidor con este código
 */

// Configuración de errores para debugging
error_reporting(E_ALL);
ini_set('display_errors', 0); // NO mostrar errores en producción
ini_set('log_errors', 1);

// Headers CORS y JSON
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Función para enviar respuesta JSON y terminar
function sendJsonResponse($data, $httpCode = 200) {
    if (!headers_sent()) {
        http_response_code($httpCode);
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Función para log de errores
function logError($message, $context = []) {
    $timestamp = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $logMessage = "[$timestamp] [IP: $ip] $message";
    if (!empty($context)) {
        $logMessage .= " | Context: " . json_encode($context);
    }
    error_log($logMessage);
}

// Verificar método HTTP
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'])) {
    sendJsonResponse(['success' => false, 'error' => 'Método no permitido'], 405);
}

// Cargar configuración
try {
    if (!file_exists('../config/config.php')) {
        throw new Exception('Archivo de configuración no encontrado');
    }
    require_once '../config/config.php';
    
    if (!defined('SITE_NAME')) {
        throw new Exception('SITE_NAME no está definido en la configuración');
    }
    
} catch (Exception $e) {
    logError("Error de configuración: " . $e->getMessage());
    sendJsonResponse(['success' => false, 'error' => 'Error de configuración del servidor'], 500);
}

// Cargar base de datos
try {
    if (!file_exists('../includes/db.php')) {
        throw new Exception('Archivo de base de datos no encontrado');
    }
    require_once '../includes/db.php';
    
} catch (Exception $e) {
    logError("Error de base de datos: " . $e->getMessage());
    sendJsonResponse(['success' => false, 'error' => 'Error de base de datos'], 500);
}

// Verificar que la tabla existe
try {
    $db = getDB();
    
    // Verificar si la tabla print_queue existe
    if (DB_TYPE === 'mysql') {
        $stmt = $db->prepare("SHOW TABLES LIKE 'print_queue'");
    } else {
        $stmt = $db->prepare("SELECT name FROM sqlite_master WHERE type='table' AND name='print_queue'");
    }
    $stmt->execute();
    
    if (!$stmt->fetch()) {
        // Crear tabla si no existe
        createPrintQueueTable($db);
    }
    
} catch (Exception $e) {
    logError("Error verificando tabla: " . $e->getMessage());
    sendJsonResponse(['success' => false, 'error' => 'Error de base de datos'], 500);
}

// Función para crear la tabla print_queue
function createPrintQueueTable($db) {
    if (DB_TYPE === 'mysql') {
        $sql = "
        CREATE TABLE IF NOT EXISTS print_queue (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT NULL,
            print_type ENUM('order_ticket', 'daily_report', 'test_print') NOT NULL,
            status ENUM('pending', 'printed', 'failed') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            printed_at TIMESTAMP NULL,
            attempts INT DEFAULT 0,
            error_message TEXT NULL,
            INDEX idx_status (status),
            INDEX idx_created (created_at),
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
    } else {
        $sql = "
        CREATE TABLE IF NOT EXISTS print_queue (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_id INTEGER NULL,
            print_type TEXT NOT NULL CHECK (print_type IN ('order_ticket', 'daily_report', 'test_print')),
            status TEXT DEFAULT 'pending' CHECK (status IN ('pending', 'printed', 'failed')),
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            printed_at DATETIME NULL,
            attempts INTEGER DEFAULT 0,
            error_message TEXT NULL,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
        )
        ";
    }
    
    $db->exec($sql);
    logError("Tabla print_queue creada automáticamente");
}

// Autenticación
$authToken = '';

// Obtener token según método
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $authToken = $_GET['token'] ?? '';
} else {
    // POST - puede estar en query string o en JSON body
    $authToken = $_GET['token'] ?? $_POST['token'] ?? '';
    
    if (empty($authToken)) {
        $input = json_decode(file_get_contents('php://input'), true);
        if ($input && isset($input['token'])) {
            $authToken = $input['token'];
        }
    }
}

if (empty($authToken)) {
    logError("Token de autenticación faltante");
    sendJsonResponse(['success' => false, 'error' => 'Token de autenticación requerido'], 401);
}

// Verificar token
$expectedToken = hash('sha256', SITE_NAME . date('Y-m-d'));
if ($authToken !== $expectedToken) {
    logError("Token de autenticación inválido", [
        'provided' => substr($authToken, 0, 16) . '...',
        'expected' => substr($expectedToken, 0, 16) . '...',
        'site_name' => SITE_NAME,
        'date' => date('Y-m-d')
    ]);
    sendJsonResponse(['success' => false, 'error' => 'Token de autenticación inválido'], 401);
}

// Procesar solicitud
try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        handleGetPendingJobs($db);
    } else {
        handleUpdateJobStatus($db);
    }
    
} catch (PDOException $e) {
    logError("Error de base de datos: " . $e->getMessage());
    sendJsonResponse(['success' => false, 'error' => 'Error de base de datos'], 500);
    
} catch (Exception $e) {
    logError("Error general: " . $e->getMessage());
    sendJsonResponse(['success' => false, 'error' => $e->getMessage()], 400);
}

function handleGetPendingJobs($db) {
    try {
        // Obtener trabajos pendientes
        $stmt = $db->prepare("
            SELECT 
                pq.id,
                pq.order_id,
                pq.print_type,
                pq.created_at,
                pq.attempts,
                COALESCE(o.order_code, '') as order_code,
                COALESCE(o.customer_name, '') as customer_name,
                COALESCE(o.status, '') as order_status,
                COALESCE(o.order_type, '') as order_type,
                COALESCE(o.queue_type, '') as queue_type,
                COALESCE(o.total, 0) as total
            FROM print_queue pq
            LEFT JOIN orders o ON pq.order_id = o.id
            WHERE pq.status = 'pending'
            ORDER BY 
                CASE pq.print_type 
                    WHEN 'order_ticket' THEN 1
                    WHEN 'daily_report' THEN 2
                    WHEN 'test_print' THEN 3
                    ELSE 4
                END,
                pq.created_at ASC
            LIMIT 10
        ");
        
        $stmt->execute();
        $pending = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Procesar datos adicionales
        foreach ($pending as &$job) {
            // Tiempo en cola
            try {
                $createdTime = new DateTime($job['created_at']);
                $now = new DateTime();
                $diff = $now->diff($createdTime);
                $job['time_in_queue'] = $diff->format('%H:%I:%S');
            } catch (Exception $e) {
                $job['time_in_queue'] = '00:00:00';
            }
            
            // Formatear total - LÍNEA CORREGIDA
            if ($job['total'] > 0) {
                $job['total_formatted'] = '$' . number_format($job['total'], 0, ',', '.');
            } else {
                $job['total_formatted'] = '';
            }
            
            // Limpiar campos nulos
            $job['order_code'] = $job['order_code'] ?: '';
            $job['customer_name'] = $job['customer_name'] ?: '';
        }
        
        // Log solo si hay trabajos
        if (!empty($pending)) {
            logError("Cliente accedió - " . count($pending) . " trabajos pendientes");
        }
        
        sendJsonResponse([
            'success' => true,
            'data' => $pending,
            'count' => count($pending),
            'server_time' => date('Y-m-d H:i:s'),
            'server_info' => [
                'php_version' => PHP_VERSION,
                'db_type' => DB_TYPE,
                'site_name' => SITE_NAME
            ]
        ]);
        
    } catch (Exception $e) {
        throw new Exception('Error obteniendo trabajos pendientes: ' . $e->getMessage());
    }
}

function handleUpdateJobStatus($db) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Datos JSON inválidos o faltantes');
    }
    
    $queueId = (int)($input['queue_id'] ?? 0);
    $status = $input['status'] ?? '';
    $error = $input['error'] ?? null;
    
    if ($queueId <= 0) {
        throw new Exception('ID de cola requerido y debe ser mayor a 0');
    }
    
    if (!in_array($status, ['printed', 'failed'])) {
        throw new Exception('Estado inválido. Debe ser "printed" o "failed"');
    }
    
    // Verificar que el trabajo existe
    $checkStmt = $db->prepare("
        SELECT pq.*, COALESCE(o.order_code, '') as order_code 
        FROM print_queue pq 
        LEFT JOIN orders o ON pq.order_id = o.id 
        WHERE pq.id = ?
    ");
    $checkStmt->execute([$queueId]);
    $job = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$job) {
        throw new Exception('Trabajo no encontrado con ID: ' . $queueId);
    }
    
    if ($job['status'] !== 'pending') {
        throw new Exception('El trabajo ya fue procesado (estado actual: ' . $job['status'] . ')');
    }
    
    // Actualizar estado
    try {
        $db->beginTransaction();
        
        if ($status === 'printed') {
            $stmt = $db->prepare("
                UPDATE print_queue 
                SET status = 'printed', printed_at = " . (DB_TYPE === 'mysql' ? 'NOW()' : 'datetime()') . "
                WHERE id = ? AND status = 'pending'
            ");
            $stmt->execute([$queueId]);
            
            logError("Trabajo completado", [
                'job_id' => $queueId,
                'type' => $job['print_type'],
                'order_code' => $job['order_code']
            ]);
            
        } else {
            $stmt = $db->prepare("
                UPDATE print_queue 
                SET status = 'failed', attempts = attempts + 1, error_message = ? 
                WHERE id = ? AND status = 'pending'
            ");
            $stmt->execute([$error, $queueId]);
            
            logError("Trabajo falló", [
                'job_id' => $queueId,
                'type' => $job['print_type'],
                'order_code' => $job['order_code'],
                'error' => $error,
                'attempts' => $job['attempts'] + 1
            ]);
        }
        
        if ($stmt->rowCount() === 0) {
            throw new Exception('No se pudo actualizar el trabajo - posible condición de carrera');
        }
        
        $db->commit();
        
    } catch (Exception $e) {
        $db->rollBack();
        throw new Exception('Error actualizando trabajo: ' . $e->getMessage());
    }
    
    sendJsonResponse([
        'success' => true,
        'message' => $status === 'printed' ? 'Trabajo marcado como impreso' : 'Trabajo marcado como fallido',
        'job_info' => [
            'id' => $queueId,
            'type' => $job['print_type'],
            'order_code' => $job['order_code'],
            'status' => $status,
            'attempts' => $status === 'failed' ? $job['attempts'] + 1 : $job['attempts']
        ]
    ]);
}

// Limpieza automática (ejecutar una vez por hora)
if (date('i') === '00') {
    try {
        $stmt = $db->prepare("
            DELETE FROM print_queue 
            WHERE status IN ('printed', 'failed') 
            AND created_at < " . (DB_TYPE === 'mysql' ? 'DATE_SUB(NOW(), INTERVAL 30 DAY)' : 'datetime(\'now\', \'-30 days\')')
        );
        $stmt->execute();
        
        $deleted = $stmt->rowCount();
        if ($deleted > 0) {
            logError("Limpieza automática: eliminados $deleted trabajos antiguos");
        }
        
    } catch (Exception $e) {
        logError("Error en limpieza automática: " . $e->getMessage());
    }
}
?>