<?php
require_once __DIR__ . '/auth.php';
require_expert_login();
$user = experto_user();

$plusConsultas = [];
$registradoConsultas = [];
try {
    $stmt = $pdo->prepare("SELECT c.id, c.pregunta, c.respuesta, c.estado, c.fecha, u.id AS usuario_id, u.nombre, u.email, s.fecha_fin AS sus_fecha_fin, s.activa AS sus_activa
        FROM consultas c
        JOIN usuarios u ON c.id_usuario = u.id
        LEFT JOIN suscripciones s ON s.id_usuario = u.id AND s.activa = 1
        WHERE u.rol = 'plus'
        ORDER BY c.fecha DESC");
    $stmt->execute();
    $plusConsultas = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT c.id, c.pregunta, c.respuesta, c.estado, c.fecha, u.id AS usuario_id, u.nombre, u.email, s.fecha_fin AS sus_fecha_fin, s.activa AS sus_activa
        FROM consultas c
        JOIN usuarios u ON c.id_usuario = u.id
        LEFT JOIN suscripciones s ON s.id_usuario = u.id AND s.activa = 1
        WHERE u.rol = 'registrado'
        ORDER BY c.fecha DESC");
    $stmt->execute();
    $registradoConsultas = $stmt->fetchAll();
} catch (PDOException $e) {
    // Ignore query errors in UI; they can be handled later.
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Experto Olive Plus | Panel de control</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link rel="stylesheet" href="/oliveplus/assets/css/admin/admin.css">
</head>
<body>
    <div class="admin-shell">
        <aside class="admin-sidebar">
            <div class="admin-sidebar-brand">
                <a href="/oliveplus/paginas/index.html" class="brand-link">
                    <img src="/oliveplus/src/logo/logoOlivePlus.png" alt="Olive Plus" class="sidebar-logo">
                </a>
            </div>
            <nav class="admin-nav">
                <a href="panel-de-control-experto.php" class="admin-nav-link active">Consultas</a>
            </nav>
        </aside>

        <div class="admin-main">
            <header class="admin-topbar">
                <div class="topbar-left">
                    <button type="button" class="topbar-toggle" data-sidebar-toggle aria-label="Abrir menú">
                        <span></span>
                        <span></span>
                        <span></span>
                    </button>
                    <div>
                        <p class="topbar-eyebrow">Panel de experto</p>
                        <h1 class="topbar-title">Gestión de consultas</h1>
                    </div>
                </div>
                <div class="topbar-actions">
                    <span class="topbar-welcome">Hola, <?= htmlspecialchars($user['nombre']) ?></span>
                    <button id="viewRenewalsBtn" class="btn btn-outline-primary me-2">Ver renovaciones</button>
                    <a href="../logout.php" class="btn btn-secondary">Cerrar sesión</a>
                </div>
            </header>

            <main class="admin-content">
                <section class="admin-panel-header mb-4">
                    <h2>Responde preguntas de usuarios</h2>
                    <p>Hazlo desde el mismo estilo administrativo, con acceso solo a ver y responder consultas.</p>
                </section>

                <section class="admin-card mb-4">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h3 class="mb-1">Consultas de usuarios Plus</h3>
                            <p class="text-muted mb-0">Estas consultas provienen de usuarios con suscripción Plus.</p>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover admin-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Usuario</th>
                                    <th>Email</th>
                                    <th>Suscripción</th>
                                    <th>Pregunta</th>
                                    <th>Estado</th>
                                    <th>Fecha</th>
                                    <th>Respuesta</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($plusConsultas)): ?>
                                    <tr><td colspan="9" class="text-center">No hay consultas de usuarios Plus.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($plusConsultas as $consulta): ?>
                                        <tr>
                                            <td><?= intval($consulta['id']) ?></td>
                                            <td><?= htmlspecialchars($consulta['nombre']) ?></td>
                                            <td><?= htmlspecialchars($consulta['email']) ?></td>
                                            <td>
                                                <?php if (!empty($consulta['sus_activa']) && $consulta['sus_activa'] == 1): ?>
                                                    <span class="badge bg-success">Activa hasta <?= htmlspecialchars($consulta['sus_fecha_fin']) ?></span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">No</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($consulta['pregunta']) ?></td>
                                            <td><?= htmlspecialchars($consulta['estado']) ?></td>
                                            <td><?= htmlspecialchars($consulta['fecha']) ?></td>
                                            <td><?= htmlspecialchars($consulta['respuesta'] ?? '') ?></td>
                                            <td>
                                                <?php if ($consulta['estado'] !== 'respondida'): ?>
                                                    <button type="button" class="btn btn-sm btn-primary btn-answer-consultation" data-id="<?= intval($consulta['id']) ?>" data-question="<?= htmlspecialchars($consulta['pregunta'], ENT_QUOTES) ?>">Responder</button>
                                                <?php else: ?>
                                                    <span class="badge bg-success">Respondida</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="admin-card mb-4">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h3 class="mb-1">Consultas de usuarios registrados</h3>
                            <p class="text-muted mb-0">Estas consultas provienen de usuarios registrados sin suscripción Plus.</p>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover admin-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Usuario</th>
                                    <th>Email</th>
                                    <th>Suscripción</th>
                                    <th>Pregunta</th>
                                    <th>Estado</th>
                                    <th>Fecha</th>
                                    <th>Respuesta</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($registradoConsultas)): ?>
                                    <tr><td colspan="9" class="text-center">No hay consultas de usuarios registrados.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($registradoConsultas as $consulta): ?>
                                        <tr>
                                            <td><?= intval($consulta['id']) ?></td>
                                            <td><?= htmlspecialchars($consulta['nombre']) ?></td>
                                            <td><?= htmlspecialchars($consulta['email']) ?></td>
                                            <td>
                                                <?php if (!empty($consulta['sus_activa']) && $consulta['sus_activa'] == 1): ?>
                                                    <span class="badge bg-success">Activa hasta <?= htmlspecialchars($consulta['sus_fecha_fin']) ?></span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">No</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($consulta['pregunta']) ?></td>
                                            <td><?= htmlspecialchars($consulta['estado']) ?></td>
                                            <td><?= htmlspecialchars($consulta['fecha']) ?></td>
                                            <td><?= htmlspecialchars($consulta['respuesta'] ?? '') ?></td>
                                            <td>
                                                <?php if ($consulta['estado'] !== 'respondida'): ?>
                                                    <button type="button" class="btn btn-sm btn-primary btn-answer-consultation" data-id="<?= intval($consulta['id']) ?>" data-question="<?= htmlspecialchars($consulta['pregunta'], ENT_QUOTES) ?>">Responder</button>
                                                <?php else: ?>
                                                    <span class="badge bg-success">Respondida</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <div class="modal fade" id="answerConsultationModal" tabindex="-1" aria-labelledby="answerConsultationModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="answerConsultationModalLabel">Responder consulta</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                            </div>
                            <div class="modal-body">
                                <div id="answerAlert" class="alert d-none" role="alert"></div>
                                <p><strong>Pregunta:</strong></p>
                                <p id="currentQuestionText" class="fw-semibold"></p>
                                <form id="answerConsultationForm">
                                    <input type="hidden" id="answerConsultationId">
                                    <div class="mb-3">
                                        <label for="answerText" class="form-label">Respuesta</label>
                                        <textarea id="answerText" class="form-control" rows="5" required></textarea>
                                    </div>
                                    <div class="d-flex justify-content-end gap-2">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                        <button type="submit" class="btn btn-primary">Enviar respuesta</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal renovaciones -->
                <div class="modal fade" id="renewalsModal" tabindex="-1" aria-labelledby="renewalsModalLabel" aria-hidden="true">
                  <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content">
                      <div class="modal-header">
                        <h5 class="modal-title" id="renewalsModalLabel">Suscripciones activas</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                      </div>
                      <div class="modal-body">
                        <div id="renewalsBody">Cargando...</div>
                      </div>
                      <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                      </div>
                    </div>
                  </div>
                </div>

            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="experto-dashboard.js"></script>
</body>
</html>
