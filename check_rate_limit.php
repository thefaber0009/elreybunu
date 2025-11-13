<?php
/**
 * Archivo: check_rate_limit.php
 * Verificación automática de rate limiting para index.html
 */

require_once 'config/config.php';
require_once 'includes/db.php';
require_once 'includes/automatic_rate_limiter.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

if ($action !== 'check_access') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid action']);
    exit;
}

try {
    $rateLimiter = new AutomaticRateLimiter();
    
    // Verificar si puede acceder
    $canAccess = $rateLimiter->canAccess();
    
    if ($canAccess) {
        // Permitir acceso
        echo json_encode([
            'success' => true,
            'allowed' => true,
            'message' => 'Access granted'
        ]);
    } else {
        // Acceso denegado - obtener información del bloqueo
        $blockInfo = $rateLimiter->getBlockInfo();
        
        echo json_encode([
            'success' => true,
            'allowed' => false,
            'message' => 'Access denied - rate limit exceeded',
            'expires_at' => $blockInfo['expires_at'] ?? null,
            'remaining_minutes' => $blockInfo['remaining_minutes'] ?? 60,
            'reason' => $blockInfo['reason'] ?? 'RATE_LIMIT_EXCEEDED'
        ]);
    }
    
} catch (Exception $e) {
    error_log("Rate limit check error: " . $e->getMessage());
    
    // En caso de error, permitir acceso para no bloquear el servicio
    echo json_encode([
        'success' => true,
        'allowed' => true,
        'message' => 'Rate limiter temporarily unavailable',
        'error' => 'System error'
    ]);
}
?>