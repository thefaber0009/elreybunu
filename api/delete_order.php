<?php
/**
 * API para eliminar pedidos
 * Archivo: api/delete_order.php
 */

// Disable error display and set error reporting
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Set JSON header first
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Function to send JSON response and exit
function sendJsonResponse($data, $httpCode = 200) {
    http_response_code($httpCode);
    echo json_encode($data);
    exit;
}

// Check request method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse(['success' => false, 'error' => 'Método no permitido'], 405);
}

try {
    // Include required files
    if (!file_exists('../config/config.php')) {
        throw new Exception('Archivo de configuración no encontrado');
    }
    require_once '../config/config.php';
    
    if (!file_exists('../includes/auth.php')) {
        throw new Exception('Archivo de autenticación no encontrado');
    }
    require_once '../includes/auth.php';
    
    if (!file_exists('../includes/db.php')) {
        throw new Exception('Archivo de base de datos no encontrado');
    }
    require_once '../includes/db.php';
    
    // Check authentication
    if (!class_exists('Auth')) {
        throw new Exception('Clase Auth no encontrada');
    }
    
    Auth::requireAdmin();
    
    // Get JSON input
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Datos JSON inválidos');
    }
    
    // Validate CSRF token
    if (!isset($input['csrf_token']) || !Auth::validateCSRFToken($input['csrf_token'])) {
        throw new Exception('Token CSRF inválido');
    }
    
    // Validate required data
    if (!isset($input['order_id'])) {
        throw new Exception('Falta el ID del pedido');
    }
    
    $orderId = (int) $input['order_id'];
    
    if ($orderId <= 0) {
        throw new Exception('ID de pedido inválido');
    }
    
    // Get database connection
    $db = getDB();
    if (!$db) {
        throw new Exception('No se pudo conectar a la base de datos');
    }
    
    // Verify that the order exists and is delivered
    $checkStmt = $db->prepare("SELECT id, order_code, status, customer_name FROM orders WHERE id = ?");
    $checkStmt->execute([$orderId]);
    $order = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        throw new Exception('Pedido no encontrado');
    }
    
    // Only allow deleting delivered orders (for safety)
    if ($order['status'] !== 'delivered') {
        throw new Exception('Solo se pueden eliminar pedidos que han sido entregados');
    }
    
    // Begin transaction for safe deletion
    $db->beginTransaction();
    
    try {
        // 1. Delete order items
        $deleteItemsStmt = $db->prepare("DELETE FROM order_items WHERE order_id = ?");
        $deleteItemsStmt->execute([$orderId]);
        
        // 2. Delete delivery information if exists
        $deleteDeliveryStmt = $db->prepare("DELETE FROM deliveries WHERE order_id = ?");
        $deleteDeliveryStmt->execute([$orderId]);
        
        // 3. Delete the main order
        $deleteOrderStmt = $db->prepare("DELETE FROM orders WHERE id = ?");
        $deleteOrderStmt->execute([$orderId]);
        
        // Verify it was deleted correctly
        if ($deleteOrderStmt->rowCount() === 0) {
            throw new Exception('No se pudo eliminar el pedido');
        }
        
        // Commit transaction
        $db->commit();
        
        // Log the action
        error_log("Order deleted - Order ID: $orderId, Code: {$order['order_code']}, Customer: {$order['customer_name']}, User: " . Auth::getCurrentUser()['username']);
        
        // Send success response
        sendJsonResponse([
            'success' => true,
            'message' => 'Pedido eliminado correctamente',
            'data' => [
                'order_id' => $orderId,
                'order_code' => $order['order_code'],
                'customer_name' => $order['customer_name'],
                'deleted_at' => date('Y-m-d H:i:s')
            ]
        ]);
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $db->rollBack();
        throw $e;
    }
    
} catch (Exception $e) {
    error_log("Delete order error: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
    sendJsonResponse([
        'success' => false,
        'error' => $e->getMessage()
    ], 400);
    
} catch (PDOException $e) {
    error_log("Database error in delete_order: " . $e->getMessage());
    
    // Rollback transaction if active
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    
    sendJsonResponse([
        'success' => false,
        'error' => 'Error de base de datos'
    ], 500);
    
} catch (Throwable $e) {
    error_log("Unexpected error in delete_order: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
    
    // Rollback transaction if active
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    
    sendJsonResponse([
        'success' => false,
        'error' => 'Error interno del servidor'
    ], 500);
}