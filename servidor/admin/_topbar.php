<?php
$admin = admin_user();
?>
<header class="admin-topbar">
    <div class="topbar-left">
        <button type="button" class="topbar-toggle" data-sidebar-toggle aria-label="Abrir menú">
            <span></span>
            <span></span>
            <span></span>
        </button>
        <div>
            <p class="topbar-eyebrow">Panel de administración</p>
            <h1 class="topbar-title"><?= htmlspecialchars($pageTitle ?? 'Panel') ?></h1>
        </div>
    </div>

    <div class="topbar-actions">
        <span class="topbar-welcome">Hola, <?= htmlspecialchars($admin['nombre'] ?? 'Admin') ?></span>
        <a href="../logout.php" class="btn btn-logout">Cerrar sesión</a>
    </div>
</header>
