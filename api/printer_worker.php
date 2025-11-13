<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

error_log("=== PRINTER WORKER STARTED ===");

// CRÍTICO: Verifica el nombre EXACTO de tu impresora
define('PRINTER_NAME', 'JALPOS80U');

function processPrintQueue() {
    try {
        $db = getDB();
        
        $stmt = $db->prepare("
            SELECT pq.*, o.order_code, o.customer_name, o.order_type, o.queue_type, 
                   o.turn_display, o.status, o.total, o.payment_method, o.payment_status, 
                   o.created_at
            FROM print_queue pq
            JOIN orders o ON pq.order_id = o.id
            WHERE pq.status = 'pending'
            ORDER BY pq.created_at ASC
            LIMIT 1
        ");
        $stmt->execute();
        $job = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$job) {
            return false;
        }
        
        error_log("Processing: Order #" . $job['order_code']);
        
        // Obtener items
        $itemsStmt = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");
        $itemsStmt->execute([$job['order_id']]);
        $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Generar ticket
        $ticket = generateTicket($job, $items);
        
        // Guardar temporalmente
        $tempFile = tempnam(sys_get_temp_dir(), 'ticket_');
        file_put_contents($tempFile, $ticket);
        
        error_log("Temp file: " . $tempFile);
        
        // Comando de impresión
        if (PHP_OS_FAMILY === 'Windows') {
            $command = 'print /D:"' . PRINTER_NAME . '" ' . escapeshellarg($tempFile);
        } else {
            $command = 'lp -d "' . PRINTER_NAME . '" ' . escapeshellarg($tempFile);
        }
        
        error_log("Command: " . $command);
        
        exec($command . ' 2>&1', $output, $returnCode);
        
        error_log("Output: " . implode("\n", $output));
        error_log("Return code: " . $returnCode);
        
        unlink($tempFile);
        
        if ($returnCode === 0) {
            $db->prepare("UPDATE print_queue SET status = 'printed', printed_at = NOW() WHERE id = ?")
               ->execute([$job['id']]);
            error_log("SUCCESS: Printed #" . $job['order_code']);
            return true;
        } else {
            $error = implode(' ', $output);
            $db->prepare("UPDATE print_queue SET status = 'failed', attempts = attempts + 1, error_message = ? WHERE id = ?")
               ->execute([$error, $job['id']]);
            error_log("FAILED: " . $error);
            return false;
        }
        
    } catch (Exception $e) {
        error_log("ERROR: " . $e->getMessage());
        return false;
    }
}

function generateTicket($job, $items) {
    $ticket = "
================================
    EL REY DE LOS BUNUELOS
================================
TICKET DE PEDIDO

*** TURNO: " . $job['turn_display'] . " ***

--------------------------------
Pedido: #" . $job['order_code'] . "
Cliente: " . $job['customer_name'] . "
Fecha: " . date('d/m/Y H:i') . "
Cola: " . strtoupper($job['queue_type']) . "
--------------------------------
PRODUCTOS:\n";

    foreach ($items as $item) {
        $ticket .= sprintf("%dx %-20s %s\n", 
            $item['quantity'],
            substr($item['name'], 0, 20),
            formatCurrency($item['subtotal'])
        );
    }

    $ticket .= "
--------------------------------
TOTAL: " . formatCurrency($job['total']) . "

Pago: " . ucfirst($job['payment_method']) . "
Estado: " . strtoupper($job['payment_status']) . "
================================
Gracias por su compra!
";
    
    return $ticket;
}

// Loop principal
while (true) {
    processPrintQueue();
    sleep(5);
}