<?php
/**
 * Debug file to test receipt functionality
 * Archivo: api/debug_receipt.php 
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json');

function debugResponse($data) {
    echo json_encode($data);
    exit;
}

try {
    // Check if files exist
    $files = [
        '../config/config.php',
        '../includes/auth.php', 
        '../includes/db.php',
        '../includes/helpers.php'
    ];
    
    $fileStatus = [];
    foreach ($files as $file) {
        $fileStatus[$file] = file_exists($file) ? 'EXISTS' : 'NOT FOUND';
    }
    
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        debugResponse([
            'success' => false,
            'debug' => 'This is a debug endpoint',
            'method' => $_SERVER['REQUEST_METHOD'],
            'files' => $fileStatus,
            'error' => 'Use POST method with order_id parameter'
        ]);
    }
    
    // Include files that exist
    foreach ($files as $file) {
        if (file_exists($file)) {
            require_once $file;
        }
    }
    
    // Check if Auth class exists
    $authExists = class_exists('Auth');
    
    // Get POST data
    $input = json_decode(file_get_contents('php://input'), true);
    
    debugResponse([
        'success' => true,
        'debug' => 'Debug info',
        'files' => $fileStatus,
        'auth_class_exists' => $authExists,
        'input_data' => $input,
        'request_method' => $_SERVER['REQUEST_METHOD'],
        'php_version' => PHP_VERSION
    ]);
    
} catch (Exception $e) {
    debugResponse([
        'success' => false,
        'error' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'debug' => 'Exception caught'
    ]);
} catch (Throwable $e) {
    debugResponse([
        'success' => false,
        'error' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'debug' => 'Throwable caught'
    ]);
}