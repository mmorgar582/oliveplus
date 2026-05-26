<?php
require_once __DIR__ . '/auth.php';
require_admin_login();

$pageTitle = 'Gestión de Noticias';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $uploadDir = __DIR__ . '/../uploads/noticias';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $imagePath = null;
    if (!empty($_FILES['imagen']['name'])) {
        $imageFile = $_FILES['imagen'];
        $extension = pathinfo($imageFile['name'], PATHINFO_EXTENSION);
        $filename = uniqid('noticia_', true) . '.' . strtolower($extension);
        $targetPath = $uploadDir . '/' . $filename;
        if (move_uploaded_file($imageFile['tmp_name'], $targetPath)) {
            $imagePath = 'uploads/noticias/' . $filename;
        }
    }

    if ($_POST['action'] === 'create_news') {
        $titulo = trim($_POST['titulo']);
        $contenido = trim($_POST['contenido']);
        $enlace = trim($_POST['enlace'] ?? '');
        $stmt = $pdo->prepare('INSERT INTO noticias (titulo, contenido, imagen, enlace) VALUES (?, ?, ?, ?)');
        $stmt->execute([$titulo, $contenido, $imagePath, $enlace]);
        echo json_encode(['success' => true, 'message' => 'Noticia creada correctamente']);
        exit;
    }

    if ($_POST['action'] === 'update_news') {
        $id = intval($_POST['news_id']);
        $titulo = trim($_POST['titulo']);
        $contenido = trim($_POST['contenido']);
        $enlace = trim($_POST['enlace'] ?? '');
        if ($imagePath !== null) {
            $stmt = $pdo->prepare('UPDATE noticias SET titulo = ?, contenido = ?, imagen = ?, enlace = ? WHERE id = ?');
            $stmt->execute([$titulo, $contenido, $imagePath, $enlace, $id]);
        } else {
            $stmt = $pdo->prepare('UPDATE noticias SET titulo = ?, contenido = ?, enlace = ? WHERE id = ?');
            $stmt->execute([$titulo, $contenido, $enlace, $id]);
        }

        echo json_encode(['success' => true, 'message' => 'Noticia actualizada correctamente']);
        exit;
    }

    if ($_POST['action'] === 'delete_news') {
        $id = intval($_POST['news_id']);
        $current = $pdo->prepare('SELECT imagen FROM noticias WHERE id = ?');
        $current->execute([$id]);
        $row = $current->fetch();
        if ($row && $row['imagen']) {
            $file = __DIR__ . '/../' . $row['imagen'];
            if (file_exists($file)) {
                unlink($file);
            }
        }
        $stmt = $pdo->prepare('DELETE FROM noticias WHERE id = ?');
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Noticia eliminada correctamente']);
        exit;
    }
}

$noticias = $pdo->query('SELECT id, titulo, contenido, fecha, imagen, enlace FROM noticias ORDER BY fecha DESC LIMIT 50')->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Olive Plus | Noticias</title>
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
                        <p class="section-eyebrow">Noticias</p>
                        <h2>Gestión de contenido editorial</h2>
                    </div>
                    <button type="button" class="btn btn-secondary" id="openCreateNews">Crear noticia</button>
                </div>

                <div class="admin-table-shell">
                    <table class="table table-hover admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Título</th>
                                <th>Fecha</th>
                                <th>Imagen</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($noticias as $noticia): ?>
                                <tr>
                                    <td><?= intval($noticia['id']) ?></td>
                                    <td><?= htmlspecialchars($noticia['titulo']) ?></td>
                                    <td><?= htmlspecialchars($noticia['fecha']) ?></td>
                                    <td><?= htmlspecialchars($noticia['imagen'] ? basename($noticia['imagen']) : 'Sin imagen') ?></td>
                                    <td>
                                        <a href="#" class="link-action btn-edit-news" data-noticia='<?= htmlspecialchars(json_encode($noticia), ENT_QUOTES, 'UTF-8') ?>'>Editar</a> · 
                                        <a href="#" class="link-action btn-delete-news" data-id="<?= intval($noticia['id']) ?>">Eliminar</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </main>
        </div>
    </div>

    <!-- Modal de edicion de noticia -->
    <div class="modal fade" id="editNewsModal" tabindex="-1" aria-labelledby="editNewsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editNewsModalLabel">Editar noticia</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="editNewsForm">
                        <input type="hidden" id="editNewsId" name="news_id">
                        <div class="mb-3">
                            <label for="editNewsTitle" class="form-label">Título</label>
                            <input type="text" class="form-control" id="editNewsTitle" name="titulo" required>
                        </div>
                        <div class="mb-3">
                            <label for="editNewsContent" class="form-label">Contenido</label>
                            <textarea class="form-control" id="editNewsContent" name="contenido" rows="5" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="editNewsLink" class="form-label">Enlace externo</label>
                            <input type="url" class="form-control" id="editNewsLink" name="enlace" placeholder="https://example.com/noticia" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Imagen</label>
                            <div class="d-flex gap-2 align-items-center">
                                <button type="button" class="btn btn-outline-secondary" id="editNewsImageButton">📷 Seleccionar imagen</button>
                                <span id="editNewsImageName" class="text-muted">Sin imagen seleccionada</span>
                            </div>
                            <input type="file" id="editNewsImage" name="imagen" accept="image/*" class="d-none">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="saveNews()">Guardar cambios</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de creacion de noticia -->
    <div class="modal fade" id="createNewsModal" tabindex="-1" aria-labelledby="createNewsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="createNewsModalLabel">Crear noticia</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="createNewsForm">
                        <div class="mb-3">
                            <label for="createNewsTitle" class="form-label">Título</label>
                            <input type="text" class="form-control" id="createNewsTitle" name="titulo" required>
                        </div>
                        <div class="mb-3">
                            <label for="createNewsContent" class="form-label">Contenido</label>
                            <textarea class="form-control" id="createNewsContent" name="contenido" rows="5" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="createNewsLink" class="form-label">Enlace externo</label>
                            <input type="url" class="form-control" id="createNewsLink" name="enlace" placeholder="https://example.com/noticia" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Imagen</label>
                            <div class="d-flex gap-2 align-items-center">
                                <button type="button" class="btn btn-outline-secondary" id="createNewsImageButton">📷 Seleccionar imagen</button>
                                <span id="createNewsImageName" class="text-muted">Sin imagen seleccionada</span>
                            </div>
                            <input type="file" id="createNewsImage" name="imagen" accept="image/*" class="d-none">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="createNews()">Crear noticia</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="/oliveplus/assets/js/admin/admin.js"></script>
    <script>
      document.addEventListener('DOMContentLoaded', function() {
        const editNewsModal = new bootstrap.Modal(document.getElementById('editNewsModal'));
        const createNewsModal = new bootstrap.Modal(document.getElementById('createNewsModal'));
        const adminActionModal = new bootstrap.Modal(document.getElementById('adminActionModal'));
        const adminActionModalTitle = document.getElementById('adminActionModalLabel');
        const adminActionModalBody = document.getElementById('adminActionModalMessage');
        const adminActionModalConfirm = document.getElementById('adminActionModalConfirm');
        const adminActionModalCancel = document.getElementById('adminActionModalCancel');

        document.getElementById('openCreateNews').addEventListener('click', function (e) {
            e.preventDefault();
            document.getElementById('createNewsForm').reset();
            document.getElementById('createNewsImageName').textContent = 'Sin imagen seleccionada';
            createNewsModal.show();
        });

        document.querySelectorAll('.btn-edit-news').forEach(btn => {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                const noticia = JSON.parse(this.dataset.noticia);
                openEditNewsModal(noticia);
            });
        });

        document.querySelectorAll('.btn-delete-news').forEach(btn => {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                deleteNews(this.dataset.id);
            });
        });

        document.getElementById('editNewsImageButton').addEventListener('click', function () {
            document.getElementById('editNewsImage').click();
        });
        document.getElementById('editNewsImage').addEventListener('change', function () {
            document.getElementById('editNewsImageName').textContent = this.files[0] ? this.files[0].name : 'Sin imagen seleccionada';
        });

        document.getElementById('createNewsImageButton').addEventListener('click', function () {
            document.getElementById('createNewsImage').click();
        });
        document.getElementById('createNewsImage').addEventListener('change', function () {
            document.getElementById('createNewsImageName').textContent = this.files[0] ? this.files[0].name : 'Sin imagen seleccionada';
        });

        function openEditNewsModal(noticia) {
            document.getElementById('editNewsId').value = noticia.id;
            document.getElementById('editNewsTitle').value = noticia.titulo;
            document.getElementById('editNewsContent').value = noticia.contenido || '';
            document.getElementById('editNewsLink').value = noticia.enlace || '';
            document.getElementById('editNewsImageName').textContent = noticia.imagen ? noticia.imagen.split('/').pop() : 'Sin imagen seleccionada';
            document.getElementById('editNewsImage').value = '';
            editNewsModal.show();
        }

        function saveNews() {
            const formData = new FormData(document.getElementById('editNewsForm'));
            formData.append('action', 'update_news');

            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    editNewsModal.hide();
                    location.reload();
                }
            })
            .catch(error => console.error('Error:', error));
        }

        function showAdminConfirm(message, onConfirm) {
            adminActionModalTitle.textContent = 'Confirmar acción';
            adminActionModalBody.textContent = message;
            adminActionModalConfirm.textContent = 'Confirmar';
            adminActionModalConfirm.classList.remove('d-none');
            adminActionModalCancel.classList.remove('d-none');
            adminActionModalConfirm.classList.remove('btn-danger');
            adminActionModalConfirm.classList.add('btn-primary');

            adminActionModalConfirm.addEventListener('click', function handler() {
                onConfirm();
                adminActionModalConfirm.removeEventListener('click', handler);
            }, { once: true });

            adminActionModal.show();
        }

        function showAdminNotification(message, type = 'success') {
            adminActionModalTitle.textContent = type === 'success' ? 'Operación exitosa' : 'Error';
            adminActionModalBody.innerHTML = `<div class="alert alert-${type} mb-0">${message}</div>`;
            adminActionModalConfirm.classList.add('d-none');
            adminActionModalCancel.classList.remove('d-none');
            adminActionModal.show();
        }

        function createNews() {
            const formData = new FormData(document.getElementById('createNewsForm'));
            formData.append('action', 'create_news');

            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    createNewsModal.hide();
                    showAdminNotification(data.message || 'Noticia creada con éxito.');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showAdminNotification(data.message || 'Error al crear la noticia.', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAdminNotification('Error de comunicación. Intenta nuevamente.', 'danger');
            });
        }

        function deleteNews(newsId) {
            showAdminConfirm('¿Desea eliminar esta noticia?', () => {
                const formData = new FormData();
                formData.append('action', 'delete_news');
                formData.append('news_id', newsId);

                fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAdminNotification(data.message || 'Noticia eliminada.');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showAdminNotification(data.message || 'Error al eliminar la noticia.', 'danger');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAdminNotification('Error de comunicación. Intenta nuevamente.', 'danger');
                });
            });
        }

        window.saveNews = saveNews;
        window.createNews = createNews;
      });
    </script>

    <div class="modal fade" id="adminActionModal" tabindex="-1" aria-labelledby="adminActionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="adminActionModalLabel">Confirmar acción</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body" id="adminActionModalMessage"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" id="adminActionModalCancel">Cerrar</button>
                    <button type="button" class="btn btn-primary" id="adminActionModalConfirm">Confirmar</button>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
