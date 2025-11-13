<?php
/**
 * api/menu_update.php
 * API para actualizar/crear/toggle items del menú - VERSIÓN CORREGIDA
 * Trabaja con la tabla PRODUCTOS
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

if (!$input || !isset($input['action'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Datos inválidos']);
    exit;
}

// Validar CSRF
if (!isset($input['csrf_token']) || !Auth::validateCSRFToken($input['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Token CSRF inválido']);
    exit;
}

$db = getDB();
$action = $input['action'];

try {
    switch ($action) {
        case 'toggle':
            // Activar/Desactivar producto
            $itemId = $input['item_id'];
            $isActive = $input['is_active'] ? 1 : 0;
            
            $stmt = $db->prepare("UPDATE productos SET activo = ? WHERE id = ?");
            $stmt->execute([$isActive, $itemId]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Estado actualizado correctamente'
            ]);
            break;
            
        case 'update':
            // Actualizar producto existente
            $oldId = $input['id']; // ID actual del producto
            $newId = $input['item_id']; // Nuevo ID (puede ser el mismo)
            $nombre = $input['nombre'];
            $descripcion = $input['descripcion'] ?? '';
            $precio = (float)$input['precio'];
            $categoria = $input['categoria'];
            
            // Si el ID cambió, verificar que el nuevo ID no exista
            if ($oldId !== $newId) {
                $checkStmt = $db->prepare("SELECT id FROM productos WHERE id = ?");
                $checkStmt->execute([$newId]);
                
                if ($checkStmt->fetch()) {
                    throw new Exception('Ya existe un producto con ese ID');
                }
            }
            
            // Actualizar producto
            $stmt = $db->prepare("
                UPDATE productos 
                SET id = ?, 
                    nombre = ?, 
                    descripcion = ?, 
                    precio = ?, 
                    categoria = ?
                WHERE id = ?
            ");
            $stmt->execute([$newId, $nombre, $descripcion, $precio, $categoria, $oldId]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Producto actualizado correctamente'
            ]);
            break;
            
        case 'create':
            // Crear nuevo producto
            $itemId = $input['item_id'];
            $nombre = $input['nombre'];
            $descripcion = $input['descripcion'] ?? '';
            $precio = (float)$input['precio'];
            $categoria = $input['categoria'];
            
            // Verificar que no exista el item_id
            $checkStmt = $db->prepare("SELECT id FROM productos WHERE id = ?");
            $checkStmt->execute([$itemId]);
            
            if ($checkStmt->fetch()) {
                throw new Exception('Ya existe un producto con ese ID');
            }
            
            // Crear producto
            $stmt = $db->prepare("
                INSERT INTO productos (id, nombre, descripcion, precio, categoria, activo)
                VALUES (?, ?, ?, ?, ?, 1)
            ");
            $stmt->execute([$itemId, $nombre, $descripcion, $precio, $categoria]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Producto creado correctamente',
                'id' => $itemId
            ]);
            break;
            
        default:
            throw new Exception('Acción no válida');
    }
    
} catch (Exception $e) {
    error_log("Error en menu_update: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>