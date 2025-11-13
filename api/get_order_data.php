<?php
// api/get_order_data.php - Obtener datos completos del pedido para impresión remota
require_once '../config/config.php';
require_once '../includes/db.php';
require_once '../includes/helpers.php';

header('Content-Type: application/json');

// Función para calcular y actualizar número de turno real
function calculateAndUpdateTurnNumber($db, $orderId, $queueType, $createdAt) {
    try {
        // Obtener la conexión PDO correcta
        if (method_exists($db, 'getConnection')) {
            $pdo = $db->getConnection();
        } else {
            // Si $db ya es PDO
            $pdo = $db;
        }
        
        $orderDate = date('Y-m-d', strtotime($createdAt));
        
        // Contar pedidos del mismo tipo de cola en la misma fecha que fueron creados antes o al mismo tiempo
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM orders 
            WHERE queue_type = ? 
            AND DATE(created_at) = ? 
            AND id <= ?
            ORDER BY created_at ASC, id ASC
        ");
        $stmt->execute([$queueType, $orderDate, $orderId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $correctTurnNumber = $result['count'] ?? 1;
        
        // Actualizar el turn_number en la base de datos si está incorrecto
        $updateStmt = $pdo->prepare("UPDATE orders SET turn_number = ? WHERE id = ?");
        $updateStmt->execute([$correctTurnNumber, $orderId]);
        
        return $correctTurnNumber;
    } catch (Exception $e) {
        error_log("Error calculating turn number: " . $e->getMessage());
        return 1;
    }
}

// Verificar token de autenticación simple
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON data']);
    exit;
}

// Verificar token (mismo sistema que usa el cliente híbrido)
$providedToken = $input['token'] ?? '';
$siteName = 'EL_REY_DE_LOS_BUNUELOS';

$validTokenFound = false;
$datesToTest = [
    date('Y-m-d', strtotime('-1 day')),
    date('Y-m-d'),
    date('Y-m-d', strtotime('+1 day'))
];

foreach ($datesToTest as $testDate) {
    $expectedToken = hash('sha256', $siteName . $testDate);
    if ($providedToken === $expectedToken) {
        $validTokenFound = true;
        break;
    }
}

if (!$validTokenFound) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Invalid token']);
    exit;
}

$orderId = (int)($input['order_id'] ?? 0);

if ($orderId <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid order ID']);
    exit;
}

try {
    $db = getDB();
    
    // Obtener la conexión PDO correcta
    if (method_exists($db, 'getConnection')) {
        $pdo = $db->getConnection();
    } else {
        // Si $db ya es PDO
        $pdo = $db;
    }
    
    // Obtener datos completos del pedido con información de entrega
    $stmt = $pdo->prepare("
        SELECT o.*, 
               d.phone, 
               d.receiver_name, 
               d.receiver_phone, 
               d.address, 
               d.neighborhood, 
               d.delivery_references, 
               d.payment_method,
               d.receipt_path
        FROM orders o 
        LEFT JOIN deliveries d ON o.id = d.order_id 
        WHERE o.id = ?
    ");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Order not found']);
        exit;
    }
    
    // Si turn_number no existe o es null, calcularlo
    if (!isset($order['turn_number']) || $order['turn_number'] === null) {
        $turnNumber = calculateAndUpdateTurnNumber($db, $order['id'], $order['queue_type'], $order['created_at']);
        $order['turn_number'] = $turnNumber;
    } else {
        // Usar el turn_number existente
        $turnNumber = $order['turn_number'];
    }
    
    // Obtener items del pedido
    $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ? ORDER BY id");
    $stmt->execute([$orderId]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Preparar respuesta
    $response = [
        'success' => true,
        'data' => [
            'order' => $order,
            'items' => $items
        ]
    ];
    
    http_response_code(200);
    echo json_encode($response);
    
} catch (Exception $e) {
    error_log("Error in get_order_data.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
?>