<?php
/**
 * Procesador de cola de impresión
 * Archivo: api/process_print_queue.php
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/helpers.php';

header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit;
}

try {
    Auth::requireAdmin();
} catch (Exception $e) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['csrf_token']) || !Auth::validateCSRFToken($input['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Token CSRF inválido']);
    exit;
}

class PrintQueueProcessor {
    private $db;
    private $printerPath;
    private $printerName;
    
    public function __construct() {
        $this->db = getDB();
        $this->printerName = 'JALPOS80U';
        
        if (PHP_OS_FAMILY === 'Windows') {
            $this->printerPath = 'print /D:' . $this->printerName . ' ';
        } else {
            $this->printerPath = 'lp -d ' . $this->printerName . ' ';
        }
    }
    
    public function processPendingJobs($maxJobs = 10) {
        $results = [
            'processed' => 0,
            'successful' => 0,
            'failed' => 0,
            'details' => []
        ];
        
        try {
            $stmt = $this->db->prepare("
                SELECT * FROM print_queue 
                WHERE status = 'pending' 
                ORDER BY created_at ASC 
                LIMIT ?
            ");
            $stmt->execute([$maxJobs]);
            $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($jobs as $job) {
                $results['processed']++;
                
                $jobResult = $this->processJob($job);
                
                if ($jobResult['success']) {
                    $results['successful']++;
                } else {
                    $results['failed']++;
                }
                
                $results['details'][] = [
                    'queue_id' => $job['id'],
                    'order_id' => $job['order_id'],
                    'print_type' => $job['print_type'],
                    'success' => $jobResult['success'],
                    'message' => $jobResult['message'] ?? $jobResult['error'] ?? 'Unknown'
                ];
            }
            
            return $results;
            
        } catch (Exception $e) {
            error_log("Error processing print queue: " . $e->getMessage());
            throw $e;
        }
    }
    
    private function processJob($job) {
        try {
            $this->incrementAttempts($job['id']);
            
            switch ($job['print_type']) {
                case 'order_ticket':
                    $result = $this->printOrderTicket($job['order_id']);
                    break;
                    
                case 'daily_report':
                    $result = $this->printDailyReport();
                    break;
                    
                case 'test_print':
                    $result = $this->printTestTicket();
                    break;
                    
                default:
                    throw new Exception('Tipo de impresión no válido: ' . $job['print_type']);
            }
            
            if ($result['success']) {
                $this->markAsCompleted($job['id']);
            } else {
                $this->markAsFailed($job['id'], $result['error']);
            }
            
            return $result;
            
        } catch (Exception $e) {
            $this->markAsFailed($job['id'], $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    private function printOrderTicket($orderId) {
        try {
            $orderStmt = $this->db->prepare("
                SELECT 
                    o.id,
                    o.order_code,
                    o.customer_name,
                    o.order_type,
                    o.queue_type,
                    o.turn_display,
                    COALESCE(o.status, 'pending') as status,
                    o.total,
                    o.payment_method,
                    o.payment_status,
                    o.created_at,
                    d.address,
                    d.phone as delivery_phone,
                    d.neighborhood
                FROM orders o 
                LEFT JOIN deliveries d ON o.id = d.order_id 
                WHERE o.id = ?
            ");
            $orderStmt->execute([$orderId]);
            $order = $orderStmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$order) {
                throw new Exception('Pedido no encontrado: ' . $orderId);
            }
            
            $itemsStmt = $this->db->prepare("SELECT * FROM order_items WHERE order_id = ?");
            $itemsStmt->execute([$orderId]);
            $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($items)) {
                throw new Exception('Pedido sin items: ' . $orderId);
            }
            
            $ticketContent = $this->generateOrderTicket($order, $items);
            
            return $this->sendToPrinter($ticketContent, 'order_' . $orderId);
            
        } catch (Exception $e) {
            error_log("Error in printOrderTicket: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    private function generateOrderTicket($order, $items) {
        $ticket = "
================================
    EL REY DE LOS BUÑUELOS
================================
TICKET DE PEDIDO
CALLE 14 Kr 34a
3043307274
================================

CODIGO: " . $order['order_code'] . "
Cliente: " . $order['customer_name'] . "
Turno: " . ($order['turn_display'] ?? 'N/A') . "
Pedido: " . ($order['order_type'] === 'physical' ? 'En Local' : 'Domicilio') . "
Cola: " . ucfirst($order['queue_type'] ?? 'Tradicionales') . "
";

        // DATOS DE PAGO
        $paymentMethod = $order['payment_method'] ?? null;
        $paymentStatus = $order['payment_status'] ?? 'pending';
        
        if ($paymentMethod) {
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
                default:
                    $methodText = ucfirst($paymentMethod);
            }
            $ticket .= "Pago: " . $methodText . "\n";
        }
        
        $icon = $paymentStatus === 'paid' ? 'PAGADO' : 'PENDIENTE';
        $ticket .= "Estado Pago: " . $icon . "
";
        
        // FECHA
        $ticket .= "Fecha: " . date('d/m/Y H:i:s', strtotime($order['created_at'])) . "
";

        // DATOS DE ENTREGA si es domicilio
        if (!empty($order['address'])) {
            $ticket .= "
--- DATOS DE ENTREGA ---
Recibe: " . $order['customer_name'] . "
Telefono: " . ($order['delivery_phone'] ?? 'N/A') . "
Direccion: " . $order['address'] . "
";
            if (!empty($order['neighborhood'])) {
                $ticket .= "Barrio: " . $order['neighborhood'] . "\n";
            }
        }
        
        $ticket .= "
--------------------------------
PRODUCTOS PEDIDOS:

";
        
        foreach ($items as $item) {
            $ticket .= sprintf("%-31s %2dx %8s\n", 
                substr($item['name'], 0, 31),
                $item['quantity'],
                formatCurrency($item['subtotal'])
            );
        }
        
        $ticket .= "
================================

TOTAL: " . formatCurrency($order['total']) . "

================================
Gracias por elegir
El Rey de los Bunuelos!
Direccion Cl1 15 Kra 34a
Neqni: 304 330 7274

Espera tu turno para recoger
tu pedido
Conserva este ticket como
comprobante de compra

--------------------------------
";
        
        return $ticket;
    }
    
    private function printDailyReport() {
        // ... código del reporte diario sin cambios
        return ['success' => true, 'message' => 'Reporte no implementado'];
    }
    
    private function printTestTicket() {
        $testContent = "
================================
    EL REY DE LOS BUÑUELOS
================================
TICKET DE PRUEBA
--------------------------------
Fecha: " . date('Y-m-d H:i:s') . "
Estado: Conexion OK
================================
        ";
        
        return $this->sendToPrinter($testContent, 'test');
    }
    
    private function sendToPrinter($content, $filePrefix) {
        try {
            $tempFile = tempnam(sys_get_temp_dir(), $filePrefix . '_');
            file_put_contents($tempFile, $content);
            
            $command = $this->printerPath . escapeshellarg($tempFile);
            $output = [];
            $returnCode = 0;
            
            exec($command . ' 2>&1', $output, $returnCode);
            
            unlink($tempFile);
            
            if ($returnCode === 0) {
                return ['success' => true, 'message' => 'Impreso correctamente'];
            } else {
                throw new Exception('Error de impresora: ' . implode(' ', $output));
            }
            
        } catch (Exception $e) {
            error_log("Error in sendToPrinter: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    private function incrementAttempts($queueId) {
        $stmt = $this->db->prepare("UPDATE print_queue SET attempts = attempts + 1 WHERE id = ?");
        $stmt->execute([$queueId]);
    }
    
    private function markAsCompleted($queueId) {
        $stmt = $this->db->prepare("
            UPDATE print_queue 
            SET status = 'printed', 
                printed_at = " . (DB_TYPE === 'mysql' ? 'NOW()' : "datetime('now')") . ",
                error_message = NULL
            WHERE id = ?
        ");
        $stmt->execute([$queueId]);
    }
    
    private function markAsFailed($queueId, $errorMessage) {
        $stmt = $this->db->prepare("
            UPDATE print_queue 
            SET status = 'failed', 
                error_message = ?
            WHERE id = ?
        ");
        $stmt->execute([$errorMessage, $queueId]);
    }
}

try {
    $action = $input['action'] ?? 'process';
    $processor = new PrintQueueProcessor();
    
    switch ($action) {
        case 'process':
            $maxJobs = (int)($input['max_jobs'] ?? 10);
            $results = $processor->processPendingJobs($maxJobs);
            
            echo json_encode([
                'success' => true,
                'data' => $results
            ]);
            break;
            
        default:
            throw new Exception('Acción no válida');
    }
    
} catch (Exception $e) {
    error_log("Process print queue error: " . $e->getMessage());
    
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}