<?php
/**
 * Cliente local para procesar cola de impresión remota
 * Archivo: local_print_client.php
 * 
 * Este archivo debe ejecutarse en la computadora local donde está la impresora
 */

class LocalPrintClient {
    private $serverUrl;
    private $authToken;
    private $printerPath;
    private $printerName;
    private $isRunning = false;
    
    public function __construct($serverUrl, $printerName = 'JALPOS80U') {
        $this->serverUrl = rtrim($serverUrl, '/');
        $this->printerName = $printerName;
        $this->authToken = hash('sha256', 'EL_REY_DE_LOS_BUNUELOS' . date('Y-m-d'));
        
        // Configurar impresora según sistema operativo
        if (PHP_OS_FAMILY === 'Windows') {
            $this->printerPath = 'print /D:' . $this->printerName . ' ';
        } else {
            $this->printerPath = 'lp -d ' . $this->printerName . ' ';
        }
        
        $this->log("Cliente de impresión iniciado");
        $this->log("Servidor: " . $this->serverUrl);
        $this->log("Impresora: " . $this->printerName);
    }
    
    public function start() {
        $this->isRunning = true;
        $this->log("=== INICIANDO MONITOREO DE COLA DE IMPRESIÓN ===");
        
        while ($this->isRunning) {
            try {
                $this->processPendingJobs();
                sleep(5); // Esperar 5 segundos entre verificaciones
            } catch (Exception $e) {
                $this->log("ERROR: " . $e->getMessage());
                sleep(10); // Esperar más tiempo si hay error
            }
        }
    }
    
    public function stop() {
        $this->isRunning = false;
        $this->log("Cliente detenido");
    }
    
    private function processPendingJobs() {
        // Obtener trabajos pendientes del servidor
        $pendingJobs = $this->getPendingJobs();
        
        if (empty($pendingJobs)) {
            return; // No hay trabajos pendientes
        }
        
        $this->log("Procesando " . count($pendingJobs) . " trabajos pendientes");
        
        foreach ($pendingJobs as $job) {
            try {
                $this->processJob($job);
            } catch (Exception $e) {
                $this->log("Error procesando trabajo {$job['id']}: " . $e->getMessage());
                $this->markJobAsFailed($job['id'], $e->getMessage());
            }
        }
    }
    
    private function getPendingJobs() {
        $url = $this->serverUrl . '/api/pending_prints.php?token=' . $this->authToken;
        
        $context = stream_context_create([
            'http' => [
                'timeout' => 10,
                'method' => 'GET'
            ]
        ]);
        
        $response = file_get_contents($url, false, $context);
        
        if ($response === false) {
            throw new Exception("No se pudo conectar al servidor");
        }
        
        $data = json_decode($response, true);
        
        if (!$data['success']) {
            throw new Exception($data['error'] ?? 'Error del servidor');
        }
        
        return $data['data'];
    }
    
    private function processJob($job) {
        $this->log("Procesando trabajo: {$job['print_type']} - ID: {$job['id']}");
        
        switch ($job['print_type']) {
            case 'order_ticket':
                $this->printOrderTicket($job['order_id']);
                break;
                
            case 'daily_report':
                $this->printDailyReport();
                break;
                
            case 'test_print':
                $this->printTestPage();
                break;
                
            default:
                throw new Exception("Tipo de impresión desconocido: " . $job['print_type']);
        }
        
        // Marcar como impreso exitosamente
        $this->markJobAsPrinted($job['id']);
        $this->log("Trabajo {$job['id']} impreso exitosamente");
    }
    
    private function printOrderTicket($orderId) {
        // Obtener datos del pedido del servidor
        $orderData = $this->getOrderData($orderId);
        
        // Generar contenido del ticket
        $ticketContent = $this->generateOrderTicket($orderData['order'], $orderData['items']);
        
        // Imprimir
        $this->printContent($ticketContent);
    }
    
    private function getOrderData($orderId) {
        $url = $this->serverUrl . '/api/get_order_data.php';
        
        $postData = json_encode([
            'order_id' => $orderId,
            'token' => $this->authToken
        ]);
        
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\n",
                'content' => $postData,
                'timeout' => 10
            ]
        ]);
        
        $response = file_get_contents($url, false, $context);
        
        if ($response === false) {
            throw new Exception("No se pudieron obtener datos del pedido");
        }
        
        $data = json_decode($response, true);
        
        if (!$data['success']) {
            throw new Exception($data['error'] ?? 'Error obteniendo datos del pedido');
        }
        
        return $data['data'];
    }
    
    private function printTestPage() {
        $testContent = "
================================
    EL REY DE LOS BUÑUELOS
================================
PRUEBA DE IMPRESORA LOCAL
--------------------------------
Fecha: " . date('Y-m-d H:i:s') . "
Estado: CONECTADO CORRECTAMENTE
Cliente: Aplicación Local
--------------------------------
Esta es una prueba desde el
cliente local de impresión.

✓ Conexión al servidor: OK
✓ Autenticación: OK  
✓ Impresora: OK
================================
        ";
        
        $this->printContent($testContent);
    }
    
    private function printDailyReport() {
        // Para el reporte diario, podrías obtener los datos del servidor
        // o generar un reporte básico local
        $reportContent = "
================================
    EL REY DE LOS BUÑUELOS
================================
REPORTE DIARIO
--------------------------------
Fecha: " . date('d/m/Y') . "
Hora: " . date('H:i:s') . "
--------------------------------
Reporte generado desde
aplicación local de impresión.

Para reportes detallados,
consulte el dashboard web.
================================
        ";
        
        $this->printContent($reportContent);
    }
    
    private function generateOrderTicket($order, $items) {
        $ticket = "
================================
    EL REY DE LOS BUÑUELOS
================================
TICKET DE PEDIDO
--------------------------------
Pedido: #{$order['order_code']}
Cliente: {$order['customer_name']}
Fecha: " . date('Y-m-d H:i:s', strtotime($order['created_at'])) . "
Tipo: " . ($order['order_type'] === 'physical' ? 'EN LOCAL' : 'DOMICILIO') . "
Cola: " . strtoupper($order['queue_type']) . "
";

        if (!empty($order['address'])) {
            $ticket .= "Dirección: {$order['address']}\n";
        }

        if (!empty($order['delivery_phone'])) {
            $ticket .= "Teléfono: {$order['delivery_phone']}\n";
        }

        $ticket .= "
--------------------------------
PRODUCTOS:
";

        foreach ($items as $item) {
            $ticket .= sprintf("%-20s %2dx %8s\n", 
                substr($item['name'], 0, 20),
                $item['quantity'],
                '$' . number_format($item['subtotal'], 0, ',', '.')
            );
        }

        $ticket .= "
--------------------------------
TOTAL: $" . number_format($order['total'], 0, ',', '.') . "
Estado: " . strtoupper($order['status']) . "
================================
¡Gracias por su compra!
        ";
        
        return $ticket;
    }
    
    private function printContent($content) {
        // Crear archivo temporal
        $tempFile = tempnam(sys_get_temp_dir(), 'ticket_');
        file_put_contents($tempFile, $content);
        
        // Comando para imprimir
        $command = $this->printerPath . escapeshellarg($tempFile);
        $output = [];
        $returnCode = 0;
        
        // Ejecutar comando de impresión
        exec($command . ' 2>&1', $output, $returnCode);
        
        // Limpiar archivo temporal
        unlink($tempFile);
        
        if ($returnCode !== 0) {
            throw new Exception('Error de impresión: ' . implode(' ', $output));
        }
    }
    
    private function markJobAsPrinted($jobId) {
        $this->updateJobStatus($jobId, 'printed');
    }
    
    private function markJobAsFailed($jobId, $error) {
        $this->updateJobStatus($jobId, 'failed', $error);
    }
    
    private function updateJobStatus($jobId, $status, $error = null) {
        $url = $this->serverUrl . '/api/pending_prints.php';
        
        $postData = json_encode([
            'queue_id' => $jobId,
            'status' => $status,
            'error' => $error,
            'token' => $this->authToken
        ]);
        
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\n",
                'content' => $postData,
                'timeout' => 10
            ]
        ]);
        
        file_get_contents($url, false, $context);
    }
    
    private function log($message) {
        $timestamp = date('Y-m-d H:i:s');
        echo "[$timestamp] $message\n";
        
        // También guardar en archivo de log
        $logFile = __DIR__ . '/print_client.log';
        file_put_contents($logFile, "[$timestamp] $message\n", FILE_APPEND);
    }
}

// Configuración
$SERVER_URL = 'https://tudominio.com'; // Cambiar por tu URL de hosting
$PRINTER_NAME = 'JALPOS80U'; // Cambiar por el nombre de tu impresora

// Crear y ejecutar cliente
$client = new LocalPrintClient($SERVER_URL, $PRINTER_NAME);

// Manejo de señales para detener el cliente limpiamente
if (function_exists('pcntl_signal')) {
    pcntl_signal(SIGTERM, function() use ($client) {
        $client->stop();
    });
    pcntl_signal(SIGINT, function() use ($client) {
        $client->stop();
    });
}

// Iniciar el cliente
$client->start();
?>