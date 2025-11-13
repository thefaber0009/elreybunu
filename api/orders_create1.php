<?php
require_once '../config/config.php';
require_once '../includes/db.php';
require_once '../includes/automatic_rate_limiter.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Admin-Request');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid JSON']);
    exit;
}

// ==========================================
// RATE LIMITING CON BYPASS PARA ADMINS
// ==========================================
$rateLimiter = new AutomaticRateLimiter();

// Detectar si es una solicitud administrativa
$isAdminRequest = isset($_SERVER['HTTP_X_ADMIN_REQUEST']) && $_SERVER['HTTP_X_ADMIN_REQUEST'] === 'true';
$bypassRateLimit = isset($input['bypassRateLimit']) && $input['bypassRateLimit'] === true;
$isAdminOrder = isset($input['adminOrder']) && $input['adminOrder'] === true;

// Si viene del dashboard de admin, hacer bypass automático
if ($isAdminRequest || $isAdminOrder) {
    $bypassRateLimit = true;
    error_log("Admin order detected - bypassing rate limit");
}

// Solo aplicar rate limiting si NO es admin
if (!$bypassRateLimit) {
    if (!$rateLimiter->canAccess(null, false)) {
        $blockInfo = $rateLimiter->getBlockInfo();
        
        http_response_code(429);
        echo json_encode([
            'success' => false,
            'error' => 'RATE_LIMIT_EXCEEDED',
            'message' => 'Has alcanzado el límite de 3 pedidos por hora',
            'blocked' => true,
            'expires_at' => $blockInfo['expires_at'] ?? null,
            'remaining_minutes' => $blockInfo['remaining_minutes'] ?? 60
        ]);
        exit;
    }
} else {
    error_log("Rate limit bypassed for this order");
}

// ==========================================
// VALIDACIÓN DE DATOS
// ==========================================
$customerName = trim($input['customerName'] ?? '');
$orderType = $input['orderType'] ?? '';
$items = $input['items'] ?? [];
$paymentStatus = $input['paymentStatus'] ?? 'pending';
$paymentMethod = $input['paymentMethod'] ?? 'cash';

if (empty($customerName) || empty($orderType) || empty($items)) {
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'error' => 'Missing required fields',
        'debug' => [
            'customerName' => !empty($customerName),
            'orderType' => !empty($orderType),
            'items' => count($items)
        ]
    ]);
    exit;
}

// ==========================================
// FUNCIONES AUXILIARES
// ==========================================
function getNextTurnNumber($pdo, $queueType) {
    try {
        $today = date('Y-m-d');
        
        $stmt = $pdo->prepare("
            SELECT COALESCE(MAX(turn_number), 0) + 1 as next_turn
            FROM orders 
            WHERE queue_type = ? AND DATE(created_at) = ?
        ");
        $stmt->execute([$queueType, $today]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result['next_turn'] ?? 1;
    } catch (Exception $e) {
        error_log("Error calculating next turn number: " . $e->getMessage());
        return 1;
    }
}

function generateTurnDisplay($queueType, $turnNumber) {
    $prefixes = [
        'tradicionales' => 'T',
        'especiales' => 'E', 
        'mixtos' => 'M'
    ];
    
    $prefix = $prefixes[$queueType] ?? 'T';
    return $prefix . '/' . $turnNumber;
}

// ==========================================
// PROCESAMIENTO DEL PEDIDO
// ==========================================
try {
    $db = getDB();
    
    if (method_exists($db, 'getConnection')) {
        $pdo = $db->getConnection();
    } else {
        $pdo = $db;
    }
    
    $pdo->beginTransaction();
    
    // Menú completo con todas las bebidas
    $menuItems = [
        'bunuelo-clasico' => ['name' => 'Buñuelo Clásico', 'price' => 1500, 'category' => 'tradicional'], 
        'bunuelo-queso' => ['name' => 'Buñuelo de Queso Mozzarella', 'price' => 2500, 'category' => 'tradicional'],
        'bunuelo-mermelada' => ['name' => 'Buñuelo de Mermelada', 'price' => 2000, 'category' => 'especial'],
        'bunuelo-bocadillo' => ['name' => 'Buñuelo de Bocadillo', 'price' => 2000, 'category' => 'especial'],
        'bunuelo-arequipe' => ['name' => 'Buñuelo de Arequipe', 'price' => 2000, 'category' => 'especial'],
        'bunuelo-hawaiano' => ['name' => 'Buñuelo Hawaiano', 'price' => 3000, 'category' => 'especial'],
        'bunuelo-ranchero' => ['name' => 'Buñuelo Ranchero', 'price' => 3000, 'category' => 'especial'],
        'malta-1500ml' => ['name' => 'Malta Litro y Medio', 'price' => 6000, 'category' => 'bebida'],
        'malta-1000ml' => ['name' => 'Malta Litro', 'price' => 4000, 'category' => 'bebida'],
        'malta-personal' => ['name' => 'Malta Personal', 'price' => 3000, 'category' => 'bebida'],
        'malta-lata' => ['name' => 'Malta Lata', 'price' => 3000, 'category' => 'bebida'],
        'malta-mini' => ['name' => 'Malta Mini', 'price' => 1500, 'category' => 'bebida'],
        'valle-1500ml' => ['name' => 'Valle 1.5 Litros', 'price' => 4000, 'category' => 'bebida'],
        'valle-personal' => ['name' => 'Valle Personal', 'price' => 2000, 'category' => 'bebida'],
        'coca-cola-1500ml' => ['name' => 'Coca Cola 1.5 Litros', 'price' => 6500, 'category' => 'bebida'],
        'coca-cola-1000ml' => ['name' => 'Coca Cola Litro', 'price' => 4500, 'category' => 'bebida'],
        'coca-cola-personal' => ['name' => 'Coca Cola Personal', 'price' => 3000, 'category' => 'bebida'],
        'coca-cola-mega' => ['name' => 'Coca Cola Mega', 'price' => 11000, 'category' => 'bebida'],
        'cuatro-1500ml' => ['name' => 'Cuatro 1.5 Litros', 'price' => 5000, 'category' => 'bebida'],
        'cuatro-personal' => ['name' => 'Cuatro Personal', 'price' => 2500, 'category' => 'bebida'],
        'kola-roman-1500ml' => ['name' => 'Kola Román 1.5 Litros', 'price' => 4500, 'category' => 'bebida'],
        'kola-roman-personal' => ['name' => 'Kola Román Personal', 'price' => 2500, 'category' => 'bebida'],
        'jugo-hit-1500ml' => ['name' => 'Jugo Hit 1.5 Litros', 'price' => 5000, 'category' => 'bebida'],
        'jugo-hit-personal' => ['name' => 'Jugo Hit Personal', 'price' => 3000, 'category' => 'bebida'],
        'jugo-pul-1500ml' => ['name' => 'Jugo Pul 1.5 Litros', 'price' => 6500, 'category' => 'bebida'],
        'jugo-pul-1000ml' => ['name' => 'Jugo Pul Litro', 'price' => 5500, 'category' => 'bebida'],
        'jugo-pul-personal' => ['name' => 'Jugo Pul Personal', 'price' => 3000, 'category' => 'bebida'],
        'avenas-bolsa' => ['name' => 'Avenas Bolsa', 'price' => 2000, 'category' => 'bebida']
    ];
    
    // Validar y calcular total
    $total = 0;
    $validatedItems = [];
    $hasTradicionales = false;
    $hasEspeciales = false;
    
    foreach ($items as $item) {
        $itemId = $item['id'] ?? '';
        $quantity = (int)($item['quantity'] ?? 0);
        
        if (!isset($menuItems[$itemId]) || $quantity <= 0) {
            throw new Exception("Invalid item: $itemId");
        }
        
        $menuItem = $menuItems[$itemId];
        $subtotal = $menuItem['price'] * $quantity;
        $total += $subtotal;
        
        if ($menuItem['category'] === 'tradicional') {
            $hasTradicionales = true;
        } elseif ($menuItem['category'] === 'especial') {
            $hasEspeciales = true;
        }
        
        $validatedItems[] = [
            'name' => $menuItem['name'],
            'unit_price' => $menuItem['price'],
            'quantity' => $quantity,
            'subtotal' => $subtotal
        ];
    }
    
    // Determinar tipo de cola
    if ($hasTradicionales && $hasEspeciales) {
        $queueType = 'mixtos';
    } elseif ($hasEspeciales) {
        $queueType = 'especiales';
    } else {
        $queueType = 'tradicionales';
    }
    
    // Obtener número de turno
    $turnNumber = getNextTurnNumber($pdo, $queueType);
    $turnDisplay = generateTurnDisplay($queueType, $turnNumber);
    
    // Generar código único de pedido
    do {
        $orderCode = 'PED' . date('His') . rand(10, 99);
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE order_code = ?");
        $stmt->execute([$orderCode]);
    } while ($stmt->fetchColumn() > 0);
    
    // Procesar comprobante de transferencia (si existe)
    $receiptPath = null;
    if ($orderType === 'delivery' && isset($input['deliveryData']['receiptFile']['data'])) {
        $uploadDir = '../uploads/receipts/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $fileData = $input['deliveryData']['receiptFile'];
        $extension = $fileData['type'] === 'application/pdf' ? 'pdf' : 'jpg';
        $filename = 'receipt_' . $orderCode . '_' . time() . '.' . $extension;
        
        $decodedData = base64_decode($fileData['data']);
        if (file_put_contents($uploadDir . $filename, $decodedData)) {
            $receiptPath = 'uploads/receipts/' . $filename;
        }
    }
    
    // Insertar pedido
    $stmt = $pdo->prepare("
        INSERT INTO orders (
            order_code, 
            customer_name, 
            order_type, 
            queue_type, 
            turn_number,
            total, 
            status, 
            payment_status,
            created_at
        ) VALUES (?, ?, ?, ?, ?, ?, 'pending', ?, NOW())
    ");
    
    $stmt->execute([
        $orderCode,
        $customerName,
        $orderType,
        $queueType,
        $turnNumber,
        $total,
        $paymentStatus
    ]);
    
    $orderId = $pdo->lastInsertId();
    
    // Insertar items del pedido
    $stmt = $pdo->prepare("
        INSERT INTO order_items (order_id, name, unit_price, quantity, subtotal) 
        VALUES (?, ?, ?, ?, ?)
    ");
    
    foreach ($validatedItems as $item) {
        $stmt->execute([
            $orderId, 
            $item['name'], 
            $item['unit_price'], 
            $item['quantity'], 
            $item['subtotal']
        ]);
    }
    
    // Insertar información de entrega (si aplica)
    if ($orderType === 'delivery' && !empty($input['deliveryData'])) {
        $delivery = $input['deliveryData'];
        $stmt = $pdo->prepare("
            INSERT INTO deliveries (
                order_id, 
                phone, 
                receiver_name, 
                address, 
                neighborhood, 
                delivery_references, 
                payment_method, 
                receipt_path
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $orderId,
            $delivery['phone'] ?? '',
            $delivery['fullName'] ?? $customerName,
            $delivery['address'] ?? '',
            $delivery['neighborhood'] ?? '',
            $delivery['references'] ?? null,
            $paymentMethod,
            $receiptPath
        ]);
    }
    
    $pdo->commit();
    
    // ==========================================
    // REGISTRAR EN RATE LIMITER (solo si no es admin)
    // ==========================================
    if (!$bypassRateLimit) {
        $rateLimiter->recordOrder($orderId, null, false);
        error_log("Order #$orderId recorded in rate limiter");
    } else {
        error_log("Order #$orderId NOT recorded in rate limiter (admin bypass)");
    }
    
    // ==========================================
    // RESPUESTA EXITOSA
    // ==========================================
    echo json_encode([
        'success' => true,
        'data' => [
            'order_id' => $orderId,
            'order_code' => $orderCode,
            'total' => $total,
            'queue_type' => $queueType,
            'turn_number' => $turnNumber,
            'turn_display' => $turnDisplay,
            'payment_status' => $paymentStatus,
            'payment_method' => $paymentMethod,
            'receipt_file_path' => $receiptPath,
            'queue_info' => [
                'type' => $queueType,
                'number' => $turnNumber,
                'display' => $turnDisplay
            ],
            'rate_limit_info' => [
                'automatic_system' => true,
                'bypassed' => $bypassRateLimit,
                'is_admin_order' => $isAdminRequest || $isAdminOrder,
                'message' => $bypassRateLimit 
                    ? 'Pedido de admin sin límites' 
                    : 'Pedido registrado en sistema automático de control'
            ]
        ]
    ]);
    
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollback();
    }
    
    error_log("Error creating order: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'error' => $e->getMessage(),
        'debug_info' => [
            'customer_name' => $customerName ?? 'not set',
            'order_type' => $orderType ?? 'not set',
            'items_count' => count($items ?? []),
            'bypass_rate_limit' => $bypassRateLimit ?? false,
            'is_admin' => $isAdminRequest ?? false
        ]
    ]);
}
?>