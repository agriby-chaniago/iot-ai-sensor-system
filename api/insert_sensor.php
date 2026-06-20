<?php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'POST required']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

$suhu       = isset($input['suhu'])       ? (float) $input['suhu']       : null;
$kelembapan = isset($input['kelembapan']) ? (float) $input['kelembapan'] : null;

if (
    $suhu === null || $kelembapan === null
    || $suhu < 0 || $suhu > 50
    || $kelembapan < 0 || $kelembapan > 100
) {
    http_response_code(422);
    echo json_encode([
        'status'  => 'error',
        'message' => 'suhu (0–50) dan kelembapan (0–100) diperlukan dan harus valid',
    ]);
    exit;
}

try {
    $pdo  = get_pdo();
    $stmt = $pdo->prepare(
        'INSERT INTO sensor_data (suhu, kelembapan) VALUES (:suhu, :kelembapan)'
    );
    $stmt->execute([':suhu' => $suhu, ':kelembapan' => $kelembapan]);
    $id = $pdo->lastInsertId();

    http_response_code(201);
    echo json_encode([
        'status'     => 'success',
        'id'         => (int) $id,
        'suhu'       => $suhu,
        'kelembapan' => $kelembapan,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
