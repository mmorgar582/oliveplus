<?php
// Inicia la sesion de PHP si no esta activa y devuelve info del usuario.
// Nota: soy junior, uso sesiones basicas aqui; revisar seguridad si se hace en produccion.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function current_user()
{
    return $_SESSION['usuario'] ?? null;
}

function app_base_path()
{
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $base = preg_replace('#/servidor(/.*)?$#', '', $script);
    return $base === '' ? '' : $base;
}

function require_auth()
{
    if (empty($_SESSION['usuario'])) {
        $base = app_base_path();
        header('Location: ' . ($base ?: '') . '/paginas/login.html');
        exit;
    }
}

function require_role(array $roles)
{
    require_auth();
    $rol = $_SESSION['usuario']['rol'] ?? '';
    if (!in_array($rol, $roles, true)) {
        $base = app_base_path();
        header('Location: ' . ($base ?: '') . '/paginas/login.html');
        exit;
    }
}

function logout_user()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
    $base = app_base_path();
    header('Location: ' . ($base ?: '') . '/paginas/index.html');
    exit;
}
?>