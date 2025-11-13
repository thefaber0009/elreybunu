<?php
// Archivo: api/debug_ip.php
// Usar SOLO para debugging, eliminar después

require_once '../config/config.php';
require_once '../includes/db.php';
require_once '../includes/automatic_rate_limiter.php';

header('Content-Type: application/json');

// Obtener IP como lo hace el rate limiter
function getClientIPDebug() {
    $ipKeys = [
        'HTTP_CF_CONNECTING_IP',
        'HTTP_X_FORWARDED_FOR',
        'HTTP_X_FORWARDED',
        'HTTP_X_CLUSTER_CLIENT_IP',
        'HTTP_FORWARDED_FOR',
        'HTTP_FORWARDED',
        'REMOTE_ADDR'
    ];
    
    $detectedIPs = [];
    
    foreach ($ipKeys as $key) {
        if (!empty($_SERVER[$key])) {
            $ip = $_SERVER[$key];
            
            if (strpos($ip, ',') !== false) {
                $ip = trim(explode(',', $ip)[0]);
            }
            
            $detectedIPs[$key] = [
                'raw' => $_SERVER[$key],
                'parsed' => $ip,
                'is_valid' => filter_var($ip, FILTER_VALIDATE_IP) ? 'YES' : 'NO'
            ];
        }
    }
    
    return $detectedIPs;
}

// Verificar estado actual de rate limiting
$rateLimiter = new AutomaticRateLimiter();
$db = getDB();
$pdo = $db->getConnection();

$detectedIPs = getClientIPDebug();
$currentIP = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

// Obtener info de bloqueos
$stmt = $pdo->prepare("SELECT * FROM ip_blocks WHERE expires_at > NOW() ORDER BY created_at DESC LIMIT 10");
$stmt->execute();
$blocks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener pedidos recientes por IP
$stmt = $pdo->prepare("SELECT * FROM order_rate_limits ORDER BY created_at DESC LIMIT 20");
$stmt->execute();
$recentOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Verificar si la IP actual está bloqueada
$blockInfo = $rateLimiter->getBlockInfo();

echo json_encode([
    'current_ip' => $currentIP,
    'detected_ips' => $detectedIPs,
    'is_blocked' => $blockInfo['is_blocked'],
    'block_info' => $blockInfo,
    'active_blocks' => $blocks,
    'recent_order_ips' => $recentOrders,
    'server_info' => [
        'REQUEST_METHOD' => $_SERVER['REQUEST_METHOD'],
        'HTTP_X_ADMIN_REQUEST' => $_SERVER['HTTP_X_ADMIN_REQUEST'] ?? 'not set',
        'SERVER_ADDR' => $_SERVER['SERVER_ADDR'] ?? 'not set',
        'REMOTE_ADDR' => $_SERVER['REMOTE_ADDR'] ?? 'not set'
    ]
], JSON_PRETTY_PRINT);
?>