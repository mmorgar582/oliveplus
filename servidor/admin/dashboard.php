<?php
require_once __DIR__ . '/auth.php';
require_admin_login();

$pageTitle = 'Dashboard';

$countUsers = $pdo->query("SELECT COUNT(*) AS total FROM usuarios")->fetchColumn();
$countSubscribed = $pdo->query("SELECT COUNT(*) AS total FROM usuarios WHERE suscripcion_activa = 1")->fetchColumn();
$countExperts = $pdo->query("SELECT COUNT(*) AS total FROM usuarios WHERE rol = 'experto'")->fetchColumn();
$countAdmins = $pdo->query("SELECT COUNT(*) AS total FROM usuarios WHERE rol = 'admin'")->fetchColumn();
$countNews = $pdo->query("SELECT COUNT(*) AS total FROM noticias")->fetchColumn();
$countSubscriptions = $pdo->query("SELECT COUNT(*) AS total FROM suscripciones")->fetchColumn();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Olive Plus | Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link rel="stylesheet" href="/oliveplus/assets/css/admin/admin.css">
</head>
<body>
    <div class="admin-shell">
        <?php include __DIR__ . '/sidebar.php'; ?>
        <div class="admin-main">
            <?php include __DIR__ . '/topbar.php'; ?>
            <main class="admin-content">
                <div class="dashboard-welcome">
                    <div class="dashboard-header">
                        <div>
                            <p class="section-eyebrow">Bienvenido al panel</p>
                            <h2>Gestión centralizada de Olive Plus</h2>
                            <p class="section-description">Revisa el estado del sistema, accede a módulos de gestión y prepara el próximo nivel de administración.</p>
                        </div>
                        <a href="usuarios.php" class="btn btn-primary">Ver usuarios</a>
                    </div>
                </div>

                <div class="dashboard-grid">
                    <article class="admin-card">
                        <h3>Usuarios registrados</h3>
                        <p class="admin-stat"><?= intval($countUsers) ?></p>
                        <p class="admin-card-text">Total de registros en la plataforma.</p>
                    </article>
                    <article class="admin-card">
                        <h3>Suscripciones activas</h3>
                        <p class="admin-stat"><?= intval($countSubscribed) ?></p>
                        <p class="admin-card-text">Usuarios con plan Olive Plus activo.</p>
                    </article>
                    <article class="admin-card">
                        <h3>Expertos</h3>
                        <p class="admin-stat"><?= intval($countExperts) ?></p>
                        <p class="admin-card-text">Perfiles aprobados para responder consultas.</p>
                    </article>
                    <article class="admin-card">
                        <h3>Administradores</h3>
                        <p class="admin-stat"><?= intval($countAdmins) ?></p>
                        <p class="admin-card-text">Usuarios con acceso al panel administrativo.</p>
                    </article>
                    <article class="admin-card">
                        <h3>Noticias</h3>
                        <p class="admin-stat"><?= intval($countNews) ?></p>
                        <p class="admin-card-text">Artículos publicados en el portal.</p>
                    </article>
                    <article class="admin-card">
                        <h3>Suscripciones</h3>
                        <p class="admin-stat"><?= intval($countSubscriptions) ?></p>
                        <p class="admin-card-text">Entradas de suscripción almacenadas.</p>
                    </article>
                </div>

                <section class="admin-section admin-section--notice">
                    <h3>Preparado para CRUD</h3>
                    <p>La arquitectura está pensada para añadir editores, formularios y paneles de gestión progresivos sin rediseñar la estética actual.</p>
                </section>
            </main>
        </div>
    </div>
    <script src="/oliveplus/assets/js/admin/admin.js"></script>
</body>
</html>
