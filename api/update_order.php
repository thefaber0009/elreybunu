<?php
require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit;
}

try {
    Auth::requireAdmin();
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Datos JSON inválidos');
    }
    
    if (!isset($input['csrf_token']) || !Auth::validateCSRFToken($input['csrf_token'])) {
        throw new Exception('Token CSRF inválido');
    }
    
    $orderId = (int)($input['order_id'] ?? 0);
    $customerName = trim($input['customer_name'] ?? '');
    $paymentMethod = trim($input['payment_method'] ?? 'cash');
    $paymentStatus = trim($input['payment_status'] ?? 'pending');
    $items = $input['items'] ?? [];
    $deliveryData = $input['delivery_data'] ?? null;
    
    if ($orderId <= 0) {
        throw new Exception('ID de pedido inválido');
    }
    
    if (empty($customerName)) {
        throw new Exception('Nombre del cliente requerido');
    }
    
    if (empty($items)) {
        throw new Exception('Debe haber al menos un producto');
    }
    
    // Validar método de pago
    $validPaymentMethods = ['cash', 'transfer', 'card', 'whatsapp'];
    if (!in_array($paymentMethod, $validPaymentMethods)) {
        throw new Exception('Método de pago inválido');
    }
    
    // Validar estado de pago
    $validPaymentStatuses = ['pending', 'paid', 'failed'];
    if (!in_array($paymentStatus, $validPaymentStatuses)) {
        throw new Exception('Estado de pago inválido');
    }
    
    $db = getDB();
    
    if (method_exists($db, 'getConnection')) {
        $pdo = $db->getConnection();
    } else {
        $pdo = $db;
    }
    
    // Verificar que el pedido existe
    $checkStmt = $pdo->prepare("SELECT id, order_type, order_code FROM orders WHERE id = ?");
    $checkStmt->execute([$orderId]);
    $order = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        throw new Exception('Pedido no encontrado');
    }
    
    $pdo->beginTransaction();
    
    // Calcular nuevo total
    $newTotal = 0;
    foreach ($items as $item) {
        $newTotal += (float)$item['subtotal'];
    }
    
    // Actualizar pedido con campos de pago
    $updateOrderStmt = $pdo->prepare("
        UPDATE orders 
        SET customer_name = ?, 
            total = ?, 
            payment_method = ?,
            payment_status = ?,
            updated_at = " . (DB_TYPE === 'mysql' ? 'NOW()' : "datetime('now')") . "
        WHERE id = ?
    ");
    $updateOrderStmt->execute([
        $customerName, 
        $newTotal, 
        $paymentMethod,
        $paymentStatus,
        $orderId
    ]);
    
    // Eliminar items anteriores
    $deleteItemsStmt = $pdo->prepare("DELETE FROM order_items WHERE order_id = ?");
    $deleteItemsStmt->execute([$orderId]);
    
    // Insertar nuevos items
    $insertItemStmt = $pdo->prepare("
        INSERT INTO order_items (order_id, name, unit_price, quantity, subtotal) 
        VALUES (?, ?, ?, ?, ?)
    ");
    
    foreach ($items as $item) {
        $insertItemStmt->execute([
            $orderId,
            $item['name'],
            (float)$item['unit_price'],
            (int)$item['quantity'],
            (float)$item['subtotal']
        ]);
    }
    
    // Si es domicilio, actualizar datos de entrega
    if ($order['order_type'] === 'delivery' && $deliveryData) {
        // Verificar si existe registro de delivery
        $checkDeliveryStmt = $pdo->prepare("SELECT id FROM deliveries WHERE order_id = ?");
        $checkDeliveryStmt->execute([$orderId]);
        $deliveryExists = $checkDeliveryStmt->fetch();
        
        if ($deliveryExists) {
            // Actualizar delivery existente
            $updateDeliveryStmt = $pdo->prepare("
                UPDATE deliveries 
                SET address = ?, 
                    neighborhood = ?, 
                    phone = ?,
                    receiver_name = ?,
                    delivery_references = ?
                WHERE order_id = ?
            ");
            
            $updateDeliveryStmt->execute([
                $deliveryData['address'] ?? '',
                $deliveryData['neighborhood'] ?? '',
                $deliveryData['phone'] ?? '',
                $deliveryData['receiver_name'] ?? $customerName,
                $deliveryData['references'] ?? null,
                $orderId
            ]);
        } else {
            // Crear nuevo registro de delivery si no existe
            $insertDeliveryStmt = $pdo->prepare("
                INSERT INTO deliveries (order_id, address, neighborhood, phone, receiver_name, delivery_references)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            $insertDeliveryStmt->execute([
                $orderId,
                $deliveryData['address'] ?? '',
                $deliveryData['neighborhood'] ?? '',
                $deliveryData['phone'] ?? '',
                $deliveryData['receiver_name'] ?? $customerName,
                $deliveryData['references'] ?? null
            ]);
        }
    }
    
    $pdo->commit();
    
    error_log("Pedido #{$order['order_code']} (ID: $orderId) editado por " . Auth::getCurrentUser()['username'] . " - Total: $newTotal, Pago: $paymentMethod ($paymentStatus)");
    
    echo json_encode([
        'success' => true,
        'message' => 'Pedido actualizado correctamente',
        'data' => [
            'order_id' => $orderId,
            'order_code' => $order['order_code'],
            'total' => $newTotal,
            'payment_method' => $paymentMethod,
            'payment_status' => $paymentStatus
        ]
    ]);
    
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    error_log("Error actualizando pedido: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
    
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    error_log("Error de base de datos en update_order: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Error de base de datos'
    ]);
}
?>