<?php


ini_set('display_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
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
if (!$user) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Debes iniciar sesión para activar la suscripción.']);
    exit;
}

// Los usuarios pueden suscribirse. La logica de rol se aplicara despues.
$userRole = $user['rol'] ?? 'registrado';

$body = file_get_contents('php://input');
$data = json_decode($body, true);
if (!$data) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Solicitud inválida.']);
    exit;
}

$requiredFields = ['nombre_completo', 'direccion', 'provincia', 'codigo_postal', 'telefono', 'tarjeta', 'expiracion', 'cvv', 'accept'];
foreach ($requiredFields as $field) {
    if (!isset($data[$field]) || trim((string)$data[$field]) === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'El campo ' . $field . ' es obligatorio.']);
        exit;
    }
}

if ((bool)$data['accept'] !== true && $data['accept'] !== 'true') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Debes aceptar la simulación académica.']);
    exit;
}

$codigoPostal = trim($data['codigo_postal']);
if (!preg_match('/^\d{4,5}$/', $codigoPostal)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Código postal inválido.']);
    exit;
}

$telefono = trim(preg_replace('/\s+/', '', $data['telefono']));
if (!preg_match('/^\+?[0-9]{7,15}$/', $telefono)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Teléfono inválido.']);
    exit;
}

$tarjeta = trim(str_replace(' ', '', $data['tarjeta']));
if (!preg_match('/^\d{13,19}$/', $tarjeta)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Número de tarjeta inválido.']);
    exit;
}

$expiracion = trim($data['expiracion']);
if (!preg_match('/^\d{2}\/\d{2}$/', $expiracion)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Fecha de expiración inválida. Usa el formato MM/AA.']);
    exit;
}

list($mes, $anio) = explode('/', $expiracion);
$mes = intval($mes);
$anio = intval($anio);
if ($mes < 1 || $mes > 12) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Mes de expiración inválido.']);
    exit;
}

$currentYear = intval(date('y'));
$currentMonth = intval(date('n'));
if ($anio < $currentYear || ($anio === $currentYear && $mes < $currentMonth)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'La tarjeta ya ha caducado.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Si el usuario es admin o experto, verificar si ya tiene una suscripcion activa
    // que expire dentro de los proximos 3 meses. En ese caso, no permitir crear otra.
    if ($userRole === 'admin' || $userRole === 'experto') {
        $check = $pdo->prepare('SELECT COUNT(*) AS cnt FROM suscripciones WHERE id_usuario = :id AND activa = 1 AND fecha_fin BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 MONTH)');
        $check->execute([':id' => $user['id']]);
        $cnt = (int)$check->fetchColumn();
        if ($cnt > 0) {
            $pdo->rollBack();
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'No puedes crear otra suscripción: ya tienes una suscripción activa que expira dentro de los próximos 3 meses.']);
            exit;
        }
    }

    $stmt = $pdo->prepare('INSERT INTO suscripciones (id_usuario, fecha_inicio, fecha_fin, activa, direccion, provincia, codigo_postal, telefono) VALUES (:id_usuario, :fecha_inicio, :fecha_fin, :activa, :direccion, :provincia, :codigo_postal, :telefono)');
    $fechaInicio = date('Y-m-d');
    $fechaFin = date('Y-m-d', strtotime('+3 months'));
    $stmt->execute([
        ':id_usuario' => $user['id'],
        ':fecha_inicio' => $fechaInicio,
        ':fecha_fin' => $fechaFin,
        ':activa' => 1,
        ':direccion' => trim($data['direccion']),
        ':provincia' => trim($data['provincia']),
        ':codigo_postal' => $codigoPostal,
        ':telefono' => $telefono,
    ]);

    // Logica de rol diferenciada
    $newRole = $userRole;
    if ($userRole === 'registrado') {
        // Si es registrado, cambia a plus
        $newRole = 'plus';
    }
    // Si es admin o experto, mantiene su rol

    $update = $pdo->prepare('UPDATE usuarios SET rol = :rol, suscripcion_activa = 1 WHERE id = :id');
    $update->execute([':rol' => $newRole, ':id' => $user['id']]);

    $_SESSION['usuario']['rol'] = $newRole;
    $_SESSION['usuario']['suscripcion_activa'] = 1;

    $pdo->commit();

    $response = [
        'success' => true,
        'message' => 'Suscripción premium activada correctamente.',
        'user_rol' => $newRole,
        'rol_changed' => ($userRole === 'registrado')
    ];

    echo json_encode($response);
} catch (PDOException $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error al guardar la suscripción.', 'error' => $e->getMessage()]);
}
