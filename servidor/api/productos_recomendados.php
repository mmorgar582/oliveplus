<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/conexion.php';

try {
    $stmt = $pdo->query("SELECT id, nombre, descripcion, imagen, enlace_externo, categoria, marca FROM productos_recomendados ORDER BY FIELD(categoria, 'arcilloso', 'arenoso', 'calizo'), nombre ASC");
    $productos = $stmt->fetchAll();

    echo json_encode([
        'success' => true,
        'productos' => $productos
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error al cargar productos recomendados'
    ]);
}
