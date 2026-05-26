<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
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
if (!$user || !in_array($user['rol'], ['registrado', 'plus'], true)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Solo usuarios registrados y Plus pueden enviar consultas.']);
    exit;
}

$body = file_get_contents('php://input');
$data = json_decode($body, true);
if (!$data || empty(trim($data['pregunta']))) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'La consulta no puede estar vacía.']);
    exit;
}

$pregunta = trim($data['pregunta']);

try {
    $stmt = $pdo->prepare('INSERT INTO consultas (id_usuario, pregunta, estado, fecha) VALUES (:id_usuario, :pregunta, :estado, NOW())');
    $stmt->execute([
        ':id_usuario' => $user['id'],
        ':pregunta' => $pregunta,
        ':estado' => 'pendiente',
    ]);
    $insertedId = $pdo->lastInsertId();
    echo json_encode(['success' => true, 'message' => 'Consulta enviada correctamente.', 'id' => $insertedId]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al enviar la consulta.', 'error' => $e->getMessage()]);
}
