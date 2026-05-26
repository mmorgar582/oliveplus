<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../conexion.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$user = current_user();
if (!$user || ($user['rol'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acceso denegado. Solo administradores.']);
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT s.id, s.id_usuario, s.fecha_inicio, s.fecha_fin, s.activa, u.nombre, u.email FROM suscripciones s JOIN usuarios u ON s.id_usuario = u.id WHERE s.activa = 1 ORDER BY s.fecha_fin DESC');
    $stmt->execute();
    $rows = $stmt->fetchAll();
    echo json_encode(['success' => true, 'suscripciones' => $rows]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al recuperar suscripciones activas.', 'error' => $e->getMessage()]);
}
