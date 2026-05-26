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
if (!$user || $user['rol'] !== 'experto') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acceso denegado. Solo expertos pueden responder consultas.']);
    exit;
}

$body = file_get_contents('php://input');
$data = json_decode($body, true);
if (!$data || empty($data['id']) || !isset($data['respuesta'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Datos inválidos. Se requiere id y respuesta.']);
    exit;
}

$id = intval($data['id']);
$respuesta = trim($data['respuesta']);
if ($respuesta === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'La respuesta no puede estar vacía.']);
    exit;
}

try {
    $stmt = $pdo->prepare('UPDATE consultas SET respuesta = :respuesta, estado = :estado, id_experto = :id_experto WHERE id = :id');
    $stmt->execute([
        ':respuesta' => $respuesta,
        ':estado' => 'respondida',
        ':id_experto' => intval($user['id']),
        ':id' => $id,
    ]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Consulta no encontrada o ya procesada.']);
        exit;
    }

    echo json_encode(['success' => true, 'message' => 'Consulta respondida correctamente.']);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al guardar la respuesta.', 'error' => $e->getMessage()]);
}
