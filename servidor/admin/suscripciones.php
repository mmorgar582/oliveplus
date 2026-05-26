<?php
require_once __DIR__ . '/auth.php';
require_admin_login();

$pageTitle = 'Gestión de Suscripciones';
$suscripciones = $pdo->query('SELECT s.id, u.nombre, u.email, s.fecha_inicio, s.fecha_fin, s.activa FROM suscripciones s LEFT JOIN usuarios u ON u.id = s.id_usuario ORDER BY s.fecha_inicio DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Olive Plus | Suscripciones</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link rel="stylesheet" href="/oliveplus/assets/css/admin/admin.css">
</head>
<body>
    <div class="admin-shell">
        <?php include __DIR__ . '/sidebar.php'; ?>
        <div class="admin-main">
            <?php include __DIR__ . '/topbar.php'; ?>
            <main class="admin-content">
                <div class="admin-panel-header">
                    <div>
                        <p class="section-eyebrow">Suscripciones</p>
                        <h2>Estado y control de planes</h2>
                    </div>
                    <a href="#" class="btn btn-secondary">Ver renovaciones</a>
                </div>

                <div class="admin-table-shell">
                    <table class="table table-hover admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Usuario</th>
                                <th>Correo</th>
                                <th>Inicio</th>
                                <th>Fin</th>
                                <th>Activa</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($suscripciones as $suscripcion): ?>
                                <tr>
                                    <td><?= intval($suscripcion['id']) ?></td>
                                    <td><?= htmlspecialchars($suscripcion['nombre'] ?? 'Sin usuario') ?></td>
                                    <td><?= htmlspecialchars($suscripcion['email'] ?? 'Sin correo') ?></td>
                                    <td><?= htmlspecialchars($suscripcion['fecha_inicio']) ?></td>
                                    <td><?= htmlspecialchars($suscripcion['fecha_fin']) ?></td>
                                    <td><?= $suscripcion['activa'] ? 'Sí' : 'No' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </main>
        </div>
    </div>
    <script src="/oliveplus/assets/js/admin/admin.js"></script>
</body>
</html>
