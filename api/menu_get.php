<?php
/**
 * api/menu_get.php
 * API para obtener un producto específico del menú
 */
require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';

header('Content-Type: application/json');

Auth::requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['item_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'ID de producto no proporcionado']);
    exit;
}

// Validar CSRF
if (!isset($input['csrf_token']) || !Auth::validateCSRFToken($input['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Token CSRF inválido']);
    exit;
}

$db = getDB();

try {
    $itemId = $input['item_id'];
    
    $stmt = $db->prepare("
        SELECT id, nombre, descripcion, precio, categoria, activo
        FROM productos 
        WHERE id = ?
    ");
    $stmt->execute([$itemId]);
    
    $producto = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$producto) {
        throw new Exception('Producto no encontrado');
    }
    
    echo json_encode([
        'success' => true,
        'data' => $producto
    ]);
    
} catch (Exception $e) {
    error_log("Error en menu_get: " . $e->getMessage());
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>