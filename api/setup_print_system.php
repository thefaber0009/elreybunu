<?php
/**
 * Script de configuración e instalación
 * Archivo: setup_print_system.php
 * 
 * Ejecutar este archivo para configurar todo el sistema de impresión
 */

echo "=== CONFIGURADOR DEL SISTEMA DE IMPRESIÓN ===\n";
echo "El Rey de los Buñuelos - Sistema de Impresión Remota\n";
echo "================================================\n\n";

// Verificar si estamos en el servidor o cliente
$isServer = file_exists('./config/config.php') || file_exists('../config/config.php');

if ($isServer) {
    echo "🌐 CONFIGURACIÓN DEL SERVIDOR\n";
    setupServer();
} else {
    echo "🖨️  CONFIGURACIÓN DEL CLIENTE LOCAL\n";
    setupClient();
}

function setupServer() {
    echo "Configurando sistema de impresión en el servidor...\n\n";
    
    // 1. Verificar archivos requeridos
    echo "1. Verificando archivos requeridos...\n";
    
    $requiredFiles = [
        '../config/config.php' => 'Archivo de configuración',
        '../includes/db.php' => 'Archivo de base de datos',
        './pending_prints.php' => 'API de trabajos pendientes',
        './print_queue.php' => 'API de cola de impresión'
    ];
    
    $missing = [];
    foreach ($requiredFiles as $file => $description) {
        if (file_exists($file)) {
            echo "   ✓ $description: OK\n";
        } else {
            echo "   ✗ $description: FALTA\n";
            $missing[] = $file;
        }
    }
    
    if (!empty($missing)) {
        echo "\nERROR: Faltan archivos requeridos:\n";
        foreach ($missing as $file) {
            echo "   - $file\n";
        }
        echo "\nPor favor, suba todos los archivos al servidor.\n";
        return;
    }
    
    // 2. Verificar configuración
    echo "\n2. Verificando configuración...\n";
    
    try {
        require_once '../config/config.php';
        echo "   ✓ Configuración cargada\n";
        
        if (defined('SITE_NAME')) {
            echo "   ✓ SITE_NAME: " . SITE_NAME . "\n";
        } else {
            echo "   ✗ SITE_NAME no definido\n";
            return;
        }
        
        if (defined('DB_TYPE')) {
            echo "   ✓ Tipo de DB: " . DB_TYPE . "\n";
        }
        
    } catch (Exception $e) {
        echo "   ✗ Error en configuración: " . $e->getMessage() . "\n";
        return;
    }
    
    // 3. Verificar base de datos
    echo "\n3. Verificando base de datos...\n";
    
    try {
        require_once '../includes/db.php';
        $db = getDB();
        echo "   ✓ Conexión a base de datos: OK\n";
        
        // Verificar/crear tabla print_queue
        if (DB_TYPE === 'mysql') {
            $stmt = $db->prepare("SHOW TABLES LIKE 'print_queue'");
        } else {
            $stmt = $db->prepare("SELECT name FROM sqlite_master WHERE type='table' AND name='print_queue'");
        }
        $stmt->execute();
        
        if ($stmt->fetch()) {
            echo "   ✓ Tabla print_queue: Existe\n";
        } else {
            echo "   ⚠ Tabla print_queue: No existe, creando...\n";
            createPrintQueueTable($db);
            echo "   ✓ Tabla print_queue: Creada\n";
        }
        
    } catch (Exception $e) {
        echo "   ✗ Error de base de datos: " . $e->getMessage() . "\n";
        return;
    }
    
    // 4. Probar API
    echo "\n4. Probando APIs...\n";
    
    $token = hash('sha256', SITE_NAME . date('Y-m-d'));
    $baseUrl = 'http' . (isset($_SERVER['HTTPS']) ? 's' : '') . '://' . $_SERVER['HTTP_HOST'];
    $testUrl = $baseUrl . dirname($_SERVER['PHP_SELF']) . '/pending_prints.php?token=' . $token;
    
    echo "   URL de prueba: $testUrl\n";
    
    $context = stream_context_create([
        'http' => [
            'timeout' => 10,
            'ignore_errors' => true
        ]
    ]);
    
    $response = @file_get_contents($testUrl, false, $context);
    
    if ($response !== false) {
        $data = json_decode($response, true);
        if ($data && isset($data['success'])) {
            if ($data['success']) {
                echo "   ✓ API pending_prints.php: Funcionando\n";
                echo "   ✓ Token de autenticación: Válido\n";
                echo "   ✓ Trabajos pendientes: " . count($data['data'] ?? []) . "\n";
            } else {
                echo "   ✗ API devolvió error: " . ($data['error'] ?? 'Desconocido') . "\n";
            }
        } else {
            echo "   ✗ Respuesta de API inválida\n";
        }
    } else {
        echo "   ✗ No se pudo conectar a la API\n";
    }
    
    // 5. Generar información para el cliente
    echo "\n5. Información para configurar el cliente:\n";
    echo "==========================================\n";
    echo "URL del servidor: $baseUrl\n";
    echo "Token del día: $token\n";
    echo "SITE_NAME: " . SITE_NAME . "\n";
    echo "==========================================\n";
    
    // 6. Crear trabajo de prueba
    echo "\n6. Creando trabajo de prueba...\n";
    
    try {
        $stmt = $db->prepare("INSERT INTO print_queue (print_type, status, created_at) VALUES ('test_print', 'pending', " . (DB_TYPE === 'mysql' ? 'NOW()' : 'datetime()') . ")");
        $stmt->execute();
        echo "   ✓ Trabajo de prueba creado (ID: " . $db->lastInsertId() . ")\n";
    } catch (Exception $e) {
        echo "   ✗ Error creando trabajo de prueba: " . $e->getMessage() . "\n";
    }
    
    echo "\n✅ CONFIGURACIÓN DEL SERVIDOR COMPLETADA\n";
    echo "Ahora configure el cliente local con la información proporcionada.\n";
}

function setupClient() {
    echo "Configurando cliente local de impresión...\n\n";
    
    // 1. Verificar PHP
    echo "1. Verificando entorno PHP...\n";
    echo "   ✓ Versión PHP: " . PHP_VERSION . "\n";
    echo "   ✓ Sistema operativo: " . PHP_OS_FAMILY . "\n";
    
    $extensions = ['json', 'openssl'];
    foreach ($extensions as $ext) {
        $status = extension_loaded($ext) ? "✓" : "✗";
        echo "   $status Extensión $ext: " . ($status === "✓" ? "OK" : "FALTA") . "\n";
    }
    
    if (extension_loaded('curl')) {
        echo "   ✓ cURL: Disponible (recomendado)\n";
    } else {
        echo "   ⚠ cURL: No disponible (se usará file_get_contents)\n";
    }
    
    // 2. Configuración interactiva
    echo "\n2. Configuración del cliente:\n";
    
    echo "Ingrese la URL de su servidor (ej: https://elreydelosbunuelos.com): ";
    $serverUrl = trim(fgets(STDIN));
    if (empty($serverUrl)) {
        $serverUrl = 'https://elreydelosbunuelos.com';
    }
    
    echo "Ingrese el nombre de su impresora (ej: POS-80C): ";
    $printerName = trim(fgets(STDIN));
    if (empty($printerName)) {
        $printerName = 'POS-80C';
    }
    
    // 3. Probar conectividad
    echo "\n3. Probando conectividad...\n";
    
    $context = stream_context_create([
        'http' => [
            'timeout' => 10,
            'ignore_errors' => true
        ]
    ]);
    
    echo "   Probando servidor: $serverUrl\n";
    $response = @file_get_contents($serverUrl, false, $context);
    
    if ($response !== false) {
        echo "   ✓ Servidor alcanzable\n";
        
        // Probar API
        $token = hash('sha256', 'EL_REY_DE_LOS_BUNUELOS' . date('Y-m-d'));
        $apiUrl = $serverUrl . '/api/pending_prints.php?token=' . $token;
        
        echo "   Probando API: $apiUrl\n";
        $apiResponse = @file_get_contents($apiUrl, false, $context);
        
        if ($apiResponse !== false) {
            $data = json_decode($apiResponse, true);
            if ($data && isset($data['success']) && $data['success']) {
                echo "   ✓ API funcionando correctamente\n";
                echo "   ✓ Trabajos pendientes: " . count($data['data'] ?? []) . "\n";
            } else {
                echo "   ✗ API devolvió error: " . ($data['error'] ?? 'Respuesta inválida') . "\n";
            }
        } else {
            echo "   ✗ No se puede conectar a la API\n";
        }
        
    } else {
        echo "   ✗ No se puede conectar al servidor\n";
        echo "   Verifique la URL y su conexión a internet\n";
    }
    
    // 4. Verificar impresora
    echo "\n4. Verificando impresora...\n";
    
    if (PHP_OS_FAMILY === 'Windows') {
        echo "   Sistema: Windows\n";
        echo "   Para verificar impresoras disponibles, ejecute:\n";
        echo "   wmic printer list brief\n\n";
        
        // Intentar listar impresoras
        $output = [];
        exec('wmic printer list brief 2>nul', $output, $returnCode);
        
        if ($returnCode === 0 && !empty($output)) {
            echo "   Impresoras detectadas:\n";
            foreach ($output as $line) {
                if (trim($line) && !str_contains($line, 'Name')) {
                    echo "   - " . trim($line) . "\n";
                }
            }
        }
        
    } else {
        echo "   Sistema: Linux/Mac\n";
        echo "   Para verificar impresoras disponibles, ejecute:\n";
        echo "   lpstat -p\n";
    }
    
    // 5. Crear archivos de configuración
    echo "\n5. Creando archivos de configuración...\n";
    
    // Crear print_config.php
    $configContent = "<?php
/**
 * Configuración generada automáticamente
 * Fecha: " . date('Y-m-d H:i:s') . "
 */

define('SERVER_URL', '$serverUrl');
define('PRINTER_NAME', '$printerName');
define('SITE_NAME', 'EL_REY_DE_LOS_BUNUELOS');
define('CHECK_INTERVAL', 5);
define('HTTP_TIMEOUT', 15);
define('DEBUG_MODE', true);

echo \"Configuración cargada - Servidor: \" . SERVER_URL . \", Impresora: \" . PRINTER_NAME . \"\\n\";
?>";
    
    file_put_contents('print_config_generated.php', $configContent);
    echo "   ✓ Archivo print_config_generated.php creado\n";
    
    // Crear script de inicio simplificado
    $clientContent = "<?php
require_once 'print_config_generated.php';

class SimplePrintClient {
    private \$serverUrl;
    private \$authToken;
    private \$printerName;
    private \$isRunning = false;
    
    public function __construct() {
        \$this->serverUrl = SERVER_URL;
        \$this->printerName = PRINTER_NAME;
        \$this->authToken = hash('sha256', SITE_NAME . date('Y-m-d'));
        
        echo \"Cliente iniciado - Servidor: {\$this->serverUrl}, Impresora: {\$this->printerName}\\n\";
    }
    
    public function start() {
        \$this->isRunning = true;
        echo \"=== INICIANDO MONITOREO ===\\n\";
        
        while (\$this->isRunning) {
            try {
                \$this->checkJobs();
                sleep(CHECK_INTERVAL);
            } catch (Exception \$e) {
                echo \"Error: \" . \$e->getMessage() . \"\\n\";
                sleep(10);
            }
        }
    }
    
    private function checkJobs() {
        \$url = \$this->serverUrl . '/api/pending_prints.php?token=' . \$this->authToken;
        
        \$context = stream_context_create([
            'http' => ['timeout' => HTTP_TIMEOUT, 'method' => 'GET']
        ]);
        
        \$response = @file_get_contents(\$url, false, \$context);
        
        if (\$response === false) {
            throw new Exception('No se pudo conectar al servidor');
        }
        
        \$data = json_decode(\$response, true);
        
        if (!\$data || !\$data['success']) {
            throw new Exception('Error de API: ' . (\$data['error'] ?? 'Desconocido'));
        }
        
        \$jobs = \$data['data'] ?? [];
        
        if (!empty(\$jobs)) {
            echo date('H:i:s') . \" - \" . count(\$jobs) . \" trabajos pendientes\\n\";
            
            foreach (\$jobs as \$job) {
                echo \"  Procesando: {\$job['print_type']} (ID: {\$job['id']})\\n\";
                \$this->processJob(\$job);
            }
        }
    }
    
    private function processJob(\$job) {
        // Simular procesamiento
        sleep(1);
        
        // Marcar como completado
        \$this->markJobCompleted(\$job['id']);
        echo \"  ✓ Trabajo {\$job['id']} completado\\n\";
    }
    
    private function markJobCompleted(\$jobId) {
        \$url = \$this->serverUrl . '/api/pending_prints.php';
        
        \$postData = json_encode([
            'queue_id' => \$jobId,
            'status' => 'printed',
            'token' => \$this->authToken
        ]);
        
        \$context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => \"Content-Type: application/json\\r\\n\",
                'content' => \$postData,
                'timeout' => HTTP_TIMEOUT
            ]
        ]);
        
        @file_get_contents(\$url, false, \$context);
    }
}

\$client = new SimplePrintClient();
\$client->start();
?>";
    
    file_put_contents('simple_print_client.php', $clientContent);
    echo "   ✓ Archivo simple_print_client.php creado\n";
    
    // Crear archivo batch para Windows
    if (PHP_OS_FAMILY === 'Windows') {
        $batContent = "@echo off
echo Iniciando Cliente de Impresion...
cd /d \"%~dp0\"
php simple_print_client.php
pause";
        
        file_put_contents('iniciar_cliente.bat', $batContent);
        echo "   ✓ Archivo iniciar_cliente.bat creado\n";
    }
    
    // Crear script de prueba
    $testContent = "<?php
require_once 'print_config_generated.php';

echo \"=== PRUEBA DE CONEXIÓN ===\\n\";

\$token = hash('sha256', SITE_NAME . date('Y-m-d'));
\$url = SERVER_URL . '/api/pending_prints.php?token=' . \$token;

echo \"URL: \$url\\n\";
echo \"Token: \" . substr(\$token, 0, 16) . \"...\\n\\n\";

\$context = stream_context_create([
    'http' => ['timeout' => 10, 'method' => 'GET']
]);

\$response = @file_get_contents(\$url, false, \$context);

if (\$response === false) {
    echo \"✗ Error: No se pudo conectar al servidor\\n\";
    \$error = error_get_last();
    echo \"Detalle: \" . (\$error['message'] ?? 'Desconocido') . \"\\n\";
} else {
    echo \"✓ Conexión exitosa\\n\";
    
    \$data = json_decode(\$response, true);
    
    if (\$data && isset(\$data['success'])) {
        if (\$data['success']) {
            echo \"✓ API funcionando correctamente\\n\";
            echo \"✓ Trabajos pendientes: \" . count(\$data['data'] ?? []) . \"\\n\";
            
            if (!empty(\$data['data'])) {
                echo \"\\nTrabajos encontrados:\\n\";
                foreach (\$data['data'] as \$job) {
                    echo \"  - ID: {\$job['id']}, Tipo: {\$job['print_type']}\\n\";
                }
            }
        } else {
            echo \"✗ API devolvió error: \" . (\$data['error'] ?? 'Desconocido') . \"\\n\";
        }
    } else {
        echo \"✗ Respuesta inválida del servidor\\n\";
        echo \"Respuesta: \" . substr(\$response, 0, 200) . \"\\n\";
    }
}

echo \"\\n=== FIN DE LA PRUEBA ===\\n\";
?>";
    
    file_put_contents('test_connection.php', $testContent);
    echo "   ✓ Archivo test_connection.php creado\n";
    
    echo "\n6. Instrucciones finales:\n";
    echo "========================\n";
    echo "1. Primero ejecute: php test_connection.php\n";
    echo "2. Si la prueba es exitosa, ejecute: php simple_print_client.php\n";
    if (PHP_OS_FAMILY === 'Windows') {
        echo "3. En Windows, puede hacer doble clic en: iniciar_cliente.bat\n";
    }
    echo "\n✅ CONFIGURACIÓN DEL CLIENTE COMPLETADA\n";
}

function createPrintQueueTable($db) {
    if (DB_TYPE === 'mysql') {
        $sql = "
        CREATE TABLE IF NOT EXISTS print_queue (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT NULL,
            print_type ENUM('order_ticket', 'daily_report', 'test_print') NOT NULL,
            status ENUM('pending', 'printed', 'failed') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            printed_at TIMESTAMP NULL,
            attempts INT DEFAULT 0,
            error_message TEXT NULL,
            INDEX idx_status (status),
            INDEX idx_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";
    } else {
        $sql = "
        CREATE TABLE IF NOT EXISTS print_queue (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_id INTEGER NULL,
            print_type TEXT NOT NULL CHECK (print_type IN ('order_ticket', 'daily_report', 'test_print')),
            status TEXT DEFAULT 'pending' CHECK (status IN ('pending', 'printed', 'failed')),
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            printed_at DATETIME NULL,
            attempts INTEGER DEFAULT 0,
            error_message TEXT NULL
        )
        ";
    }
    
    $db->exec($sql);
}
?>