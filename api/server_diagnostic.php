<?php
/**
 * Diagnóstico del servidor para Error 500
 * Archivo: server_diagnostic.php
 * 
 * SUBIR ESTE ARCHIVO A: /api/server_diagnostic.php
 * EJECUTAR: https://elreydelosbunuelos.com/api/server_diagnostic.php
 */

// Activar display de errores para debugging
ini_set('display_errors', 1);
ini_set('error_reporting', E_ALL);

echo "<h1>🔍 Diagnóstico del Servidor - Error 500</h1>";
echo "<pre>";

echo "=== DIAGNÓSTICO DEL ERROR 500 ===\n";
echo "Fecha: " . date('Y-m-d H:i:s') . "\n";
echo "Servidor: " . $_SERVER['HTTP_HOST'] . "\n";
echo "====================================\n\n";

// 1. Verificar PHP
echo "1. INFORMACIÓN DE PHP:\n";
echo "   Versión PHP: " . PHP_VERSION . "\n";
echo "   Sistema: " . PHP_OS . "\n";
echo "   Memory Limit: " . ini_get('memory_limit') . "\n";
echo "   Max Execution Time: " . ini_get('max_execution_time') . "\n";

// 2. Verificar extensiones requeridas
echo "\n2. EXTENSIONES PHP:\n";
$required = ['json', 'pdo', 'hash'];
foreach ($required as $ext) {
    echo "   " . ($ext) . ": " . (extension_loaded($ext) ? "✓ OK" : "✗ FALTA") . "\n";
}

// 3. Verificar archivos requeridos
echo "\n3. ARCHIVOS REQUERIDOS:\n";
$files = [
    '../config/config.php' => 'Configuración principal',
    '../includes/db.php' => 'Base de datos',
    './pending_prints.php' => 'API de trabajos pendientes'
];

foreach ($files as $file => $desc) {
    if (file_exists($file)) {
        echo "   ✓ $desc: EXISTE\n";
        $size = filesize($file);
        echo "     Tamaño: " . $size . " bytes\n";
        
        if ($size < 100) {
            echo "     ⚠ ARCHIVO MUY PEQUEÑO - Posible problema\n";
        }
    } else {
        echo "   ✗ $desc: NO EXISTE\n";
    }
}

// 4. Probar carga de configuración
echo "\n4. PROBANDO CONFIGURACIÓN:\n";
try {
    ob_start();
    require_once '../config/config.php';
    $configOutput = ob_get_contents();
    ob_end_clean();
    
    if (!empty($configOutput)) {
        echo "   ⚠ Config produce output: " . substr($configOutput, 0, 100) . "\n";
    } else {
        echo "   ✓ Config carga sin output\n";
    }
    
    // Verificar constantes importantes
    $constants = ['SITE_NAME', 'DB_TYPE', 'DB_HOST'];
    foreach ($constants as $const) {
        echo "   " . $const . ": " . (defined($const) ? "✓ " . constant($const) : "✗ NO DEFINIDO") . "\n";
    }
    
} catch (Exception $e) {
    echo "   ✗ ERROR EN CONFIG: " . $e->getMessage() . "\n";
} catch (Throwable $e) {
    echo "   ✗ ERROR FATAL EN CONFIG: " . $e->getMessage() . "\n";
}

// 5. Probar conexión a base de datos
echo "\n5. PROBANDO BASE DE DATOS:\n";
try {
    if (file_exists('../includes/db.php')) {
        ob_start();
        require_once '../includes/db.php';
        $dbOutput = ob_get_contents();
        ob_end_clean();
        
        if (!empty($dbOutput)) {
            echo "   ⚠ DB include produce output: " . substr($dbOutput, 0, 100) . "\n";
        }
        
        $db = getDB();
        echo "   ✓ Conexión DB: OK\n";
        
        // Verificar tabla print_queue
        if (defined('DB_TYPE') && DB_TYPE === 'mysql') {
            $stmt = $db->prepare("SHOW TABLES LIKE 'print_queue'");
        } else {
            $stmt = $db->prepare("SELECT name FROM sqlite_master WHERE type='table' AND name='print_queue'");
        }
        $stmt->execute();
        
        if ($stmt->fetch()) {
            echo "   ✓ Tabla print_queue: EXISTE\n";
        } else {
            echo "   ✗ Tabla print_queue: NO EXISTE\n";
        }
        
    } else {
        echo "   ✗ Archivo db.php no existe\n";
    }
    
} catch (Exception $e) {
    echo "   ✗ ERROR DB: " . $e->getMessage() . "\n";
} catch (Throwable $e) {
    echo "   ✗ ERROR FATAL DB: " . $e->getMessage() . "\n";
}

// 6. Simular llamada a pending_prints.php
echo "\n6. SIMULANDO PENDING_PRINTS.PHP:\n";
if (file_exists('./pending_prints.php')) {
    try {
        // Simular parámetros
        $_GET['token'] = hash('sha256', (defined('SITE_NAME') ? SITE_NAME : 'EL_REY_DE_LOS_BUNUELOS') . date('Y-m-d'));
        $_SERVER['REQUEST_METHOD'] = 'GET';
        
        echo "   Token simulado: " . substr($_GET['token'], 0, 16) . "...\n";
        
        // Capturar output y errores
        ob_start();
        $errorBefore = error_get_last();
        
        include './pending_prints.php';
        
        $output = ob_get_contents();
        ob_end_clean();
        
        $errorAfter = error_get_last();
        
        if ($errorAfter && $errorAfter !== $errorBefore) {
            echo "   ✗ ERROR EN PENDING_PRINTS: " . $errorAfter['message'] . "\n";
            echo "   Archivo: " . $errorAfter['file'] . ":" . $errorAfter['line'] . "\n";
        } else {
            echo "   ✓ Pending_prints ejecutó sin errores fatales\n";
        }
        
        echo "   Output length: " . strlen($output) . " bytes\n";
        
        if (strlen($output) > 0) {
            echo "   Output preview: " . substr($output, 0, 200) . "\n";
            
            // Verificar si es JSON válido
            $json = json_decode($output, true);
            if ($json !== null) {
                echo "   ✓ Output es JSON válido\n";
                if (isset($json['success'])) {
                    echo "   ✓ Estructura correcta (success: " . ($json['success'] ? 'true' : 'false') . ")\n";
                }
            } else {
                echo "   ✗ Output NO es JSON válido\n";
            }
        } else {
            echo "   ⚠ Sin output (posible problema)\n";
        }
        
    } catch (Exception $e) {
        echo "   ✗ EXCEPCIÓN: " . $e->getMessage() . "\n";
    } catch (Throwable $e) {
        echo "   ✗ ERROR FATAL: " . $e->getMessage() . "\n";
        echo "   Archivo: " . $e->getFile() . ":" . $e->getLine() . "\n";
    }
} else {
    echo "   ✗ pending_prints.php NO EXISTE\n";
}

// 7. Información del servidor web
echo "\n7. INFORMACIÓN DEL SERVIDOR WEB:\n";
echo "   Software: " . ($_SERVER['SERVER_SOFTWARE'] ?? 'Desconocido') . "\n";
echo "   Document Root: " . ($_SERVER['DOCUMENT_ROOT'] ?? 'Desconocido') . "\n";
echo "   Script Filename: " . (__FILE__) . "\n";

// 8. Verificar permisos
echo "\n8. VERIFICANDO PERMISOS:\n";
$checkFiles = ['../config/config.php', '../includes/db.php', './pending_prints.php'];
foreach ($checkFiles as $file) {
    if (file_exists($file)) {
        $perms = substr(sprintf('%o', fileperms($file)), -4);
        $readable = is_readable($file) ? "✓" : "✗";
        echo "   $file: $perms ($readable readable)\n";
    }
}

echo "\n=== RECOMENDACIONES ===\n";
echo "1. Revisa los errores específicos mostrados arriba\n";
echo "2. Verifica que todos los archivos existan\n";
echo "3. Asegúrate que la tabla print_queue existe\n";
echo "4. Contacta soporte del hosting si es necesario\n";

echo "\n=== FIN DEL DIAGNÓSTICO ===\n";
echo "Eliminar este archivo después de usar\n";

echo "</pre>";

// Botón para auto-eliminarse
if (isset($_POST['delete'])) {
    unlink(__FILE__);
    echo "<p style='color: green;'>✅ Archivo eliminado</p>";
    exit;
}

echo "<form method='post'>";
echo "<button type='submit' name='delete' style='background: red; color: white; padding: 10px; margin: 10px;'>🗑️ Eliminar este archivo</button>";
echo "</form>";
?>