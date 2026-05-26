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
if (!$user) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acceso denegado. Debe iniciar sesión.']);
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT id, pregunta, respuesta, estado, fecha FROM consultas WHERE id_usuario = :id_usuario AND estado = :estado ORDER BY fecha DESC');
    $stmt->execute([
        ':id_usuario' => intval($user['id']),
        ':estado' => 'respondida',
    ]);
    $rows = $stmt->fetchAll();
    echo json_encode(['success' => true, 'respuestas' => $rows]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al recuperar respuestas.', 'error' => $e->getMessage()]);
}

?>
