<?php
// webhook.php - Endpoint para enviar notificaciones al bot de WhatsApp
require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';

header('Content-Type: application/json');

// Verificar método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

// Obtener datos JSON
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['error' => 'Datos JSON inválidos']);
    exit;
}

// Validar campos requeridos
$requiredFields = ['action', 'order_id'];
foreach ($requiredFields as $field) {
    if (!isset($input[$field])) {
        http_response_code(400);
        echo json_encode(['error' => "Campo requerido: $field"]);
        exit;
    }
}

try {
    $db = getDB();
    
    // Obtener datos del pedido
    $stmt = $db->prepare("
        SELECT o.*, d.address, d.phone as delivery_phone 
        FROM orders o 
        LEFT JOIN deliveries d ON o.id = d.order_id 
        WHERE o.id = ?
    ");
    $stmt->execute([$input['order_id']]);
    $order = $stmt->fetch();
    
    if (!$order) {
        http_response_code(404);
        echo json_encode(['error' => 'Pedido no encontrado']);
        exit;
    }
    
    // Preparar datos para el bot
    $webhookData = [
        'action' => $input['action'],
        'order' => [
            'id' => $order['id'],
            'order_code' => $order['order_code'],
            'customer_name' => $order['customer_name'],
            'phone' => $order['delivery_phone'] ?? $order['phone'] ?? '',
            'total' => $order['total'],
            'status' => $order['status'],
            'payment_status' => $order['payment_status'],
            'payment_method' => $order['payment_method'],
            'order_type' => $order['order_type'],
            'queue_type' => $order['queue_type'],
            'address' => $order['address'],
            'created_at' => $order['created_at'],
            'turn_number' => calculateTurnNumber($db, $order['id'], $order['queue_type'], $order['created_at'])
        ]
    ];
    
    // Enviar notificación al bot
    $result = sendNotificationToBot($webhookData);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Notificación enviada al bot']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error enviando notificación al bot']);
    }
    
} catch (Exception $e) {
    error_log("Error en webhook WhatsApp: " . $e->getMessage());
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

function sendNotificationToBot($data) {
    try {
        // URL del bot (puedes configurar esto en config.php)
        $botWebhookUrl = 'http://localhost:3000/webhook';
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $botWebhookUrl);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'User-Agent: Bunuelos-System/1.0'
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        return $httpCode >= 200 && $httpCode < 300;
        
    } catch (Exception $e) {
        error_log("Error enviando notificación al bot: " . $e->getMessage());
        return false;
    }
}
?>