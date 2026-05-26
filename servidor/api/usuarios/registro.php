<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Manejar la solicitud preflight OPTIONS
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../conexion.php';

$input = json_decode(file_get_contents('php://input'), true);

$nombre   = trim($input['nombre'] ?? '');
$email    = trim($input['email'] ?? '');
$password = $input['password'] ?? '';

$errors = [];

if ($nombre === '') {
    $errors[] = 'El nombre es obligatorio.';
}
if ($email === '') {
    $errors[] = 'El email es obligatorio.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'El email no es válido.';
}
if ($password === '') {
    $errors[] = 'La contraseña es obligatoria.';
} elseif (strlen($password) < 8
    || !preg_match('/[A-Z]/', $password)
    || !preg_match('/[0-9]/', $password)
    || !preg_match('/[\W_]/', $password)
) {
    $errors[] = 'La contraseña debe tener al menos 8 caracteres, una mayúscula, un número y un símbolo.';
}

if (!empty($errors)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'errors' => $errors,
    ]);
    exit;
}

try {
    $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $email]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'message' => 'El email ya está registrado.',
        ]);
        exit;
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare('INSERT INTO usuarios (nombre, email, password, rol) VALUES (:nombre, :email, :password, :rol)');
    $stmt->execute([
        'nombre'   => $nombre,
        'email'    => $email,
        'password' => $passwordHash,
        'rol'      => 'registrado',
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Usuario registrado correctamente.',
        'usuario' => [
            'id' => $pdo->lastInsertId(),
            'nombre' => $nombre,
            'email' => $email,
            'rol' => 'registrado',
        ],
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error al registrar el usuario.',
        'error' => $e->getMessage(),
    ]);
}