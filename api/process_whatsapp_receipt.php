<?php
// process_whatsapp_receipt.php - Procesar comprobantes enviados desde WhatsApp
require_once '../config/config.php';
require_once '../includes/db.php';
require_once 'whatsapp_notifications.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['error' => 'Datos JSON inválidos']);
    exit;
}

$requiredFields = ['phone_number', 'image_data', 'image_type'];
foreach ($requiredFields as $field) {
    if (!isset($input[$field]) || empty($input[$field])) {
        http_response_code(400);
        echo json_encode(['error' => "Campo requerido: $field"]);
        exit;
    }
}

$phoneNumber = $input['phone_number'];
$imageData = $input['image_data']; // Base64 encoded
$imageType = $input['image_type']; // mime type
$orderCode = $input['order_code'] ?? ''; // Opcional

try {
    $db = getDB();
    
    // Limpiar número de teléfono
    $cleanPhone = preg_replace('/\D/', '', $phoneNumber);
    
    // Si no se proporcionó código de pedido, buscar pedidos pendientes
    if (empty($orderCode)) {
        $stmt = $db->prepare("
            SELECT o.*, d.phone as delivery_phone
            FROM orders o 
            LEFT JOIN deliveries d ON o.id = d.order_id 
            WHERE (o.phone LIKE ? OR d.phone LIKE ?) 
            AND o.payment_status = 'pending'
            AND o.status IN ('pending', 'preparing')
            ORDER BY o.created_at DESC
            LIMIT 1
        ");
        $stmt->execute(["%{$cleanPhone}%", "%{$cleanPhone}%"]);
        $order = $stmt->fetch();
        
        if (!$order) {
            echo json_encode([
                'success' => false,
                'error' => 'No se encontraron pedidos pendientes de pago para este número'
            ]);
            exit;
        }
    } else {
        // Buscar por código específico
        $stmt = $db->prepare("
            SELECT o.*, d.phone as delivery_phone
            FROM orders o 
            LEFT JOIN deliveries d ON o.id = d.order_id 
            WHERE o.order_code = ?
        ");
        $stmt->execute([$orderCode]);
        $order = $stmt->fetch();
        
        if (!$order) {
            echo json_encode([
                'success' => false,
                'error' => 'Pedido no encontrado'
            ]);
            exit;
        }
    }
    
    // Validar tipo de imagen
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($imageType, $allowedTypes)) {
        echo json_encode([
            'success' => false,
            'error' => 'Tipo de imagen no válido'
        ]);
        exit;
    }
    
    // Decodificar imagen
    $imageContent = base64_decode($imageData);
    if (!$imageContent) {
        echo json_encode([
            'success' => false,
            'error' => 'Error decodificando la imagen'
        ]);
        exit;
    }
    
    // Verificar tamaño
    $maxSize = 10 * 1024 * 1024; // 10MB
    if (strlen($imageContent) > $maxSize) {
        echo json_encode([
            'success' => false,
            'error' => 'Imagen muy grande. Máximo 10MB'
        ]);
        exit;
    }
    
    // Crear directorio si no existe
    $uploadDir = '../uploads/receipts/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Generar nombre de archivo
    $extension = 'jpg'; // Default
    switch ($imageType) {
        case 'image/png':
            $extension = 'png';
            break;
        case 'image/gif':
            $extension = 'gif';
            break;
        case 'image/webp':
            $extension = 'webp';
            break;
    }
    
    $fileName = $order['order_code'] . '_whatsapp_' . time() . '.' . $extension;
    $filePath = $uploadDir . $fileName;
    
    // Guardar archivo
    if (!file_put_contents($filePath, $imageContent)) {
        throw new Exception('Error guardando la imagen');
    }
    
    // Actualizar base de datos
    $stmt = $db->prepare("
        UPDATE orders 
        SET receipt_path = ?, receipt_uploaded_at = NOW() 
        WHERE id = ?
    ");
    
    if (!$stmt->execute([$fileName, $order['id']])) {
        // Si falló la BD, eliminar archivo
        unlink($filePath);
        throw new Exception('Error actualizando la base de datos');
    }
    
    // Log del evento
    error_log("Comprobante WhatsApp recibido: Pedido #{$order['order_code']}, Teléfono: $cleanPhone");
    
    echo json_encode([
        'success' => true,
        'message' => 'Comprobante recibido y guardado correctamente',
        'order_code' => $order['order_code'],
        'file_name' => $fileName
    ]);
    
} catch (Exception $e) {
    error_log("Error procesando comprobante WhatsApp: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Error interno del servidor'
    ]);
}
?>