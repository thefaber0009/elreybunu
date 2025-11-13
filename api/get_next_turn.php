<?php
require_once '../config/config.php';
require_once '../includes/db.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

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

$queueType = $input['queue_type'] ?? '';

// Validar tipo de cola - INCLUIR NUEVOS VALORES
$validQueueTypes = ['tradicionales', 'especiales', 'mixtos', 'local', 'web'];
if (!in_array($queueType, $validQueueTypes)) {
    http_response_code(400);
    echo json_encode([
        'success' => false, 
        'error' => 'Invalid queue type',
        'received' => $queueType,
        'valid_types' => $validQueueTypes
    ]);
    exit;
}

try {
    $db = getDB();
    
    if (method_exists($db, 'getConnection')) {
        $pdo = $db->getConnection();
    } else {
        $pdo = $db;
    }
    
    $today = date('Y-m-d');
    
    $stmt = $pdo->prepare("
        SELECT COALESCE(MAX(turn_number), 0) + 1 as next_turn
        FROM orders 
        WHERE queue_type = ? AND DATE(created_at) = ?
    ");
    $stmt->execute([$queueType, $today]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $nextTurnNumber = $result['next_turn'] ?? 1;
    
    echo json_encode([
        'success' => true,
        'turn_number' => $nextTurnNumber,
        'queue_type' => $queueType,
        'date' => $today
    ]);
    
} catch (Exception $e) {
    error_log("Error in get_next_turn.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false, 
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
?>