<?php
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

// Read JSON body
$body = file_get_contents('php://input');
$data = json_decode($body, true);
if (!$data) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'JSON inválido']);
    exit;
}

require_once __DIR__ . '/resultado-analisis.php';
require_once __DIR__ . '/../conexion.php';

// Check session and user
if (session_status() === PHP_SESSION_NONE) session_start();
$userId = $_SESSION['usuario']['id'] ?? null;
$userRole = $_SESSION['usuario']['rol'] ?? null;
if (!$userId) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autenticado. Inicie sesión para guardar el análisis.']);
    exit;
}

$allowedRoles = ['registrado', 'plus'];
if (!in_array($userRole, $allowedRoles, true)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acceso denegado. Solo usuarios registrados y Olive Plus pueden guardar análisis de suelo.']);
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT fecha FROM analisis WHERE id_usuario = :id_usuario ORDER BY fecha DESC LIMIT 1');
    $stmt->execute([':id_usuario' => $userId]);
    $row = $stmt->fetch();
    if ($row) {
        $ultimo = new DateTime($row['fecha']);
        $proximo = clone $ultimo;
        $proximo->modify('+3 months');
        $ahora = new DateTime();
        if ($proximo > $ahora) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'Ya existe un análisis guardado. Solo puedes guardar uno cada 3 meses.',
                'nextAllowedDate' => $proximo->format('Y-m-d'),
                'lastDate' => $ultimo->format('Y-m-d'),
            ]);
            exit;
        }
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al comprobar el último análisis.', 'error' => $e->getMessage()]);
    exit;
}

list($valid, $err) = validate_payload($data);
if (!$valid) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $err]);
    exit;
}

$tipo = determine_soil_type($data);

try {
    // Insert using the existing `tipo` column as requested
    $stmt = $pdo->prepare('INSERT INTO analisis (id_usuario, ph, nitrogeno, fosforo, potasio, materia_organica, humedad, textura, tipo) VALUES (:id_usuario, :ph, :nitrogeno, :fosforo, :potasio, :materia_organica, :humedad, :textura, :tipo)');
    $stmt->execute([
        ':id_usuario' => $userId,
        ':ph' => $data['ph'],
        ':nitrogeno' => $data['nitrogeno'],
        ':fosforo' => $data['fosforo'],
        ':potasio' => $data['potasio'],
        ':materia_organica' => $data['materia_organica'],
        ':humedad' => $data['humedad'],
        ':textura' => $data['textura'],
        ':tipo' => $tipo,
    ]);
    $insertedId = $pdo->lastInsertId();
    echo json_encode(['success' => true, 'message' => 'Análisis guardado', 'tipo' => $tipo, 'id' => $insertedId]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al guardar. Verifique el esquema de la tabla analisis (columnas esperadas id_usuario, tipo).', 'error' => $e->getMessage()]);
}
