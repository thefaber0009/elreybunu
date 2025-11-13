<?php
/**
 * API para sistema de impresión JALPOS80U
 * Archivo: api/print_ticket.php
 */

require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/helpers.php';

// ⭐ CONFIGURAR ZONA HORARIA AL INICIO
date_default_timezone_set('America/Bogota');

// Configurar headers para JSON
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Solo permitir POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit;
}

class PrinterManager {
    private $printerPath;
    private $printerName;
    
    public function __construct() {
        // Configuración de impresora - ajustar según sistema
        $this->printerName = 'JALPOS80U';
        
        // Detectar sistema operativo
        if (PHP_OS_FAMILY === 'Windows') {
            $this->printerPath = 'print /D:' . $this->printerName . ' ';
        } else {
            // Linux/Mac - ajustar según configuración
            $this->printerPath = 'lp -d ' . $this->printerName . ' ';
        }
    }
    
    public function testConnection() {
        try {
            // Crear archivo temporal con texto de prueba
            $testContent = $this->generateTestTicket();
            $tempFile = tempnam(sys_get_temp_dir(), 'printer_test_');
            file_put_contents($tempFile, $testContent);
            
            // Intentar imprimir
            $command = $this->printerPath . escapeshellarg($tempFile);
            $output = [];
            $returnCode = 0;
            
            exec($command . ' 2>&1', $output, $returnCode);
            
            // Limpiar archivo temporal
            unlink($tempFile);
            
            if ($returnCode === 0) {
                return ['success' => true, 'message' => 'Impresora conectada correctamente'];
            } else {
                throw new Exception('Error de impresora: ' . implode(' ', $output));
            }
            
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    private function generateTestTicket() {
        return "
================================
    EL REY DE LOS BUÑUELOS
================================
TICKET DE PRUEBA
--------------------------------
Fecha: " . date('d/m/Y H:i:s') . "
Estado: Conexión OK
================================
Este es un ticket de prueba
        ";
    }
    
    public function printOrder($orderId) {
        try {
            $db = getDB();
            
            // Obtener información completa del pedido con datos de entrega
            $orderStmt = $db->prepare("
                SELECT 
                    o.id,
                    o.order_code,
                    o.customer_name,
                    o.order_type,
                    o.queue_type,
                    o.turn_display,
                    o.status,
                    o.total,
                    o.payment_method,
                    o.payment_status,
                    o.created_at,
                    d.address,
                    d.neighborhood,
                    d.phone as delivery_phone,
                    d.receiver_name,
                    d.delivery_person,
                    d.delivery_notes,
                    d.delivery_date,
                    d.delivery_time_slot,
                    d.payment_method as delivery_payment_method
                FROM orders o 
                LEFT JOIN deliveries d ON o.id = d.order_id 
                WHERE o.id = ?
            ");
            $orderStmt->execute([$orderId]);
            $order = $orderStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$order) {
                throw new Exception('Pedido no encontrado');
            }
            
            // DEBUG: Log completo del pedido
            error_log("=== PRINT TICKET DEBUG ===");
            error_log("Order ID: " . $orderId);
            error_log("Order Type: " . $order['order_type']);
            error_log("Queue Type: " . $order['queue_type']);
            error_log("Turn Display: " . $order['turn_display']);
            error_log("Payment Method: " . ($order['payment_method'] ?? 'NULL'));
            error_log("Payment Status: " . ($order['payment_status'] ?? 'NULL'));
            
            // Obtener items del pedido
            $itemsStmt = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");
            $itemsStmt->execute([$orderId]);
            $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($items)) {
                throw new Exception('Pedido sin items');
            }
            
            // Generar contenido del ticket
            $ticketContent = $this->generateOrderTicket($order, $items);
            
            // DEBUG: Log del contenido generado
            error_log("Ticket content generated, length: " . strlen($ticketContent));
            
            // Crear archivo temporal
            $tempFile = tempnam(sys_get_temp_dir(), 'order_ticket_');
            file_put_contents($tempFile, $ticketContent);
            
            // Imprimir
            $command = $this->printerPath . escapeshellarg($tempFile);
            $output = [];
            $returnCode = 0;
            
            exec($command . ' 2>&1', $output, $returnCode);
            
            // Limpiar archivo temporal
            unlink($tempFile);
            
            if ($returnCode === 0) {
                // Registrar en logs
                error_log("Ticket printed successfully for order #" . $order['order_code']);
                return ['success' => true, 'message' => 'Ticket impreso correctamente'];
            } else {
                throw new Exception('Error imprimiendo ticket: ' . implode(' ', $output));
            }
            
        } catch (Exception $e) {
            error_log("Error in printOrder: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    private function generateOrderTicket($order, $items) {
        $isDelivery = ($order['order_type'] === 'delivery');
        
        // Mapeo de nombres y iconos de cola
        $queueNames = [
            'local' => 'Pedido Local',
            'web' => 'Pedido Web'  // ⭐ CORREGIDO: era 'digital'
        ];
        
        $queueIcons = [
            'local' => '🏪',
            'web' => '🌐'  // ⭐ CORREGIDO: era 'digital'
        ];
        
        $queueType = $order['queue_type'] ?? 'web';  // ⭐ CORREGIDO: era 'digital'
        $queueName = $queueNames[$queueType] ?? 'Pedido Web';
        $queueIcon = $queueIcons[$queueType] ?? '🌐';
        
        // Construir encabezado
        $ticket = "
================================
    EL REY DE LOS BUÑUELOS
================================
TICKET DE PEDIDO " . ($isDelivery ? 'A DOMICILIO' : 'EN LOCAL') . "
--------------------------------

       *** TURNO ***
     " . ($order['turn_display'] ?? 'N/A') . "
       " . $queueIcon . " " . $queueName . "

--------------------------------
Pedido: #" . $order['order_code'] . "
Cliente: " . $order['customer_name'] . "
Fecha: " . date('d/m/Y H:i:s') . "
Tipo: " . ($isDelivery ? 'DOMICILIO' : 'EN LOCAL') . "
";

        // Información de entrega (SOLO PARA DOMICILIOS)
        if ($isDelivery) {
            $ticket .= "
================================
INFORMACION DE ENTREGA:
--------------------------------
";
            // Nombre del receptor (puede ser diferente del cliente)
            $receiverName = !empty($order['receiver_name']) 
                ? $order['receiver_name'] 
                : $order['customer_name'];
            $ticket .= "Receptor: " . $receiverName . "\n";
            
            if (!empty($order['delivery_phone'])) {
                $ticket .= "Telefono: " . $order['delivery_phone'] . "\n";
            }
            
            if (!empty($order['address'])) {
                $ticket .= "Direccion: " . $order['address'] . "\n";
            }
            
            if (!empty($order['neighborhood'])) {
                $ticket .= "Barrio: " . $order['neighborhood'] . "\n";
            }
            
            if (!empty($order['delivery_person'])) {
                $ticket .= "Repartidor: " . $order['delivery_person'] . "\n";
            }
            
            if (!empty($order['delivery_date'])) {
                $ticket .= "Fecha Entrega: " . date('d/m/Y', strtotime($order['delivery_date'])) . "\n";
            }
            
            if (!empty($order['delivery_time_slot'])) {
                $ticket .= "Horario: " . $order['delivery_time_slot'] . "\n";
            }
            
            if (!empty($order['delivery_notes'])) {
                $ticket .= "Notas: " . wordwrap($order['delivery_notes'], 30, "\n       ") . "\n";
            }
        }

        // Lista de productos
        $ticket .= "
--------------------------------
PRODUCTOS:
";

        foreach ($items as $item) {
            $ticket .= sprintf("%-20s %2dx %8s\n", 
                substr($item['name'], 0, 20),
                $item['quantity'],
                formatCurrency($item['subtotal'])
            );
        }

        // Total
        $ticket .= "
--------------------------------
";

        // Si es domicilio, mostrar desglose
        if ($isDelivery) {
            $subtotal = $order['total'] - 3000; // Costo de envío
            $ticket .= "Subtotal: " . formatCurrency($subtotal) . "\n";
            $ticket .= "Envio: " . formatCurrency(3000) . "\n";
            $ticket .= "--------------------------------\n";
        }

        $ticket .= "TOTAL: " . formatCurrency($order['total']) . "
Estado Pedido: " . strtoupper($order['status']) . "
";

        // INFORMACIÓN DE PAGO
        // Priorizar payment_method de deliveries si existe (para domicilios)
        $paymentMethod = ($isDelivery && !empty($order['delivery_payment_method'])) 
            ? $order['delivery_payment_method']
            : ($order['payment_method'] ?? 'cash');
            
        $paymentStatus = $order['payment_status'] ?? 'pending';
        
        // Mostrar método de pago
        $methodText = '';
        switch($paymentMethod) {
            case 'cash':
                $methodText = 'Efectivo';
                break;
            case 'transfer':
                $methodText = 'Transferencia';
                break;
            case 'card':
                $methodText = 'Tarjeta';
                break;
            case 'whatsapp':
                $methodText = 'WhatsApp';
                break;
            default:
                $methodText = ucfirst($paymentMethod);
        }
        
        $ticket .= "Metodo Pago: " . $methodText . "\n";
        
        // Mostrar estado de pago con checkbox visual
        $paymentIcon = '';
        $paymentText = '';
        
        switch($paymentStatus) {
            case 'paid':
                $paymentIcon = '[X]';
                $paymentText = 'PAGADO';
                break;
            case 'pending':
                $paymentIcon = '[ ]';
                $paymentText = 'PENDIENTE';
                break;
            case 'failed':
                $paymentIcon = '[!]';
                $paymentText = 'FALLIDO';
                break;
            default:
                $paymentIcon = '[ ]';
                $paymentText = 'PENDIENTE';
        }
        
        $ticket .= "Estado Pago: " . $paymentIcon . " " . $paymentText . "\n";
        
        // Nota especial para domicilios con pago pendiente
        if ($isDelivery && $paymentStatus === 'pending') {
            $ticket .= "
*** COBRAR AL ENTREGAR ***
";
        }
        
        $ticket .= "
================================
Gracias por su compra!
";

        // Footer adicional para domicilios
        if ($isDelivery) {
            $ticket .= "
Confirme recepcion al recibir
        ";
        }
        
        return $ticket;
    }
    
    public function printDailyReport() {
        try {
            $db = getDB();
            $today = date('Y-m-d');
            
            // Obtener estadísticas del día
            $statsStmt = $db->prepare("
                SELECT 
                    COUNT(*) as total_orders,
                    SUM(CASE WHEN order_type = 'physical' THEN 1 ELSE 0 END) as physical_orders,
                    SUM(CASE WHEN order_type = 'delivery' THEN 1 ELSE 0 END) as delivery_orders,
                    SUM(CASE WHEN queue_type = 'local' THEN 1 ELSE 0 END) as local_orders,
                    SUM(CASE WHEN queue_type = 'web' THEN 1 ELSE 0 END) as web_orders,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
                    SUM(CASE WHEN status = 'preparing' THEN 1 ELSE 0 END) as preparing_orders,
                    SUM(CASE WHEN status = 'ready' THEN 1 ELSE 0 END) as ready_orders,
                    SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_orders,
                    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_orders,
                    SUM(CASE WHEN status = 'delivered' THEN total ELSE 0 END) as total_revenue,
                    AVG(CASE WHEN status = 'delivered' THEN total ELSE NULL END) as avg_order_value,
                    SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END) as paid_orders,
                    SUM(CASE WHEN payment_status = 'pending' THEN 1 ELSE 0 END) as pending_payment_orders
                FROM orders 
                WHERE DATE(created_at) = ?
            ");
            $statsStmt->execute([$today]);
            $stats = $statsStmt->fetch(PDO::FETCH_ASSOC);
            
            // Obtener pedidos del día
            $ordersStmt = $db->prepare("
                SELECT order_code, customer_name, order_type, queue_type, turn_display, status, total, payment_status, created_at
                FROM orders 
                WHERE DATE(created_at) = ?
                ORDER BY created_at DESC
            ");
            $ordersStmt->execute([$today]);
            $orders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Generar contenido del reporte
            $reportContent = $this->generateDailyReport($stats, $orders, $today);
            
            // Crear archivo temporal
            $tempFile = tempnam(sys_get_temp_dir(), 'daily_report_');
            file_put_contents($tempFile, $reportContent);
            
            // Imprimir
            $command = $this->printerPath . escapeshellarg($tempFile);
            $output = [];
            $returnCode = 0;
            
            exec($command . ' 2>&1', $output, $returnCode);
            
            // Limpiar archivo temporal
            unlink($tempFile);
            
            if ($returnCode === 0) {
                return ['success' => true, 'message' => 'Reporte impreso correctamente'];
            } else {
                throw new Exception('Error imprimiendo reporte: ' . implode(' ', $output));
            }
            
        } catch (Exception $e) {
            error_log("Error in printDailyReport: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    private function generateDailyReport($stats, $orders, $date) {
        $report = "
================================
    EL REY DE LOS BUÑUELOS
================================
REPORTE DIARIO
--------------------------------
Fecha: " . date('d/m/Y') . "
Hora: " . date('H:i:s') . "
--------------------------------
RESUMEN:
Total Pedidos: " . $stats['total_orders'] . "
- En Local: " . $stats['physical_orders'] . "
- Domicilios: " . $stats['delivery_orders'] . "

Origen de Pedidos:
- 🏪 Local (Admin): " . $stats['local_orders'] . "
- 🌐 Web (Cliente): " . ($stats['web_orders'] ?? 0) . "

Estados:
- Pendientes: " . $stats['pending_orders'] . "
- En Preparacion: " . $stats['preparing_orders'] . "
- Listos: " . $stats['ready_orders'] . "
- Entregados: " . $stats['delivered_orders'] . "
- Cancelados: " . $stats['cancelled_orders'] . "

Pagos:
- Pagados: " . $stats['paid_orders'] . "
- Pendientes: " . $stats['pending_payment_orders'] . "
--------------------------------
INGRESOS:
Total: " . formatCurrency($stats['total_revenue']) . "
Promedio/Pedido: " . formatCurrency($stats['avg_order_value']) . "
--------------------------------
DETALLE DE PEDIDOS:
";

        foreach ($orders as $order) {
            $orderType = $order['order_type'] === 'delivery' ? 'DOM' : 'LOC';
            $queueIcon = $order['queue_type'] === 'local' ? 'L' : 'W';
            $paymentStatus = $order['payment_status'] === 'paid' ? '[X]' : '[ ]';
            
            $report .= sprintf("%3s #%-8s %-10s %3s %8s %-7s %s\n",
                $order['turn_display'] ?? 'N/A',
                $order['order_code'],
                substr($order['customer_name'], 0, 10),
                $orderType,
                formatCurrency($order['total']),
                strtoupper(substr($order['status'], 0, 7)),
                $paymentStatus
            );
        }

        $report .= "
================================
Generado automaticamente
        ";
        
        return $report;
    }
}

try {
    // Verificar autenticación (comentar si se llama desde frontend público)
    // Auth::requireAdmin();
    
    // Obtener datos JSON
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        throw new Exception('Datos JSON inválidos');
    }
    
    // Validar CSRF token (comentar si no se usa autenticación)
    /*
    if (!isset($input['csrf_token']) || !Auth::validateCSRFToken($input['csrf_token'])) {
        throw new Exception('Token CSRF inválido');
    }
    */
    
    // Validar acción requerida
    if (!isset($input['action'])) {
        throw new Exception('Acción no especificada');
    }
    
    $action = $input['action'];
    $printer = new PrinterManager();
    
    switch ($action) {
        case 'test_printer':
            $result = $printer->testConnection();
            break;
            
        case 'print_order':
            if (!isset($input['order_id'])) {
                throw new Exception('ID de pedido requerido');
            }
            $orderId = (int) $input['order_id'];
            if ($orderId <= 0) {
                throw new Exception('ID de pedido inválido');
            }
            $result = $printer->printOrder($orderId);
            break;
            
        case 'daily_report':
            $result = $printer->printDailyReport();
            break;
            
        default:
            throw new Exception('Acción no válida');
    }
    
    // Registrar en logs
    $username = 'SYSTEM'; // O Auth::getCurrentUser()['username'] si hay autenticación
    error_log("Printer action executed - Action: $action, User: " . $username);
    
    // Responder con el resultado
    if ($result['success']) {
        echo json_encode([
            'success' => true,
            'message' => $result['message']
        ]);
    } else {
        throw new Exception($result['error']);
    }
    
} catch (Exception $e) {
    // Log del error
    error_log("Print ticket error: " . $e->getMessage());
    
    // Respuesta de error
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
    
} catch (PDOException $e) {
    // Error de base de datos
    error_log("Database error in print_ticket: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Error de base de datos'
    ]);
    
} catch (Throwable $e) {
    // Error inesperado
    error_log("Unexpected error in print_ticket: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Error interno del servidor'
    ]);
}
?>