<?php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=UTF-8');

// Range lebar sengaja mencakup semua zona (Aman/Waspada/Bahaya) untuk demo
$suhu       = round(mt_rand(100, 500) / 10, 1);  // 10.0–50.0°C
$kelembapan = round(mt_rand(200, 950) / 10, 1);  // 20.0–95.0%

try {
    $pdo  = get_pdo();
    $stmt = $pdo->prepare(
        'INSERT INTO sensor_data (suhu, kelembapan) VALUES (:s, :h)'
    );
    $stmt->execute([':s' => $suhu, ':h' => $kelembapan]);
    $id = $pdo->lastInsertId();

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
