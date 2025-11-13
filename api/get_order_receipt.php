<?php
/**
 * API para obtener comprobante de pedido
 * Archivo: api/get_order_receipt.php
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
    
    if (file_exists('../includes/helpers.php')) {
        require_once '../includes/helpers.php';
    }
    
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
    
    // Get order data with delivery info and receipt path
    $orderStmt = $db->prepare("
        SELECT o.*, d.address, d.phone as delivery_phone, d.receipt_path
        FROM orders o 
        LEFT JOIN deliveries d ON o.id = d.order_id 
        WHERE o.id = ?
    ");
    $orderStmt->execute([$orderId]);
    $order = $orderStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        throw new Exception('Pedido no encontrado');
    }
    
    // Get order items - FIXED: Using correct column names from your database
    $itemsStmt = $db->prepare("SELECT name, unit_price, quantity, subtotal FROM order_items WHERE order_id = ?");
    $itemsStmt->execute([$orderId]);
    $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($items)) {
        throw new Exception('No se encontraron items para este pedido');
    }
    
    // Check if receipt image exists
    $receiptPath = $order['receipt_path'] ?? '';
    $receiptExists = false;
    $receiptUrl = '';
    
    if (!empty($receiptPath)) {
        // Check if file exists (adjust path as needed)
        $fullPath = '../uploads/receipts/' . basename($receiptPath);
        if (file_exists($fullPath)) {
            $receiptExists = true;
            $receiptUrl = '../uploads/receipts/' . basename($receiptPath);
        }
    }
    
    // Format response - FIXED: Using correct column names
    $responseOrder = [
        'id' => (int) $order['id'],
        'order_code' => $order['order_code'],
        'customer_name' => $order['customer_name'],
        'customer_phone' => $order['customer_phone'] ?? '',
        'order_type' => $order['order_type'],
        'status' => $order['status'],
        'payment_status' => $order['payment_status'] ?? 'pending',
        'queue_type' => $order['queue_type'],
        'total' => (float) $order['total'],
        'created_at' => $order['created_at'],
        'updated_at' => $order['updated_at'] ?? $order['created_at'],
        'address' => $order['address'] ?? '',
        'delivery_phone' => $order['delivery_phone'] ?? '',
        'receipt_path' => $receiptPath,
        'receipt_exists' => $receiptExists,
        'receipt_url' => $receiptUrl,
        'items' => array_map(function($item) {
            return [
                'name' => $item['name'],
                'quantity' => (int) $item['quantity'],
                'price' => (float) $item['unit_price'], // FIXED: Map unit_price to price
                'subtotal' => (float) $item['subtotal']
            ];
        }, $items)
    ];
    
    // Log the action
    error_log("Receipt viewed - Order ID: $orderId, User: " . Auth::getCurrentUser()['username']);
    
    // Send success response
    sendJsonResponse([
        'success' => true,
        'message' => 'Comprobante obtenido correctamente',
        'order' => $responseOrder
    ]);
    
} catch (Exception $e) {
    error_log("Get receipt error: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
    sendJsonResponse([
        'success' => false,
        'error' => $e->getMessage()
    ], 400);
    
} catch (PDOException $e) {
    error_log("Database error in get_order_receipt: " . $e->getMessage());
    sendJsonResponse([
        'success' => false,
        'error' => 'Error de base de datos'
    ], 500);
    
} catch (Throwable $e) {
    error_log("Unexpected error in get_order_receipt: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
    sendJsonResponse([
        'success' => false,
        'error' => 'Error interno del servidor'
    ], 500);
}