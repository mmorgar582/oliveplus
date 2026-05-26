<?php
require_once __DIR__ . '/auth.php';
require_admin_login();

$pageTitle = 'Gestión de Productos';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $uploadDir = __DIR__ . '/../uploads/productos';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $imagePath = null;
    if (!empty($_FILES['imagen']['name'])) {
        $imageFile = $_FILES['imagen'];
        $extension = pathinfo($imageFile['name'], PATHINFO_EXTENSION);
        $filename = uniqid('producto_', true) . '.' . strtolower($extension);
        $targetPath = $uploadDir . '/' . $filename;
        if (move_uploaded_file($imageFile['tmp_name'], $targetPath)) {
            $imagePath = '/servidor/uploads/productos/' . $filename;
        }
    }

    $allowedCategories = ['arcilloso', 'arenoso', 'calizo'];

    if ($_POST['action'] === 'create_product') {
        $nombre = trim($_POST['nombre']);
        $descripcion = trim($_POST['descripcion']);
        $enlace_externo = trim($_POST['enlace_externo']);
        $categoria = trim($_POST['categoria']);
        $marca = trim($_POST['marca']);

        if (!in_array($categoria, $allowedCategories, true)) {
            echo json_encode(['success' => false, 'message' => 'Categoría no válida. Usa arcilloso, arenoso o calizo.']);
            exit;
        }
        
        $stmt = $pdo->prepare('INSERT INTO productos_recomendados (nombre, descripcion, imagen, enlace_externo, categoria, marca) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$nombre, $descripcion, $imagePath, $enlace_externo, $categoria, $marca]);
        echo json_encode(['success' => true, 'message' => 'Producto creado correctamente']);
        exit;
    }

    if ($_POST['action'] === 'update_product') {
        $id = intval($_POST['product_id']);
        $nombre = trim($_POST['nombre']);
        $descripcion = trim($_POST['descripcion']);
        $enlace_externo = trim($_POST['enlace_externo']);
        $categoria = trim($_POST['categoria']);
        $marca = trim($_POST['marca']);

        if (!in_array($categoria, $allowedCategories, true)) {
            echo json_encode(['success' => false, 'message' => 'Categoría no válida. Usa arcilloso, arenoso o calizo.']);
            exit;
        }
        
        if ($imagePath !== null) {
            $stmt = $pdo->prepare('UPDATE productos_recomendados SET nombre = ?, descripcion = ?, imagen = ?, enlace_externo = ?, categoria = ?, marca = ? WHERE id = ?');
            $stmt->execute([$nombre, $descripcion, $imagePath, $enlace_externo, $categoria, $marca, $id]);
        } else {
            $stmt = $pdo->prepare('UPDATE productos_recomendados SET nombre = ?, descripcion = ?, enlace_externo = ?, categoria = ?, marca = ? WHERE id = ?');
            $stmt->execute([$nombre, $descripcion, $enlace_externo, $categoria, $marca, $id]);
        }

        echo json_encode(['success' => true, 'message' => 'Producto actualizado correctamente']);
        exit;
    }

    if ($_POST['action'] === 'delete_product') {
        $id = intval($_POST['product_id']);
        $current = $pdo->prepare('SELECT imagen FROM productos_recomendados WHERE id = ?');
        $current->execute([$id]);
        $row = $current->fetch();
        if ($row && $row['imagen']) {
            $file = __DIR__ . '/../' . $row['imagen'];
            if (file_exists($file)) {
                unlink($file);
            }
        }
        $stmt = $pdo->prepare('DELETE FROM productos_recomendados WHERE id = ?');
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Producto eliminado correctamente']);
        exit;
    }
}

$productos = [];
$tableExists = $pdo->query("SHOW TABLES LIKE 'productos_recomendados'")->fetch();
if ($tableExists) {
    $productos = $pdo->query('SELECT id, nombre, descripcion, imagen, enlace_externo, categoria, marca FROM productos_recomendados ORDER BY id DESC LIMIT 50')->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Olive Plus | Productos</title>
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
                        <p class="section-eyebrow">Productos recomendados</p>
                        <h2>Gestión de catálogo</h2>
                    </div>
                    <button type="button" class="btn btn-secondary" id="openCreateProduct">Crear producto</button>
                </div>

                <div class="admin-table-shell">
                    <table class="table table-hover admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Categoría</th>
                                <th>Marca</th>
                                <th>Imagen</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($productos as $producto): ?>
                                <tr>
                                    <td><?= intval($producto['id']) ?></td>
                                    <td><?= htmlspecialchars($producto['nombre']) ?></td>
                                    <td><?= htmlspecialchars($producto['categoria'] ?: '-') ?></td>
                                    <td><?= htmlspecialchars($producto['marca'] ?: '-') ?></td>
                                    <td><?= htmlspecialchars($producto['imagen'] ? basename($producto['imagen']) : 'Sin imagen') ?></td>
                                    <td>
                                        <a href="#" class="link-action btn-edit-product" data-producto='<?= htmlspecialchars(json_encode($producto), ENT_QUOTES, 'UTF-8') ?>'>Editar</a> · 
                                        <a href="#" class="link-action btn-delete-product" data-id="<?= intval($producto['id']) ?>">Eliminar</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </main>
        </div>
    </div>

    <!-- Modal de edicion de producto -->
    <div class="modal fade" id="editProductModal" tabindex="-1" aria-labelledby="editProductModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editProductModalLabel">Editar producto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="editProductForm">
                        <input type="hidden" id="editProductId" name="product_id">
                        <div class="mb-3">
                            <label for="editProductName" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="editProductName" name="nombre" required>
                        </div>
                        <div class="mb-3">
                            <label for="editProductDescription" class="form-label">Descripción</label>
                            <textarea class="form-control" id="editProductDescription" name="descripcion" rows="4" required></textarea>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="editProductCategory" class="form-label">Categoría</label>
                                <select class="form-select" id="editProductCategory" name="categoria" required>
                                    <option value="">Selecciona tipo de suelo</option>
                                    <option value="arcilloso">Arcilloso</option>
                                    <option value="arenoso">Arenoso</option>
                                    <option value="calizo">Calizo</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="editProductBrand" class="form-label">Marca</label>
                                <input type="text" class="form-control" id="editProductBrand" name="marca">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="editProductLink" class="form-label">Enlace externo</label>
                            <input type="url" class="form-control" id="editProductLink" name="enlace_externo" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Imagen</label>
                            <div class="d-flex gap-2 align-items-center">
                                <button type="button" class="btn btn-outline-secondary" id="editProductImageButton">📷 Seleccionar imagen</button>
                                <span id="editProductImageName" class="text-muted">Sin imagen seleccionada</span>
                            </div>
                            <input type="file" id="editProductImage" name="imagen" accept="image/*" class="d-none">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="saveProduct()">Guardar cambios</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de creacion de producto -->
    <div class="modal fade" id="createProductModal" tabindex="-1" aria-labelledby="createProductModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="createProductModalLabel">Crear producto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="createProductForm">
                        <div class="mb-3">
                            <label for="createProductName" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="createProductName" name="nombre" required>
                        </div>
                        <div class="mb-3">
                            <label for="createProductDescription" class="form-label">Descripción</label>
                            <textarea class="form-control" id="createProductDescription" name="descripcion" rows="4" required></textarea>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="createProductCategory" class="form-label">Categoría</label>
                                <select class="form-select" id="createProductCategory" name="categoria" required>
                                    <option value="">Selecciona tipo de suelo</option>
                                    <option value="arcilloso">Arcilloso</option>
                                    <option value="arenoso">Arenoso</option>
                                    <option value="calizo">Calizo</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="createProductBrand" class="form-label">Marca</label>
                                <input type="text" class="form-control" id="createProductBrand" name="marca">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="createProductLink" class="form-label">Enlace externo</label>
                            <input type="url" class="form-control" id="createProductLink" name="enlace_externo" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Imagen</label>
                            <div class="d-flex gap-2 align-items-center">
                                <button type="button" class="btn btn-outline-secondary" id="createProductImageButton">📷 Seleccionar imagen</button>
                                <span id="createProductImageName" class="text-muted">Sin imagen seleccionada</span>
                            </div>
                            <input type="file" id="createProductImage" name="imagen" accept="image/*" class="d-none">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="createProduct()">Crear producto</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="/oliveplus/assets/js/admin/admin.js"></script>
    <script>
      document.addEventListener('DOMContentLoaded', function() {
        const editProductModal = new bootstrap.Modal(document.getElementById('editProductModal'));
        const createProductModal = new bootstrap.Modal(document.getElementById('createProductModal'));
        const adminActionModal = new bootstrap.Modal(document.getElementById('adminActionModal'));
        const adminActionModalTitle = document.getElementById('adminActionModalLabel');
        const adminActionModalBody = document.getElementById('adminActionModalMessage');
        const adminActionModalConfirm = document.getElementById('adminActionModalConfirm');
        const adminActionModalCancel = document.getElementById('adminActionModalCancel');

        function showAdminConfirm(message, onConfirm) {
            adminActionModalTitle.textContent = 'Confirmar acción';
            adminActionModalBody.textContent = message;
            adminActionModalConfirm.textContent = 'Confirmar';
            adminActionModalConfirm.classList.remove('d-none');
            adminActionModalCancel.classList.remove('d-none');
            adminActionModalConfirm.classList.remove('btn-danger');
            adminActionModalConfirm.classList.add('btn-primary');

            const handler = () => {
                onConfirm();
            };

            adminActionModalConfirm.addEventListener('click', handler, { once: true });
            adminActionModal.show();
        }

        function showAdminNotification(message, type = 'success') {
            adminActionModalTitle.textContent = type === 'success' ? 'Operación exitosa' : 'Error';
            adminActionModalBody.innerHTML = `<div class="alert alert-${type} mb-0">${message}</div>`;
            adminActionModalConfirm.classList.add('d-none');
            adminActionModalCancel.classList.remove('d-none');
            adminActionModal.show();
        }

        // Abrir modal de creacion
        document.getElementById('openCreateProduct').addEventListener('click', function() {
            document.getElementById('createProductForm').reset();
            document.getElementById('createProductImageName').textContent = 'Sin imagen seleccionada';
            createProductModal.show();
        });

        // Boton de seleccion de imagen - Crear
        document.getElementById('createProductImageButton').addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('createProductImage').click();
        });

        document.getElementById('createProductImage').addEventListener('change', function() {
            document.getElementById('createProductImageName').textContent = this.files[0]?.name || 'Sin imagen seleccionada';
        });

        // Boton de seleccion de imagen - Editar
        document.getElementById('editProductImageButton').addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('editProductImage').click();
        });

        document.getElementById('editProductImage').addEventListener('change', function() {
            document.getElementById('editProductImageName').textContent = this.files[0]?.name || 'Sin imagen seleccionada';
        });

        // Evento para editar producto
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('btn-edit-product')) {
                e.preventDefault();
                const producto = JSON.parse(e.target.dataset.producto);
                document.getElementById('editProductId').value = producto.id;
                document.getElementById('editProductName').value = producto.nombre;
                document.getElementById('editProductDescription').value = producto.descripcion;
                document.getElementById('editProductCategory').value = producto.categoria || '';
                document.getElementById('editProductBrand').value = producto.marca || '';
                document.getElementById('editProductLink').value = producto.enlace_externo;
                document.getElementById('editProductImageName').textContent = producto.imagen ? 'Imagen actual: ' + producto.imagen.split('/').pop() : 'Sin imagen';
                editProductModal.show();
            }
        });

        // Evento para eliminar producto
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('btn-delete-product')) {
                e.preventDefault();
                const productId = e.target.dataset.id;
                showAdminConfirm('¿Estás seguro de que deseas eliminar este producto?', () => {
                    const formData = new FormData();
                    formData.append('action', 'delete_product');
                    formData.append('product_id', productId);

                    fetch('productos.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showAdminNotification(data.message, 'success');
                            setTimeout(() => location.reload(), 1000);
                        } else {
                            showAdminNotification(data.message || 'Error al eliminar el producto.', 'danger');
                        }
                    });
                });
            }
        });

        function createProduct() {
            const formData = new FormData();
            formData.append('action', 'create_product');
            formData.append('nombre', document.getElementById('createProductName').value);
            formData.append('descripcion', document.getElementById('createProductDescription').value);
            formData.append('categoria', document.getElementById('createProductCategory').value);
            formData.append('marca', document.getElementById('createProductBrand').value);
            formData.append('enlace_externo', document.getElementById('createProductLink').value);
            formData.append('imagen', document.getElementById('createProductImage').files[0]);

            fetch('productos.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    createProductModal.hide();
                    showAdminNotification(data.message, 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showAdminNotification(data.message || 'Error al crear el producto.', 'danger');
                }
            });
        }

        function saveProduct() {
            const formData = new FormData();
            formData.append('action', 'update_product');
            formData.append('product_id', document.getElementById('editProductId').value);
            formData.append('nombre', document.getElementById('editProductName').value);
            formData.append('descripcion', document.getElementById('editProductDescription').value);
            formData.append('categoria', document.getElementById('editProductCategory').value);
            formData.append('marca', document.getElementById('editProductBrand').value);
            formData.append('enlace_externo', document.getElementById('editProductLink').value);
            if (document.getElementById('editProductImage').files[0]) {
                formData.append('imagen', document.getElementById('editProductImage').files[0]);
            }

            fetch('productos.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    editProductModal.hide();
                    showAdminNotification(data.message, 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showAdminNotification(data.message || 'Error al guardar el producto.', 'danger');
                }
            });
        }

        window.createProduct = createProduct;
        window.saveProduct = saveProduct;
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
