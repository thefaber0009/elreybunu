<?php
/**
 * Sistema automático de limitación de pedidos - VERSIÓN CORREGIDA
 * Archivo: includes/automatic_rate_limiter.php
 */

class AutomaticRateLimiter {
    private $db;
    private $maxOrdersPerHour = 3;
    private $blockDurationHours = 1;
    
    public function __construct() {
        $this->db = getDB();
        $this->ensureRateLimitTable();
    }
    
    /**
     * Verificar automáticamente si una IP puede acceder
     * CORREGIDO: Ahora soporta bypass para administradores
     */
    public function canAccess($ip = null, $bypassRateLimit = false) {
        // Si es una solicitud administrativa, permitir siempre
        if ($bypassRateLimit === true) {
            error_log("Rate limit bypassed for admin request");
            return true;
        }
        
        $ip = $ip ?: $this->getClientIP();
        
        try {
            // Limpiar registros antiguos automáticamente
            $this->cleanOldRecords();
            
            // Verificar si la IP está bloqueada
            if ($this->isIPBlocked($ip)) {
                $this->logAccess($ip, 'BLOCKED_ACCESS_ATTEMPT');
                return false;
            }
            
            // Contar pedidos en la última hora
            $ordersInLastHour = $this->getOrdersInLastHour($ip);
            
            // Si ya tiene 3 o más pedidos, bloquear automáticamente
            if ($ordersInLastHour >= $this->maxOrdersPerHour) {
                $this->blockIP($ip, 'AUTOMATIC_RATE_LIMIT');
                $this->logAccess($ip, 'AUTO_BLOCKED_RATE_LIMIT');
                return false;
            }
            
            $this->logAccess($ip, 'ALLOWED_ACCESS');
            return true;
            
        } catch (Exception $e) {
            error_log("Automatic rate limiter error: " . $e->getMessage());
            // En caso de error, permitir acceso para no bloquear el servicio
            return true;
        }
    }
    
    /**
     * Registrar un pedido automáticamente
     * CORREGIDO: Ahora soporta bypass para administradores
     */
    public function recordOrder($orderId, $ip = null, $bypassRateLimit = false) {
        // Si es pedido administrativo, no registrar para rate limiting
        if ($bypassRateLimit === true) {
            error_log("Order recording bypassed for admin order #$orderId");
            return true;
        }
        
        $ip = $ip ?: $this->getClientIP();
        
        try {
            $pdo = $this->db->getConnection();
            
            // Registrar el pedido
            $stmt = $pdo->prepare("
                INSERT INTO order_rate_limits (ip_address, order_id, created_at) 
                VALUES (?, ?, NOW())
            ");
            $stmt->execute([$ip, $orderId]);
            
            // Verificar si con este pedido alcanzó el límite
            $ordersInLastHour = $this->getOrdersInLastHour($ip);
            
            if ($ordersInLastHour >= $this->maxOrdersPerHour) {
                $this->blockIP($ip, 'AUTOMATIC_LIMIT_REACHED');
                $this->logAccess($ip, 'AUTO_BLOCKED_AFTER_ORDER');
            }
            
            error_log("Order recorded for IP $ip: Order #$orderId (Total in hour: $ordersInLastHour)");
            return true;
            
        } catch (Exception $e) {
            error_log("Error recording order for automatic rate limiting: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtener información de bloqueo para mostrar al usuario
     */
    public function getBlockInfo($ip = null) {
        $ip = $ip ?: $this->getClientIP();
        
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->prepare("
                SELECT expires_at, reason, created_at 
                FROM ip_blocks 
                WHERE ip_address = ? AND expires_at > NOW()
                ORDER BY created_at DESC 
                LIMIT 1
            ");
            $stmt->execute([$ip]);
            $block = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($block) {
                $remainingTime = strtotime($block['expires_at']) - time();
                return [
                    'is_blocked' => true,
                    'expires_at' => $block['expires_at'],
                    'reason' => $block['reason'],
                    'blocked_since' => $block['created_at'],
                    'remaining_minutes' => ceil($remainingTime / 60),
                    'remaining_seconds' => $remainingTime
                ];
            }
            
            return ['is_blocked' => false];
            
        } catch (Exception $e) {
            error_log("Error getting block info: " . $e->getMessage());
            return ['is_blocked' => false];
        }
    }
    
    /**
     * Obtener la IP real del cliente
     * CORREGIDO: Ahora acepta IPs privadas y localhost para desarrollo
     */
    private function getClientIP() {
        $ipKeys = [
            'HTTP_CF_CONNECTING_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_FORWARDED',
            'HTTP_X_CLUSTER_CLIENT_IP',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'REMOTE_ADDR'
        ];
        
        foreach ($ipKeys as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = $_SERVER[$key];
                
                // Si hay múltiples IPs, tomar la primera
                if (strpos($ip, ',') !== false) {
                    $ip = trim(explode(',', $ip)[0]);
                }
                
                // CORREGIDO: Validar IP sin rechazar rangos privados
                // Esto permite IPs locales (192.168.x.x, 10.x.x.x, 127.0.0.1)
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    error_log("Client IP detected: $ip from header: $key");
                    return $ip;
                }
            }
        }
        
        // Fallback a REMOTE_ADDR
        $fallbackIP = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        error_log("Using fallback IP: $fallbackIP");
        return $fallbackIP;
    }
    
    /**
     * Verificar si una IP está bloqueada
     */
    private function isIPBlocked($ip) {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM ip_blocks 
                WHERE ip_address = ? AND expires_at > NOW()
            ");
            $stmt->execute([$ip]);
            $isBlocked = $stmt->fetchColumn() > 0;
            
            if ($isBlocked) {
                error_log("IP $ip is currently blocked");
            }
            
            return $isBlocked;
            
        } catch (Exception $e) {
            error_log("Error checking IP block status: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Bloquear una IP automáticamente
     */
    private function blockIP($ip, $reason = 'AUTOMATIC_RATE_LIMIT') {
        try {
            $pdo = $this->db->getConnection();
            
            // Eliminar bloqueos anteriores de esta IP
            $stmt = $pdo->prepare("DELETE FROM ip_blocks WHERE ip_address = ?");
            $stmt->execute([$ip]);
            
            // Crear nuevo bloqueo
            $expiresAt = date('Y-m-d H:i:s', strtotime("+{$this->blockDurationHours} hours"));
            $stmt = $pdo->prepare("
                INSERT INTO ip_blocks (ip_address, reason, expires_at, created_at) 
                VALUES (?, ?, ?, NOW())
            ");
            $stmt->execute([$ip, $reason, $expiresAt]);
            
            error_log("IP $ip automatically blocked until $expiresAt. Reason: $reason");
            return true;
            
        } catch (Exception $e) {
            error_log("Error automatically blocking IP: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Contar pedidos en la última hora
     */
    private function getOrdersInLastHour($ip) {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->prepare("
                SELECT COUNT(*) 
                FROM order_rate_limits 
                WHERE ip_address = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
            ");
            $stmt->execute([$ip]);
            $count = $stmt->fetchColumn();
            
            error_log("IP $ip has $count orders in the last hour");
            return $count;
            
        } catch (Exception $e) {
            error_log("Error counting orders in last hour: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Registrar intento de acceso
     */
    private function logAccess($ip, $action) {
        try {
            $pdo = $this->db->getConnection();
            $stmt = $pdo->prepare("
                INSERT INTO rate_limit_logs (ip_address, action, created_at) 
                VALUES (?, ?, NOW())
                ON DUPLICATE KEY UPDATE 
                action = VALUES(action), 
                created_at = VALUES(created_at)
            ");
            $stmt->execute([$ip, $action]);
            
        } catch (Exception $e) {
            // Log silencioso - no interrumpir el flujo principal
            error_log("Error logging access: " . $e->getMessage());
        }
    }
    
    /**
     * Limpiar registros antiguos automáticamente
     */
    private function cleanOldRecords() {
        try {
            $pdo = $this->db->getConnection();
            
            // Limpiar registros de pedidos más antiguos que 24 horas
            $stmt = $pdo->prepare("
                DELETE FROM order_rate_limits 
                WHERE created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ");
            $stmt->execute();
            
            // Limpiar bloqueos expirados
            $stmt = $pdo->prepare("
                DELETE FROM ip_blocks 
                WHERE expires_at <= NOW()
            ");
            $stmt->execute();
            
            // Limpiar logs antiguos (más de 7 días)
            $stmt = $pdo->prepare("
                DELETE FROM rate_limit_logs 
                WHERE created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)
            ");
            $stmt->execute();
            
        } catch (Exception $e) {
            error_log("Error cleaning old rate limit records: " . $e->getMessage());
        }
    }
    
    /**
     * Crear tablas necesarias si no existen
     */
    private function ensureRateLimitTable() {
        try {
            $pdo = $this->db->getConnection();
            
            // Tabla para tracking de pedidos por IP
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS order_rate_limits (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    ip_address VARCHAR(45) NOT NULL,
                    order_id INT,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_ip_time (ip_address, created_at),
                    INDEX idx_created_at (created_at)
                )
            ");
            
            // Tabla para bloqueos de IP
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS ip_blocks (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    ip_address VARCHAR(45) NOT NULL,
                    reason VARCHAR(100) DEFAULT 'AUTOMATIC_RATE_LIMIT',
                    expires_at TIMESTAMP NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_ip_expires (ip_address, expires_at)
                )
            ");
            
            // Tabla para logs de acceso
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS rate_limit_logs (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    ip_address VARCHAR(45) NOT NULL,
                    action VARCHAR(50) NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_ip_time (ip_address, created_at),
                    UNIQUE KEY unique_ip_action (ip_address, action)
                )
            ");
            
        } catch (Exception $e) {
            error_log("Error creating rate limit tables: " . $e->getMessage());
        }
    }
}

/**
 * Función global para verificar acceso automáticamente
 * CORREGIDO: Ahora acepta parámetro de bypass
 */
function checkAutomaticRateLimit($bypassRateLimit = false) {
    $rateLimiter = new AutomaticRateLimiter();
    
    if (!$rateLimiter->canAccess(null, $bypassRateLimit)) {
        $blockInfo = $rateLimiter->getBlockInfo();
        showBlockedPage($blockInfo);
        exit;
    }
    
    return $rateLimiter;
}

// ... resto del código sin cambios ...
?>