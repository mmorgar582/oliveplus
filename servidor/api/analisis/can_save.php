<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$userId = $_SESSION['usuario']['id'] ?? null;
$userRole = $_SESSION['usuario']['rol'] ?? null;
if (!$userId) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autenticado.']);
    exit;
}

$allowedRoles = ['registrado', 'plus'];
if (!in_array($userRole, $allowedRoles, true)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No tienes permisos para guardar un análisis.']);
    exit;
}

require_once __DIR__ . '/../conexion.php';

try {
    $stmt = $pdo->prepare('SELECT fecha FROM analisis WHERE id_usuario = :id_usuario ORDER BY fecha DESC LIMIT 1');
    $stmt->execute([':id_usuario' => $userId]);
    $row = $stmt->fetch();

    if (!$row) {
        echo json_encode(['success' => true, 'allowed' => true]);
        exit;
    }

    $ultimo = new DateTime($row['fecha']);
    $proximo = clone $ultimo;
    $proximo->modify('+3 months');
    $ahora = new DateTime();

    if ($proximo > $ahora) {
        echo json_encode([
            'success' => true,
            'allowed' => false,
            'nextAllowedDate' => $proximo->format('Y-m-d'),
            'lastDate' => $ultimo->format('Y-m-d'),
        ]);
        exit;
    }

    echo json_encode(['success' => true, 'allowed' => true]);
    exit;
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al comprobar el cierre de análisis.', 'error' => $e->getMessage()]);
    exit;
}
