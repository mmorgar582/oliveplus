<?php
require_once __DIR__ . '/../api/conexion.php';
require_once __DIR__ . '/../api/middleware/auth.php';

function require_admin_login()
{
    require_role(['admin']);
}

function admin_user()
{
    return current_user();
}

function admin_logout()
{
    logout_user();
}
