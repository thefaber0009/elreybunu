<?php
// upload_receipt.php - API para subir comprobantes de pago desde WhatsApp
require_once '../config/config.php';
require_once '../includes/db.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

$orderId = $_POST['order_id'] ?? '';

if (empty($orderId)) {
    http_response_code(400);
    echo json_encode(['error' => 'ID de pedido requerido']);
    exit;
}

if (!isset($_FILES['receipt'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Archivo de comprobante requerido']);
    exit;
}

$uploadedFile = $_FILES['receipt'];

// Validar archivo
$allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
$maxSize = 10 * 1024 * 1024; // 10MB para WhatsApp

if (!in_array($uploadedFile['type'], $allowedTypes)) {
    http_response_code(400);
    echo json_encode(['error' => 'Tipo de archivo no permitido. Use JPG, PNG, GIF o WebP']);
    exit;
}

if ($uploadedFile['size'] > $maxSize) {
    http_response_code(400);
    echo json_encode(['error' => 'Archivo muy grande. Máximo 10MB']);
    exit;
}

if ($uploadedFile['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['error' => 'Error en la subida del archivo']);
    exit;
}

try {
    $db = getDB();
    
    // Verificar que el pedido existe
    $stmt = $db->prepare("SELECT id, order_code, status FROM orders WHERE id = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
    
    if (!$order) {
        http_response_code(404);
        echo json_encode(['error' => 'Pedido no encontrado']);
        exit;
    }
    
    // Crear directorio de uploads si no existe
    $uploadDir = '../uploads/receipts/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Generar nombre único para el archivo
    $extension = strtolower(pathinfo($uploadedFile['name'], PATHINFO_EXTENSION));
    if (empty($extension)) {
        $extension = 'jpg'; // Default extension
    }
    
    $fileName = $order['order_code'] . '_' . time() . '_' . uniqid() . '.' . $extension;
    $filePath = $uploadDir . $fileName;
    
    // Mover archivo subido
    if (!move_uploaded_file($uploadedFile['tmp_name'], $filePath)) {
        throw new Exception('Error al guardar el archivo en el servidor');
    }
    
    // Verificar que el archivo se guardó correctamente
    if (!file_exists($filePath)) {
        throw new Exception('El archivo no se guardó correctamente');
    }
    
    // Actualizar base de datos
    $stmt = $db->prepare("
        UPDATE orders 
        SET receipt_path = ?, receipt_uploaded_at = NOW() 
        WHERE id = ?
    ");
    
    if (!$stmt->execute([$fileName, $orderId])) {
        // Si falló la BD, eliminar archivo
        unlink($filePath);
        throw new Exception('Error actualizando la base de datos');
    }
    
    // Log para debugging
    error_log("Comprobante subido: Pedido #{$order['order_code']}, Archivo: $fileName");
    
    echo json_encode([
        'success' => true,
        'message' => 'Comprobante subido correctamente',
        'file_name' => $fileName,
        'order_code' => $order['order_code']
    ]);
    
} catch (Exception $e) {
    error_log("Error subiendo comprobante: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Error interno del servidor: ' . $e->getMessage()]);
}
?>