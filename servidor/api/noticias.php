<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/conexion.php';

try {
    $noticias = $pdo->query('SELECT id, titulo, contenido, fecha, imagen, enlace FROM noticias ORDER BY fecha DESC LIMIT 50')->fetchAll();
    echo json_encode([
        'success' => true,
        'noticias' => $noticias
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error al obtener noticias'
    ]);
}

