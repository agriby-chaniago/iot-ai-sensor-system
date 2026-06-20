<?php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=UTF-8');

// 1. Ambil data sensor terbaru
try {
    $stmt = get_pdo()->query(
        'SELECT * FROM sensor_data ORDER BY id DESC LIMIT 1'
    );
    $row = $stmt->fetch();
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'DB error: ' . $e->getMessage()]);
    exit;
}

if (!$row) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'Belum ada data sensor']);
    exit;
}

// 2. Panggil predict.py via shell_exec
$python3   = '/home/agribychaniago/.pyenv/versions/3.11.8/bin/python3';
$script    = realpath(__DIR__ . '/../ai_model/predict.py');

if ($script === false) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'predict.py tidak ditemukan']);
    exit;
}

$suhu_arg = escapeshellarg((string) $row['suhu']);
$hum_arg  = escapeshellarg((string) $row['kelembapan']);

// 2>&1 agar Python traceback juga ter-capture (bukan hilang ke stderr)
$cmd    = "$python3 " . escapeshellarg($script) . " $suhu_arg $hum_arg 2>&1";
$output = shell_exec($cmd);

if ($output === null || trim($output) === '') {
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'message' => 'shell_exec tidak menghasilkan output (periksa path Python atau shell_exec disabled)',
    ]);
    exit;
}

$prediction = json_decode($output, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Output predict.py bukan JSON valid',
        'raw'     => substr($output, 0, 500),
    ]);
    exit;
}

if (isset($prediction['error'])) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $prediction['error']]);
    exit;
}

// 3. Update kondisi_prediksi di DB (non-fatal)
try {
    $upd = get_pdo()->prepare(
        'UPDATE sensor_data SET kondisi_prediksi = :k WHERE id = :id'
    );
    $upd->execute([':k' => $prediction['kondisi'], ':id' => $row['id']]);
} catch (PDOException $e) {
    // intentionally ignored — prediksi tetap dikembalikan ke client
}

echo json_encode([
    'status' => 'success',
    'data'   => [
        'id'               => (int) $row['id'],
        'suhu'             => (float) $row['suhu'],
        'kelembapan'       => (float) $row['kelembapan'],
        'kondisi_prediksi' => $prediction['kondisi'],
        'confidence'       => $prediction['confidence'],
        'probabilities'    => $prediction['probabilities'],
        'created_at'       => $row['created_at'],
    ],
]);
