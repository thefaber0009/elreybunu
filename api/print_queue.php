<?php
/**
 * API para gestionar cola de impresión remota con estado de pago
 * Archivo: print_queue.php - SUBIR A /api/
 */

// Configuración de errores
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Headers
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Manejar OPTIONS request (CORS preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Función para responder y terminar
function sendJsonResponse($data, $httpCode = 200) {
    if (!headers_sent()) {
        http_response_code($httpCode);
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Función de log
function logError($message, $context = []) {
    $timestamp = date('Y-m-d H:i:s');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $logMessage = "[$timestamp] [IP: $ip] $message";
    if (!empty($context)) {
        $logMessage .= " | Context: " . json_encode($context);
    }
    error_log($logMessage);
}

// Solo permitir POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse(['success' => false, 'error' => 'Método no permitido'], 405);
}

// Cargar dependencias
try {
    if (!file_exists('../config/config.php')) {
        throw new Exception('Archivo de configuración no encontrado');
    }
    require_once '../config/config.php';
    
    if (!file_exists('../includes/db.php')) {
        throw new Exception('Archivo de base de datos no encontrado');
    }
    require_once '../includes/db.php';
    
    // Auth es opcional para esta API
    $authLoaded = false;
    if (file_exists('../includes/auth.php')) {
        require_once '../includes/auth.php';
        $authLoaded = true;
    }
    
} catch (Exception $e) {
    logError("Error cargando dependencias: " . $e->getMessage());
    sendJsonResponse(['success' => false, 'error' => 'Error de configuración del servidor'], 500);
}

try {
    // Obtener datos JSON
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Datos JSON inválidos o faltantes');
    }
    
    // Verificar autenticación si está disponible
    if ($authLoaded && class_exists('Auth')) {
        try {
            Auth::requireAdmin();
            
            // Validar CSRF token si está presente
            if (isset($input['csrf_token']) && !Auth::validateCSRFToken($input['csrf_token'])) {
                throw new Exception('Token CSRF inválido');
            }
        } catch (Exception $e) {
            // Si auth falla, continuar sin autenticación por ahora
            logError("Auth no disponible, continuando sin verificación: " . $e->getMessage());
        }
    }
    
    $action = $input['action'] ?? '';
    $db = getDB();
    
    // Verificar que la tabla existe
    if (DB_TYPE === 'mysql') {
        $stmt = $db->prepare("SHOW TABLES LIKE 'print_queue'");
    } else {
        $stmt = $db->prepare("SELECT name FROM sqlite_master WHERE type='table' AND name='print_queue'");
    }
    $stmt->execute();
    
    if (!$stmt->fetch()) {
        createPrintQueueTable($db);
    }
    
    switch ($action) {
        case 'add_to_queue':
            handleAddToQueue($db, $input);
            break;
            
        case 'get_queue_status':
            handleGetQueueStatus($db);
            break;
            
        case 'get_detailed_queue':
            handleGetDetailedQueue($db);
            break;
            
        case 'get_queue_history':
            handleGetQueueHistory($db, $input);
            break;
            
        case 'retry_job':
            handleRetryJob($db, $input);
            break;
            
        case 'cancel_job':
            handleCancelJob($db, $input);
            break;
            
        case 'retry_failed':
            handleRetryFailed($db, $input);
            break;
            
        case 'clear_completed':
            handleClearCompleted($db);
            break;
            
        default:
            throw new Exception('Acción no válida: ' . $action);
    }
    
} catch (PDOException $e) {
    logError("Error de base de datos: " . $e->getMessage());
    sendJsonResponse(['success' => false, 'error' => 'Error de base de datos'], 500);
    
} catch (Exception $e) {
    logError("Error general: " . $e->getMessage());
    sendJsonResponse(['success' => false, 'error' => $e->getMessage()], 400);
}

function createPrintQueueTable($db) {
    if (DB_TYPE === 'mysql') {
        $sql = "
        CREATE TABLE IF NOT EXISTS print_queue (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT NULL,
            print_type ENUM('order_ticket', 'daily_report', 'test_print') NOT NULL,
            payment_method VARCHAR(20) NULL,
            payment_status VARCHAR(20) NULL,
            status ENUM('pending', 'processing', 'printed', 'failed', 'cancelled') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            printed_at TIMESTAMP NULL,
            attempts INT DEFAULT 0,
            last_error TEXT NULL,
            error_message TEXT NULL,
            INDEX idx_status (status),
            INDEX idx_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
    } else {
        $sql = "
        CREATE TABLE IF NOT EXISTS print_queue (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_id INTEGER NULL,
            print_type TEXT NOT NULL CHECK (print_type IN ('order_ticket', 'daily_report', 'test_print')),
            payment_method TEXT NULL,
            payment_status TEXT NULL,
            status TEXT DEFAULT 'pending' CHECK (status IN ('pending', 'processing', 'printed', 'failed', 'cancelled')),
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            printed_at DATETIME NULL,
            attempts INTEGER DEFAULT 0,
            last_error TEXT NULL,
            error_message TEXT NULL
        )
        ";
    }
    
    $db->exec($sql);
    logError("Tabla print_queue creada automáticamente con campos de pago");
}

function handleAddToQueue($db, $input) {
    $orderId = (int)($input['order_id'] ?? 0);
    $printType = $input['print_type'] ?? 'order_ticket';
    $paymentMethod = $input['payment_method'] ?? null;
    $paymentStatus = $input['payment_status'] ?? null;
    
    // Validar tipo de impresión
    $validTypes = ['order_ticket', 'daily_report', 'test_print'];
    if (!in_array($printType, $validTypes)) {
        throw new Exception('Tipo de impresión inválido: ' . $printType);
    }
    
    // Para tickets de pedido, verificar que el pedido existe
    if ($printType === 'order_ticket') {
        if ($orderId <= 0) {
            throw new Exception('ID de pedido requerido para tickets de pedido');
        }
        
        // Verificar que el pedido existe (tabla orders)
        try {
            $checkStmt = $db->prepare("SELECT id, order_code FROM orders WHERE id = ?");
            $checkStmt->execute([$orderId]);
            $order = $checkStmt->fetch();
            
            if (!$order) {
                throw new Exception('Pedido no encontrado con ID: ' . $orderId);
            }
            
            // Verificar que no esté ya en cola
            $existsStmt = $db->prepare("
                SELECT id FROM print_queue 
                WHERE order_id = ? AND print_type = 'order_ticket' AND status = 'pending'
            ");
            $existsStmt->execute([$orderId]);
            if ($existsStmt->fetch()) {
                throw new Exception('Este pedido ya está en la cola de impresión');
            }
            
        } catch (PDOException $e) {
            // Si la tabla orders no existe, continuar sin verificación
            logError("Tabla orders no encontrada, continuando sin verificación: " . $e->getMessage());
        }
    }
    
    // Agregar a la cola
    try {
        $stmt = $db->prepare("
            INSERT INTO print_queue (order_id, print_type, payment_method, payment_status, status, created_at) 
            VALUES (?, ?, ?, ?, 'pending', " . (DB_TYPE === 'mysql' ? 'NOW()' : 'datetime()') . ")
        ");
        $stmt->execute([
            $printType === 'order_ticket' ? $orderId : null, 
            $printType,
            $paymentMethod,
            $paymentStatus
        ]);
        
        $queueId = $db->lastInsertId();
        
        // Log de la acción
        logError("Trabajo agregado a cola", [
            'queue_id' => $queueId,
            'print_type' => $printType,
            'order_id' => $orderId,
            'payment_method' => $paymentMethod,
            'payment_status' => $paymentStatus
        ]);
        
        sendJsonResponse([
            'success' => true,
            'message' => 'Trabajo agregado a la cola de impresión exitosamente',
            'data' => [
                'queue_id' => $queueId,
                'print_type' => $printType,
                'order_id' => $orderId,
                'payment_method' => $paymentMethod,
                'payment_status' => $paymentStatus,
                'status' => 'pending',
                'created_at' => date('Y-m-d H:i:s')
            ]
        ]);
        
    } catch (PDOException $e) {
        logError("Error agregando a cola: " . $e->getMessage());
        throw new Exception('Error agregando trabajo a la cola: ' . $e->getMessage());
    }
}

function handleGetQueueStatus($db) {
    try {
        // Estadísticas de la cola
        $stmt = $db->prepare("
            SELECT 
                COUNT(*) as total_pending,
                SUM(CASE WHEN print_type = 'order_ticket' THEN 1 ELSE 0 END) as pending_tickets,
                SUM(CASE WHEN print_type = 'daily_report' THEN 1 ELSE 0 END) as pending_reports,
                SUM(CASE WHEN print_type = 'test_print' THEN 1 ELSE 0 END) as pending_tests,
                MAX(created_at) as last_added,
                MIN(created_at) as oldest_pending
            FROM print_queue 
            WHERE status = 'pending'
        ");
        $stmt->execute();
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Estadísticas del día
        $dailyStmt = $db->prepare("
            SELECT 
                COUNT(*) as total_today,
                SUM(CASE WHEN status = 'printed' THEN 1 ELSE 0 END) as printed_today,
                SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_today
            FROM print_queue 
            WHERE DATE(created_at) = " . (DB_TYPE === 'mysql' ? 'CURDATE()' : 'date()') . "
        ");
        $dailyStmt->execute();
        $dailyStats = $dailyStmt->fetch(PDO::FETCH_ASSOC);
        
        sendJsonResponse([
            'success' => true,
            'data' => [
                'pending' => $stats,
                'daily' => $dailyStats,
                'last_check' => date('Y-m-d H:i:s')
            ]
        ]);
        
    } catch (Exception $e) {
        throw new Exception('Error obteniendo estadísticas: ' . $e->getMessage());
    }
}

function handleGetDetailedQueue($db) {
    try {
        // Obtener trabajos pendientes, procesando y fallidos con detalles completos
        $pendingStmt = $db->prepare("
            SELECT 
                pq.id,
                pq.order_id,
                pq.print_type,
                pq.payment_method,
                pq.payment_status,
                pq.status,
                pq.created_at,
                pq.printed_at,
                pq.attempts,
                pq.last_error,
                pq.error_message,
                COALESCE(o.order_code, '') as order_code,
                COALESCE(o.customer_name, '') as customer_name
            FROM print_queue pq
            LEFT JOIN orders o ON pq.order_id = o.id
            WHERE pq.status IN ('pending', 'processing', 'failed')
            ORDER BY 
                CASE pq.status
                    WHEN 'processing' THEN 1
                    WHEN 'pending' THEN 2
                    WHEN 'failed' THEN 3
                END,
                pq.created_at ASC
        ");
        $pendingStmt->execute();
        $pendingJobs = $pendingStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Obtener estadísticas generales
        $statsStmt = $db->prepare("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing,
                SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed,
                SUM(CASE WHEN status = 'printed' THEN 1 ELSE 0 END) as printed_today,
                SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
            FROM print_queue
            WHERE DATE(created_at) = " . (DB_TYPE === 'mysql' ? 'CURDATE()' : 'date()') . "
        ");
        $statsStmt->execute();
        $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
        
        sendJsonResponse([
            'success' => true,
            'data' => [
                'pending' => [
                    'total_pending' => count($pendingJobs),
                    'items' => $pendingJobs
                ],
                'stats' => $stats,
                'last_update' => date('Y-m-d H:i:s')
            ]
        ]);
        
    } catch (Exception $e) {
        logError("Error en handleGetDetailedQueue: " . $e->getMessage());
        throw new Exception('Error obteniendo cola detallada: ' . $e->getMessage());
    }
}

function handleGetQueueHistory($db, $input) {
    $limit = min(50, max(1, (int)($input['limit'] ?? 20)));
    
    try {
        $stmt = $db->prepare("
            SELECT 
                pq.id,
                pq.print_type,
                pq.payment_method,
                pq.payment_status,
                pq.status,
                pq.created_at,
                pq.printed_at,
                pq.attempts,
                pq.error_message,
                COALESCE(o.order_code, '') as order_code,
                COALESCE(o.customer_name, '') as customer_name
            FROM print_queue pq
            LEFT JOIN orders o ON pq.order_id = o.id
            ORDER BY pq.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        sendJsonResponse([
            'success' => true,
            'data' => $history
        ]);
        
    } catch (Exception $e) {
        throw new Exception('Error obteniendo historial: ' . $e->getMessage());
    }
}

function handleRetryJob($db, $input) {
    $jobId = (int)($input['job_id'] ?? 0);
    
    if ($jobId <= 0) {
        throw new Exception('ID de trabajo requerido');
    }
    
    try {
        $stmt = $db->prepare("
            UPDATE print_queue 
            SET status = 'pending', last_error = NULL, error_message = NULL
            WHERE id = ? AND status IN ('failed', 'cancelled')
        ");
        $stmt->execute([$jobId]);
        
        if ($stmt->rowCount() === 0) {
            throw new Exception('Trabajo no encontrado o no puede ser reintentado');
        }
        
        logError("Trabajo reintentado", ['job_id' => $jobId]);
        
        sendJsonResponse([
            'success' => true,
            'message' => 'Trabajo marcado para reintento'
        ]);
        
    } catch (Exception $e) {
        throw new Exception('Error reintentando trabajo: ' . $e->getMessage());
    }
}

function handleCancelJob($db, $input) {
    $jobId = (int)($input['job_id'] ?? 0);
    
    if ($jobId <= 0) {
        throw new Exception('ID de trabajo requerido');
    }
    
    try {
        $stmt = $db->prepare("
            UPDATE print_queue 
            SET status = 'cancelled'
            WHERE id = ? AND status IN ('pending', 'failed')
        ");
        $stmt->execute([$jobId]);
        
        if ($stmt->rowCount() === 0) {
            throw new Exception('Trabajo no encontrado o no puede ser cancelado');
        }
        
        logError("Trabajo cancelado", ['job_id' => $jobId]);
        
        sendJsonResponse([
            'success' => true,
            'message' => 'Trabajo cancelado exitosamente'
        ]);
        
    } catch (Exception $e) {
        throw new Exception('Error cancelando trabajo: ' . $e->getMessage());
    }
}

function handleRetryFailed($db, $input) {
    $queueId = (int)($input['queue_id'] ?? 0);
    
    if ($queueId <= 0) {
        throw new Exception('ID de cola requerido');
    }
    
    try {
        $stmt = $db->prepare("
            UPDATE print_queue 
            SET status = 'pending', error_message = NULL, last_error = NULL, attempts = 0
            WHERE id = ? AND status = 'failed'
        ");
        $stmt->execute([$queueId]);
        
        if ($stmt->rowCount() === 0) {
            throw new Exception('Trabajo no encontrado o no está en estado fallido');
        }
        
        sendJsonResponse([
            'success' => true,
            'message' => 'Trabajo marcado para reintento'
        ]);
        
    } catch (Exception $e) {
        throw new Exception('Error reintentando trabajo: ' . $e->getMessage());
    }
}

function handleClearCompleted($db) {
    try {
        $stmt = $db->prepare("
            DELETE FROM print_queue 
            WHERE status IN ('printed', 'failed', 'cancelled') 
            AND created_at < " . (DB_TYPE === 'mysql' ? 'DATE_SUB(NOW(), INTERVAL 7 DAY)' : 'datetime(\'now\', \'-7 days\')')
        );
        $stmt->execute();
        $deleted = $stmt->rowCount();
        
        sendJsonResponse([
            'success' => true,
            'message' => "Se eliminaron $deleted trabajos completados antiguos"
        ]);
        
    } catch (Exception $e) {
        throw new Exception('Error limpiando trabajos: ' . $e->getMessage());
    }
}
?>