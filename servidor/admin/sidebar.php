<?php
$currentPage = basename($_SERVER['SCRIPT_NAME']);
function activeClass($page) {
    global $currentPage;
    return $currentPage === $page ? 'active' : '';
}
?>
<aside class="admin-sidebar" data-sidebar aria-hidden="true">
    <div class="admin-sidebar-brand">
        <a href="/oliveplus/paginas/index.html" class="brand-link">
            <img src="/oliveplus/src/logo/logoOlivePlus.png" alt="Olive Plus" class="sidebar-logo">
            
        </a>
    </div>

    <nav class="admin-nav">
        <a href="panel-de-control.php" class="admin-nav-link <?= activeClass('panel-de-control.php') ?>">
            <span>Dashboard</span>
        </a>
        <a href="usuarios.php" class="admin-nav-link <?= activeClass('usuarios.php') ?>">
            <span>Usuarios</span>
        </a>
        <a href="noticias.php" class="admin-nav-link <?= activeClass('noticias.php') ?>">
            <span>Noticias</span>
        </a>
        <a href="productos.php" class="admin-nav-link <?= activeClass('productos.php') ?>">
            <span>Productos</span>
        </a>
        <a href="suscripciones.php" class="admin-nav-link <?= activeClass('suscripciones.php') ?>">
            <span>Suscripciones</span>
        </a>
    </nav>
</aside>
