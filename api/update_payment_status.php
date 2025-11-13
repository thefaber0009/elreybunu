<?php
require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

try {
    Auth::requireAdmin();
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Invalid JSON data');
    }
    
    // Validate CSRF token
    if (!isset($input['csrf_token']) || !Auth::validateCSRFToken($input['csrf_token'])) {
        throw new Exception('Invalid CSRF token');
    }
    
    $orderId = (int) ($input['order_id'] ?? 0);
    $paymentStatus = trim($input['payment_status'] ?? '');
    
    if ($orderId <= 0) {
        throw new Exception('Invalid order ID');
    }
    
    $allowedStatuses = ['pending', 'paid', 'failed'];
    if (!in_array($paymentStatus, $allowedStatuses)) {
        throw new Exception('Invalid payment status');
    }
    
    $db = getDB();
    
    // Verify order exists
    $checkStmt = $db->prepare("SELECT id, order_code FROM orders WHERE id = ?");
    $checkStmt->execute([$orderId]);
    $order = $checkStmt->fetch();
    
    if (!$order) {
        throw new Exception('Order not found');
    }
    
    // Update payment status
    $updateStmt = $db->prepare("
        UPDATE orders 
        SET payment_status = ?, updated_at = CURRENT_TIMESTAMP 
        WHERE id = ?
    ");
    
    $result = $updateStmt->execute([$paymentStatus, $orderId]);
    
    if (!$result || $updateStmt->rowCount() === 0) {
        throw new Exception('Failed to update payment status');
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Payment status updated successfully',
        'data' => [
            'order_id' => $orderId,
            'order_code' => $order['order_code'],
            'payment_status' => $paymentStatus
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>