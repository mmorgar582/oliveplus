<?php
require_once __DIR__ . '/auth.php';
require_admin_login();

$pageTitle = 'Gestión de Usuarios';

function sendJsonError($message, $code = 400)
{
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

function normalizeRole($rol)
{
    $rol = trim($rol);
    if ($rol === 'usuario') {
        return 'registrado';
    }
    return $rol;
}

function isValidEmail($email)
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function isValidPassword($password)
{
    return strlen($password) >= 8
        && preg_match('/[A-Z]/', $password)
        && preg_match('/[0-9]/', $password)
        && preg_match('/[\W_]/', $password);
}

function normalizeSubscriptionFlag($rol)
{
    return $rol === 'plus' ? 1 : 0;
}

function emailExists($pdo, $email, $excludeUserId = null)
{
    $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $email]);
    $row = $stmt->fetch();
    if (!$row) {
        return false;
    }
    return $excludeUserId === null || intval($row['id']) !== intval($excludeUserId);
}

// Procesar actualizacion de usuario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    $action = $_POST['action'] ?? '';
    if ($action === '') {
        sendJsonError('Acción inválida.');
    }

    $allowedRoles = ['registrado', 'plus', 'experto', 'admin'];

    if ($action === 'update_user') {
        $userId = intval($_POST['user_id']);
        if ($userId <= 0) {
            sendJsonError('Usuario inválido.');
        }

        $nombre = trim($_POST['nombre'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $rol = normalizeRole($_POST['rol'] ?? '');

        if ($nombre === '') {
            sendJsonError('El nombre es obligatorio.');
        }
        if ($email === '' || !isValidEmail($email)) {
            sendJsonError('El email no es válido.');
        }
        if (!in_array($rol, $allowedRoles, true)) {
            sendJsonError('Rol inválido.');
        }
        if (emailExists($pdo, $email, $userId)) {
            sendJsonError('El email ya está registrado en otra cuenta.', 409);
        }

        $suscripcion = normalizeSubscriptionFlag($rol);

        $stmt = $pdo->prepare('UPDATE usuarios SET nombre = ?, email = ?, rol = ?, suscripcion_activa = ? WHERE id = ?');
        $stmt->execute([$nombre, $email, $rol, $suscripcion, $userId]);

        echo json_encode(['success' => true, 'message' => 'Usuario actualizado correctamente']);
        exit;
    }

    if ($action === 'add_user') {
        $nombre = trim($_POST['nombre'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $rol = normalizeRole($_POST['rol'] ?? '');

        if ($nombre === '') {
            sendJsonError('El nombre es obligatorio.');
        }
        if ($email === '' || !isValidEmail($email)) {
            sendJsonError('El email no es válido.');
        }
        if ($password === '' || !isValidPassword($password)) {
            sendJsonError('La contraseña debe tener al menos 8 caracteres, una mayúscula, un número y un símbolo.');
        }
        if (!in_array($rol, $allowedRoles, true)) {
            sendJsonError('Rol inválido.');
        }
        if (emailExists($pdo, $email)) {
            sendJsonError('El email ya está registrado.', 409);
        }

        $suscripcion = normalizeSubscriptionFlag($rol);
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare('INSERT INTO usuarios (nombre, email, password, rol, suscripcion_activa) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$nombre, $email, $hashedPassword, $rol, $suscripcion]);

        echo json_encode(['success' => true, 'message' => 'Usuario creado correctamente']);
        exit;
    }

    if ($action === 'delete_user') {
        $userId = intval($_POST['user_id'] ?? 0);
        if ($userId <= 0) {
            sendJsonError('Usuario inválido.');
        }

        if ($userId === $_SESSION['usuario']['id']) {
            sendJsonError('No puedes eliminar tu propia cuenta.', 403);
        }

        $stmt = $pdo->prepare('SELECT rol FROM usuarios WHERE id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $usuario = $stmt->fetch();
        if (!$usuario) {
            sendJsonError('Usuario no encontrado.', 404);
        }

        if ($usuario['rol'] === 'admin') {
            $countStmt = $pdo->prepare('SELECT COUNT(*) AS total FROM usuarios WHERE rol = ? AND id <> ?');
            $countStmt->execute(['admin', $userId]);
            $countAdmin = intval($countStmt->fetchColumn());
            if ($countAdmin === 0) {
                sendJsonError('No se puede eliminar al último administrador.', 403);
            }
        }

        $stmt = $pdo->prepare('DELETE FROM usuarios WHERE id = ?');
        $stmt->execute([$userId]);

        echo json_encode(['success' => true, 'message' => 'Usuario eliminado correctamente']);
        exit;
    }

    sendJsonError('Acción inválida.');
}

$usuarios = $pdo->query('SELECT id, nombre, email, rol, suscripcion_activa, fecha_registro FROM usuarios ORDER BY fecha_registro DESC LIMIT 100')->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Olive Plus | Usuarios</title>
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
                        <p class="section-eyebrow">Usuarios</p>
                        <h2>Lista de cuentas registradas</h2>
                    </div>
                    <button type="button" class="btn btn-secondary" id="openAddUser">Agregar usuario</button>
                </div>

                <div class="admin-table-shell">
                    <table class="table table-hover admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Correo</th>
                                <th>Rol</th>
                                <th>Suscripción</th>
                                <th>Registrado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($usuarios as $usuario): ?>
                                <tr>
                                    <td><?= intval($usuario['id']) ?></td>
                                    <td><?= htmlspecialchars($usuario['nombre']) ?></td>
                                    <td><?= htmlspecialchars($usuario['email']) ?></td>
                                    <td><?= htmlspecialchars($usuario['rol']) ?></td>
                                    <td><?= $usuario['suscripcion_activa'] ? 'Activa' : 'Inactiva' ?></td>
                                    <td><?= htmlspecialchars($usuario['fecha_registro']) ?></td>
                                    <td>
                                        <a href="#" class="link-action btn-edit" data-usuario='<?= json_encode($usuario) ?>'>Editar</a> · 
                                        <a href="#" class="link-action btn-delete" data-id="<?= intval($usuario['id']) ?>">Eliminar</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </main>
        </div>
    </div>

    <!-- Modal de edicion -->
    <div class="modal fade" id="editUserModal" tabindex="-1" aria-labelledby="editUserModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editUserModalLabel">Editar Usuario</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="editUserForm">
                        <input type="hidden" id="userId" name="user_id">
                        <div class="mb-3">
                            <label for="userName" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="userName" name="nombre" required>
                        </div>
                        <div class="mb-3">
                            <label for="userEmail" class="form-label">Email</label>
                            <input type="email" class="form-control" id="userEmail" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="editUserRole" class="form-label">Rol</label>
                            <select class="form-select" id="editUserRole" name="rol" required>
                                <option value="registrado">Usuario</option>
                                <option value="plus">Plus</option>
                                <option value="experto">Experto</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="editUserSubscription" name="suscripcion">
                            <label class="form-check-label" for="editUserSubscription">
                                Suscripción activa
                            </label>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="saveUser()">Guardar cambios</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de nuevo usuario -->
    <div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addUserModalLabel">Agregar Usuario</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="addUserForm">
                        <div class="mb-3">
                            <label for="addUserName" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="addUserName" name="nombre" required>
                        </div>
                        <div class="mb-3">
                            <label for="addUserEmail" class="form-label">Email</label>
                            <input type="email" class="form-control" id="addUserEmail" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="addUserPassword" class="form-label">Contraseña</label>
                            <input type="password" class="form-control" id="addUserPassword" name="password" required>
                        </div>
                        <div class="mb-3">
                            <label for="addUserRole" class="form-label">Rol</label>
                            <select class="form-select" id="addUserRole" name="rol" required>
                                <option value="registrado">Usuario</option>
                                <option value="plus">Plus</option>
                                <option value="experto">Experto</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="addUserSubscription" name="suscripcion">
                            <label class="form-check-label" for="addUserSubscription">
                                Suscripción activa
                            </label>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="saveNewUser()">Crear usuario</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="/oliveplus/assets/js/admin/admin.js"></script>
    <script>
      document.addEventListener('DOMContentLoaded', function() {
        const editUserModal = new bootstrap.Modal(document.getElementById('editUserModal'));
        const addUserModal = new bootstrap.Modal(document.getElementById('addUserModal'));
        const adminActionModal = new bootstrap.Modal(document.getElementById('adminActionModal'));
        const adminActionModalTitle = document.getElementById('adminActionModalLabel');
        const adminActionModalBody = document.getElementById('adminActionModalMessage');
        const adminActionModalConfirm = document.getElementById('adminActionModalConfirm');
        const adminActionModalCancel = document.getElementById('adminActionModalCancel');

        document.querySelectorAll('.btn-edit').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const usuario = JSON.parse(this.dataset.usuario);
                openEditModal(usuario);
            });
        });

        document.querySelectorAll('.btn-delete').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                deleteUser(this.dataset.id);
            });
        });

        document.getElementById('openAddUser').addEventListener('click', function(e) {
            e.preventDefault();
            openAddModal();
        });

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

        function openEditModal(usuario) {
            document.getElementById('userId').value = usuario.id;
            document.getElementById('userName').value = usuario.nombre;
            document.getElementById('userEmail').value = usuario.email;
            document.getElementById('editUserRole').value = usuario.rol;
            document.getElementById('editUserSubscription').checked = usuario.suscripcion_activa === 1;
            editUserModal.show();
        }

        function openAddModal() {
            document.getElementById('addUserForm').reset();
            addUserModal.show();
        }

        function saveUser() {
            const formData = new FormData(document.getElementById('editUserForm'));
            formData.append('action', 'update_user');

            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    editUserModal.hide();
                    showAdminNotification(data.message || 'Usuario actualizado.');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showAdminNotification(data.message || 'Error al actualizar el usuario.', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAdminNotification('Error de comunicación. Inténtalo de nuevo.', 'danger');
            });
        }

        function saveNewUser() {
            const formData = new FormData(document.getElementById('addUserForm'));
            formData.append('action', 'add_user');

            fetch(window.location.href, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    addUserModal.hide();
                    showAdminNotification(data.message || 'Usuario agregado.');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showAdminNotification(data.message || 'Error al agregar el usuario.', 'danger');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAdminNotification('Error de comunicación. Inténtalo de nuevo.', 'danger');
            });
        }

        function deleteUser(userId) {
            showAdminConfirm('¿Está seguro de que desea eliminar este usuario?', () => {
                const formData = new FormData();
                formData.append('action', 'delete_user');
                formData.append('user_id', userId);

                fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAdminNotification(data.message || 'Usuario eliminado.');
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        showAdminNotification(data.message || 'Error al eliminar el usuario.', 'danger');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAdminNotification('Error de comunicación. Inténtalo de nuevo.', 'danger');
                });
            });
        }

        window.saveUser = saveUser;
        window.saveNewUser = saveNewUser;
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
