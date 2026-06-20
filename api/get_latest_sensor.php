<?php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=UTF-8');

try {
    $stmt = get_pdo()->query(
        'SELECT * FROM sensor_data ORDER BY id DESC LIMIT 1'
    );
    $row = $stmt->fetch();

    if (!$row) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Belum ada data sensor']);
        exit;
    }

    echo json_encode(['status' => 'success', 'data' => $row]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
