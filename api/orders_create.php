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

$rateLimiter = new AutomaticRateLimiter();

$isAdminRequest = isset($_SERVER['HTTP_X_ADMIN_REQUEST']) && $_SERVER['HTTP_X_ADMIN_REQUEST'] === 'true';
$bypassRateLimit = isset($input['bypassRateLimit']) && $input['bypassRateLimit'] === true;

if (!$isAdminRequest && !$bypassRateLimit) {
    if (!$rateLimiter->canAccess()) {
        $blockInfo = $rateLimiter->getBlockInfo();
        
        http_response_code(429);
        echo json_encode([
            'success' => false,
            'error' => 'RATE_LIMIT_EXCEEDED',
            'message' => 'Has alcanzado el límite de 3 pedidos por hora',
            'blocked' => true,
            'expires_at' => $blockInfo['expires_at'] ?? null,
            'remaining_minutes' => $blockInfo['remaining_minutes'] ?? 10
        ]);
        exit;
    }
}

$customerName = trim($input['customerName'] ?? '');
$orderType = $input['orderType'] ?? '';
$items = $input['items'] ?? [];
$paymentMethod = $input['paymentMethod'] ?? 'cash';
$paymentStatus = $input['paymentStatus'] ?? 'pending';

if (empty($customerName) || empty($orderType) || empty($items)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing required fields']);
    exit;
}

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
    error_log("generateTurnDisplay called - queueType: '" . $queueType . "', turnNumber: " . $turnNumber);
    
    $prefixes = [
        'local' => 'L',
        'web' => 'W'
    ];
    
    if (!isset($prefixes[$queueType])) {
        error_log("WARNING: Unknown queueType '" . $queueType . "' - using 'X' as fallback");
        $prefix = 'X';
    } else {
        $prefix = $prefixes[$queueType];
    }
    
    $result = $prefix . '/' . $turnNumber;
    error_log("Final turn_display: " . $result);
    
    return $result;
}

try {
    $db = getDB();
    
    if (method_exists($db, 'getConnection')) {
        $pdo = $db->getConnection();
    } else {
        $pdo = $db;
    }
    
    $pdo->beginTransaction();
    
    // ✅ CARGAR PRODUCTOS DESDE LA BASE DE DATOS (en lugar de hardcoded)
    error_log("Loading products from database...");
    
    $menuStmt = $pdo->prepare("
        SELECT id, nombre, precio, categoria 
        FROM productos 
        WHERE activo = 1
    ");
    $menuStmt->execute();
    $productosDB = $menuStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Crear array asociativo para búsqueda rápida
    $menuItems = [];
    foreach ($productosDB as $producto) {
        $menuItems[$producto['id']] = [
            'name' => $producto['nombre'],
            'price' => (float)$producto['precio'],
            'category' => $producto['categoria']
        ];
    }
    
    error_log("Loaded " . count($menuItems) . " active products from database");
    error_log("Available product IDs: " . implode(', ', array_keys($menuItems)));
    
    $total = 0;
    $validatedItems = [];
    
    foreach ($items as $item) {
        $itemId = $item['id'] ?? '';
        $quantity = (int)($item['quantity'] ?? 0);
        
        error_log("Validating item: $itemId (quantity: $quantity)");
        
        if (!isset($menuItems[$itemId])) {
            error_log("ERROR: Item '$itemId' not found in database products");
            error_log("Available IDs: " . implode(', ', array_keys($menuItems)));
            throw new Exception("Producto no disponible: $itemId");
        }
        
        if ($quantity <= 0) {
            throw new Exception("Cantidad inválida para producto: $itemId");
        }
        
        $menuItem = $menuItems[$itemId];
        $subtotal = $menuItem['price'] * $quantity;
        $total += $subtotal;
        
        $validatedItems[] = [
            'name' => $menuItem['name'],
            'unit_price' => $menuItem['price'],
            'quantity' => $quantity,
            'subtotal' => $subtotal
        ];
        
        error_log("Item validated: {$menuItem['name']} x $quantity = $subtotal");
    }
    
    error_log("Total calculated: $total");
    
    // DETERMINAR TIPO DE COLA
    error_log("=== QUEUE ASSIGNMENT START ===");
    error_log("orderType received: " . var_export($orderType, true));
    
    if ($orderType === 'physical') {
        $queueType = 'local';
    } elseif ($orderType === 'delivery') {
        $queueType = 'web';
    } else {
        $queueType = 'web';
        error_log("WARNING: Unexpected orderType '" . $orderType . "', defaulting to web");
    }
    
    error_log("queueType assigned: " . $queueType);
    
    // VERIFICACIÓN CRÍTICA
    if (empty($queueType) || !in_array($queueType, ['local', 'web'])) {
        error_log("CRITICAL: Invalid queueType detected: " . var_export($queueType, true));
        $queueType = 'web';
    }
    
    error_log("Final queueType before turn generation: " . $queueType);
    error_log("=== QUEUE ASSIGNMENT END ===");

    $turnNumber = getNextTurnNumber($pdo, $queueType);
    $turnDisplay = generateTurnDisplay($queueType, $turnNumber);
    
    error_log("Generated turn - Number: " . $turnNumber . ", Display: " . $turnDisplay);
    
    do {
        $orderCode = 'PED' . date('His') . rand(10, 99);
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE order_code = ?");
        $stmt->execute([$orderCode]);
    } while ($stmt->fetchColumn() > 0);
    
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
    
    error_log("=== INSERTING ORDER ===");
    error_log("Values: orderCode=" . $orderCode . ", queueType=" . $queueType . ", turnNumber=" . $turnNumber . ", turnDisplay=" . $turnDisplay);
    
    $stmt = $pdo->prepare("
        INSERT INTO orders (
            order_code, 
            customer_name, 
            order_type, 
            queue_type, 
            turn_number,
            turn_display,
            total, 
            status, 
            payment_method,
            payment_status,
            created_at
        ) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?, NOW())
    ");

    $stmt->execute([
        $orderCode,
        $customerName,
        $orderType,
        $queueType,
        $turnNumber,
        $turnDisplay,
        $total,
        $paymentMethod,
        $paymentStatus
    ]);
    
    $orderId = $pdo->lastInsertId();
    error_log("Order inserted with ID: " . $orderId);
    
    $stmt = $pdo->prepare("INSERT INTO order_items (order_id, name, unit_price, quantity, subtotal) VALUES (?, ?, ?, ?, ?)");
    foreach ($validatedItems as $item) {
        $stmt->execute([$orderId, $item['name'], $item['unit_price'], $item['quantity'], $item['subtotal']]);
    }
    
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
            $delivery['paymentMethod'] ?? 'cash',
            $receiptPath
        ]);
    }
    
    $pdo->commit();

    // ========================================
    // SECCIÓN DE IMPRESIÓN CON LÓGICA DE COPIAS
    // ========================================
    try {
        $dateFunction = (DB_TYPE === 'mysql') ? 'NOW()' : "datetime('now')";
        
        // Determinar cuántas copias imprimir
        $copiasImprimir = 1; // Por defecto 1 copia
        
        // Si es pedido WEB A DOMICILIO, imprimir 2 copias
        if ($queueType === 'web' && $orderType === 'delivery') {
            $copiasImprimir = 2;
            error_log("Pedido WEB A DOMICILIO detectado - Se imprimirán 2 copias del ticket");
        }
        
        // Agregar trabajos de impresión según el número de copias
        for ($i = 0; $i < $copiasImprimir; $i++) {
            $printStmt = $pdo->prepare("
                INSERT INTO print_queue (order_id, print_type, payment_method, payment_status, status, created_at) 
                VALUES (?, 'order_ticket', ?, ?, 'pending', $dateFunction)
            ");
            
            $printStmt->execute([
                $orderId,
                $paymentMethod,
                $paymentStatus
            ]);
            
            error_log("Copia " . ($i + 1) . " de pedido #$orderCode agregada a cola de impresión");
        }
        
        error_log("Total de copias agregadas para pedido #$orderCode: $copiasImprimir (Tipo: $orderType, Cola: $queueType)");
        
    } catch (Exception $e) {
        error_log("Error agregando pedido #$orderCode a cola de impresión: " . $e->getMessage());
    }

    if (!$isAdminRequest && !$bypassRateLimit) {
        $rateLimiter->recordOrder($orderId);
    }
    
    echo json_encode([
        'success' => true,
        'data' => [
            'order_id' => $orderId,
            'order_code' => $orderCode,
            'total' => $total,
            'queue_type' => $queueType,
            'turn_number' => $turnNumber,
            'turn_display' => $turnDisplay,
            'payment_method' => $paymentMethod,
            'payment_status' => $paymentStatus,
            'receipt_file_path' => $receiptPath,
            'queue_info' => [
                'type' => $queueType,
                'number' => $turnNumber,
                'display' => $turnDisplay
            ],
            'rate_limit_info' => [
                'automatic_system' => true,
                'bypassed' => $isAdminRequest || $bypassRateLimit,
                'message' => ($isAdminRequest || $bypassRateLimit) ? 'Pedido de admin sin limites' : 'Pedido registrado en sistema automatico de control'
            ]
        ]
    ]);
    
} catch (Exception $e) {
    if (isset($pdo)) {
        $pdo->rollback();
    }
    
    error_log("Error creating order: " . $e->getMessage());
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'error' => $e->getMessage(),
        'debug_info' => [
            'customer_name' => $customerName ?? 'not set',
            'order_type' => $orderType ?? 'not set',
            'items_count' => count($items ?? [])
        ]
    ]);
}
?>