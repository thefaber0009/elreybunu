<?php
// get_order.php - API para obtener un pedido por código
require_once '../config/config.php';
require_once '../includes/db.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

$orderCode = $_GET['code'] ?? '';

if (empty($orderCode)) {
    http_response_code(400);
    echo json_encode(['error' => 'Código de pedido requerido']);
    exit;
}

try {
    $db = getDB();
    
    // Obtener pedido por código
    $stmt = $db->prepare("
        SELECT o.*, d.address, d.phone as delivery_phone
        FROM orders o 
        LEFT JOIN deliveries d ON o.id = d.order_id 
        WHERE o.order_code = ?
    ");
    $stmt->execute([$orderCode]);
    $order = $stmt->fetch();
    
    if (!$order) {
        http_response_code(404);
        echo json_encode(['error' => 'Pedido no encontrado']);
        exit;
    }
    
    // Obtener items del pedido
    $itemsStmt = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $itemsStmt->execute([$order['id']]);
    $order['items'] = $itemsStmt->fetchAll();
    
    // Calcular número de turno
    $order['turn_number'] = calculateTurnNumber($db, $order['id'], $order['queue_type'], $order['created_at']);
    
    // Verificar si existe comprobante
    if (!empty($order['receipt_path'])) {
        $order['receipt_exists'] = true;
        $order['receipt_url'] = '/bunuelos/uploads/receipts/' . $order['receipt_path'];
    } else {
        $order['receipt_exists'] = false;
        $order['receipt_url'] = null;
    }
    
    echo json_encode([
        'success' => true,
        'order' => $order
    ]);
    
} catch (Exception $e) {
    error_log("Error en get_order: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Error interno del servidor']);
}

function calculateTurnNumber($db, $orderId, $queueType, $createdAt) {
    try {
        $orderDate = date('Y-m-d', strtotime($createdAt));
        
        $stmt = $db->prepare("
            SELECT COUNT(*) as count 
            FROM orders 
            WHERE queue_type = ? 
            AND DATE(created_at) = ? 
            AND id <= ?
            ORDER BY created_at ASC, id ASC
        ");
        $stmt->execute([$queueType, $orderDate, $orderId]);
        $result = $stmt->fetch();
        
        return $result['count'] ?? 1;
    } catch (Exception $e) {
        error_log("Error calculating turn number: " . $e->getMessage());
        return 1;
    }
}
?>