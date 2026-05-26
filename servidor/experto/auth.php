<?php
require_once __DIR__ . '/../api/conexion.php';
require_once __DIR__ . '/../api/middleware/auth.php';

function require_expert_login()
{
    require_role(['experto']);
}

function experto_user()
{
    return current_user();
}

function experto_logout()
{
    logout_user();
}
