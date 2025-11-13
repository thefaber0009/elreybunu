<?php
// get_orders_by_phone.php - API para obtener pedidos por número de teléfono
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

$phone = $_GET['phone'] ?? '';
$status = $_GET['status'] ?? '';
$paymentStatus = $_GET['payment_status'] ?? '';
$active = $_GET['active'] ?? '';
$limit = (int)($_GET['limit'] ?? 50);

if (empty($phone)) {
    http_response_code(400);
    echo json_encode(['error' => 'Número de teléfono requerido']);
    exit;
}

try {
    $db = getDB();
    
    // Limpiar número de teléfono
    $cleanPhone = preg_replace('/\D/', '', $phone);
    
    // Construir consulta
    $whereConditions = [];
    $params = [];
    
    // Buscar en ambos campos de teléfono
    $whereConditions[] = "(o.phone LIKE ? OR d.phone LIKE ?)";
    $params[] = "%{$cleanPhone}%";
    $params[] = "%{$cleanPhone}%";
    
    if ($status) {
        $whereConditions[] = "o.status = ?";
        $params[] = $status;
    }
    
    if ($paymentStatus) {
        $whereConditions[] = "o.payment_status = ?";
        $params[] = $paymentStatus;
    }
    
    if ($active === 'true') {
        $whereConditions[] = "o.status IN ('pending', 'preparing', 'ready')";
    }
    
    $whereClause = implode(' AND ', $whereConditions);
    
    $sql = "
        SELECT o.*, d.address, d.phone as delivery_phone
        FROM orders o 
        LEFT JOIN deliveries d ON o.id = d.order_id 
        WHERE {$whereClause}
        ORDER BY o.created_at DESC
        LIMIT ?
    ";
    
    $params[] = $limit;
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();
    
    // Agregar items y números de turno a cada pedido
    foreach ($orders as &$order) {
        // Obtener items
        $itemsStmt = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $itemsStmt->execute([$order['id']]);
        $order['items'] = $itemsStmt->fetchAll();
        
        // Calcular número de turno
        $order['turn_number'] = calculateTurnNumber($db, $order['id'], $order['queue_type'], $order['created_at']);
    }
    
    echo json_encode([
        'success' => true,
        'orders' => $orders,
        'count' => count($orders)
    ]);
    
} catch (Exception $e) {
    error_log("Error en get_orders_by_phone: " . $e->getMessage());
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