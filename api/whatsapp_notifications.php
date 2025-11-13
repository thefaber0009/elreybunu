<?php
// whatsapp_notifications.php - Funciones para integrar notificaciones de WhatsApp
// Incluir este archivo en tus APIs existentes donde cambies estados de pedidos

class WhatsAppNotifications {
    private static $webhookUrl = 'http://localhost/bunuelos/api/webhook.php';
    
    /**
     * Notificar creación exitosa de pedido
     */
    public static function notifyOrderCreated($orderId) {
        return self::sendNotification('order_created', $orderId);
    }
    
    /**
     * Notificar confirmación de pago
     */
    public static function notifyPaymentConfirmed($orderId) {
        return self::sendNotification('payment_confirmed', $orderId);
    }
    
    /**
     * Notificar pedido listo
     */
    public static function notifyOrderReady($orderId) {
        return self::sendNotification('order_ready', $orderId);
    }
    
    /**
     * Notificar pedido entregado
     */
    public static function notifyOrderDelivered($orderId) {
        return self::sendNotification('order_delivered', $orderId);
    }
    
    /**
     * Enviar notificación genérica
     */
    private static function sendNotification($action, $orderId) {
        try {
            $data = [
                'action' => $action,
                'order_id' => $orderId,
                'timestamp' => time()
            ];
            
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, self::$webhookUrl);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'User-Agent: Bunuelos-System/1.0'
            ]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5); // Timeout corto para no bloquear
            
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($httpCode >= 200 && $httpCode < 300) {
                error_log("WhatsApp notification sent: $action for order $orderId");
                return true;
            } else {
                error_log("WhatsApp notification failed: HTTP $httpCode for $action order $orderId");
                return false;
            }
            
        } catch (Exception $e) {
            error_log("WhatsApp notification error: " . $e->getMessage());
            return false;
        }
    }
}

// Función helper para usar en tus APIs existentes
function notifyWhatsApp($action, $orderId) {
    return WhatsAppNotifications::sendNotification($action, $orderId);
}
?>