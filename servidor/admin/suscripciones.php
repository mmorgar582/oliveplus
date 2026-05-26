<?php
require_once __DIR__ . '/auth.php';
require_admin_login();

function formatearFechaVisible($valor)
{
    if ($valor === null || $valor === '' || $valor === '0000-00-00') {
        return 'Sin fecha';
    }

    $timestamp = strtotime((string) $valor);
    if ($timestamp === false) {
        return 'Sin fecha';
    }

    return date('d/m/Y', $timestamp);
}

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
                    <button type="button" id="viewRenewalsBtn" class="btn btn-secondary">Ver renovaciones</button>
                </div>

                <div class="modal fade" id="renewalsModal" tabindex="-1" aria-labelledby="renewalsModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-scrollable">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="renewalsModalLabel">Suscripciones activas</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                            </div>
                            <div class="modal-body" id="renewalsBody">
                                <p class="text-muted mb-0">Pulsa el botón para cargar las suscripciones activas.</p>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                            </div>
                        </div>
                    </div>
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
                                    <td><?= htmlspecialchars(formatearFechaVisible($suscripcion['fecha_inicio'] ?? null)) ?></td>
                                    <td><?= htmlspecialchars(formatearFechaVisible($suscripcion['fecha_fin'] ?? null)) ?></td>
                                    <td><?= $suscripcion['activa'] ? 'Sí' : 'No' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="/oliveplus/assets/js/admin/admin.js"></script>
    <script>
        function formatearFechaVisibleJs(valor) {
            if (!valor || valor === '0000-00-00') {
                return 'Sin fecha';
            }

            const fecha = new Date(String(valor).replace(' ', 'T'));
            if (Number.isNaN(fecha.getTime())) {
                return 'Sin fecha';
            }

            return fecha.toLocaleDateString('es-ES');
        }

        function escapeHtml(text) {
            if (text === null || text === undefined) {
                return '';
            }

            return String(text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        document.addEventListener('DOMContentLoaded', function () {
            const viewRenewalsBtn = document.getElementById('viewRenewalsBtn');
            const renewalsBody = document.getElementById('renewalsBody');

            if (!viewRenewalsBtn || !renewalsBody) {
                return;
            }

            viewRenewalsBtn.addEventListener('click', async function () {
                const modalEl = document.getElementById('renewalsModal');
                if (!modalEl) {
                    return;
                }

                const modal = new bootstrap.Modal(modalEl);
                renewalsBody.innerHTML = '<p class="text-muted mb-0">Cargando suscripciones activas...</p>';
                modal.show();

                try {
                    const response = await fetch('/oliveplus/servidor/api/suscripciones/activos-admin.php', {
                        credentials: 'include'
                    });

                    const data = await response.json();

                    if (!response.ok || !data.success) {
                        renewalsBody.innerHTML = '<div class="alert alert-danger mb-0">' + escapeHtml(data.message || 'Error al cargar las suscripciones activas.') + '</div>';
                        return;
                    }

                    const rows = Array.isArray(data.suscripciones) ? data.suscripciones : [];

                    if (!rows.length) {
                        renewalsBody.innerHTML = '<div class="alert alert-warning mb-0">No hay suscripciones activas en este momento.</div>';
                        return;
                    }

                    const listHtml = ['<div class="list-group">'];
                    rows.forEach(function (row) {
                        const fechaInicio = formatearFechaVisibleJs(row.fecha_inicio);
                        const fechaFin = formatearFechaVisibleJs(row.fecha_fin);
                        listHtml.push(`
                            <div class="list-group-item d-flex justify-content-between align-items-start gap-3">
                                <div>
                                    <strong>${escapeHtml(row.nombre)}</strong>
                                    <div class="text-muted small">${escapeHtml(row.email)}</div>
                                    <div class="small mt-2">ID usuario: ${escapeHtml(row.id_usuario)}</div>
                                </div>
                                <div class="text-end small text-muted">
                                    <div>Inicio: ${escapeHtml(fechaInicio)}</div>
                                    <div>Fin: ${escapeHtml(fechaFin)}</div>
                                </div>
                            </div>
                        `);
                    });
                    listHtml.push('</div>');
                    renewalsBody.innerHTML = listHtml.join('');
                } catch (error) {
                    console.error('Error cargando renovaciones:', error);
                    renewalsBody.innerHTML = '<div class="alert alert-danger mb-0">Error de comunicación al cargar las renovaciones.</div>';
                }
            });
        });
    </script>
</body>
</html>
