<?php
// Inicia sesion en PHP y carga la conexion con la base de datos.
// Nota: soy junior, el control de accesos es basico aqui.
session_start();
require_once __DIR__ . '/../api/conexion.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        $stmt = $pdo->prepare('SELECT id, nombre, email, password, rol FROM usuarios WHERE email = :email AND rol = :rol LIMIT 1');
        $stmt->execute(['email' => $email, 'rol' => 'admin']);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['admin'] = [
                'id' => $user['id'],
                'nombre' => $user['nombre'],
                'email' => $user['email'],
                'rol' => $user['rol'],
            ];
            header('Location: panel-de-control.php');
            exit;
        }
    }

    $error = 'Correo o contraseña incorrectos. Comprueba tus datos e intenta de nuevo.';
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Olive Plus | Iniciar sesión</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link rel="stylesheet" href="/oliveplus/assets/css/admin/admin.css">
</head>
<body class="admin-login-page">
    <main class="admin-login-shell">
        <section class="admin-login-card shadow-soft">
            <div class="admin-login-brand">
                <img src="/oliveplus/src/logo/logoOlivePlus.png" alt="Olive Plus" class="admin-login-logo">
                <h1>Acceso Admin</h1>
                <p>Panel de administración de Olive Plus.</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="post" action="login.php" class="admin-login-form">
                <div class="form-group">
                    <label for="email">Correo electrónico</label>
                    <input type="email" id="email" name="email" class="form-control" required autofocus>
                </div>
                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary btn-login-submit">Entrar</button>
            </form>

            <p class="admin-login-help">Si aún no existe administrador, crea un usuario con rol <strong>admin</strong> en la tabla <code>usuarios</code>.</p>
        </section>
    </main>
</body>
</html>
