<?php
require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/site_access.php';

header('Content-Type: application/json');

Auth::requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['csrf_token']) || !Auth::validateCSRFToken($input['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Token CSRF inválido']);
    exit;
}

if (!isset($input['enabled'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Parámetro enabled requerido']);
    exit;
}

$enabled = filter_var($input['enabled'], FILTER_VALIDATE_BOOLEAN);

if (SiteAccess::setSiteStatus($enabled)) {
    echo json_encode([
        'success' => true,
        'message' => $enabled ? 'Sitio habilitado' : 'Sitio deshabilitado',
        'status' => SiteAccess::getSiteStatus()
    ]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Error al actualizar estado del sitio']);
}