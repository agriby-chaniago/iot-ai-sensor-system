# IoT Environmental Sensor Monitoring with PHP, MySQL, and Python AI Model

<img src="tampilan.png">

Project ini adalah aplikasi web sederhana untuk simulasi monitoring kondisi kandang burung murai berbasis **PHP**, **MySQL**, dan **Python lokal**. Aplikasi ini dapat melakukan generate data sensor suhu dan kelembapan secara otomatis, menyimpan data ke database, memanggil model AI dari file `.pkl`, lalu menampilkan hasil prediksi kondisi kandang pada dashboard web.

Project ini tidak menggunakan Flask. PHP memanggil script Python lokal melalui `shell_exec()` untuk membaca file model hasil training scikit-learn.

## 1. Fitur Aplikasi

Aplikasi ini memiliki fitur utama sebagai berikut:

1. Simulasi data sensor suhu dan kelembapan (DHT11).
2. Penyimpanan data sensor ke MySQL.
3. Dashboard monitoring data sensor terbaru.
4. Riwayat data sensor.
5. Prediksi kondisi kandang menggunakan model AI Python (Random Forest).
6. Realtime generate dan prediksi otomatis setiap 30 detik.
7. Penyimpanan hasil prediksi ke database.

## 2. Teknologi yang Digunakan

Project ini menggunakan:

- PHP Native
- MySQL / MariaDB
- HTML
- CSS
- JavaScript
- Python
- scikit-learn
- numpy
- joblib
- XAMPP (atau Apache + MariaDB)

## 3. Arsitektur Sistem

Alur sistem:

```text
Dashboard PHP
      ↓
Generate Data Sensor (Simulasi DHT11)
      ↓
Simpan ke MySQL
      ↓
PHP memanggil script Python via shell_exec()
      ↓
Python membaca model.pkl, scaler.pkl, label_encoder.pkl
      ↓
Python mengembalikan hasil prediksi JSON
      ↓
PHP menyimpan hasil prediksi ke MySQL
      ↓
Dashboard menampilkan data terbaru dan kondisi kandang
```

## 4. Struktur Folder Project

Simpan project di dalam folder `htdocs` XAMPP.

Contoh lokasi untuk macOS:

```text
/Applications/XAMPP/htdocs/iot-ai-sensor-system
```

Catatan: sesuaikan dengan lokasi folder XAMPP kalian. `/Applications/XAMPP/htdocs/iot-ai-sensor-system` merupakan alamat folder di macOS.

Struktur folder:

```text
iot-ai-sensor-system/
│
├── config/
│   └── database.php
│
├── api/
│   ├── insert_sensor.php
│   ├── predict_sensor.php
│   ├── get_latest_sensor.php
│   └── get_history.php
│
├── simulation/
│   └── generate_sensor.php
│
├── ai_model/
│   ├── train_model.py
│   ├── predict.py
│   ├── model.pkl
│   ├── scaler.pkl
│   ├── label_encoder.pkl
│   └── requirements.txt
│
├── assets/
│   └── style.css
│
├── venv/
├── index.php
├── database.sql
└── README.md
```

## 5. Persiapan Database

Buka phpMyAdmin:

```text
http://localhost/phpmyadmin
```

Buat database dan tabel dengan menjalankan file `database.sql`.

Isi file `database.sql`:

```sql
CREATE DATABASE IF NOT EXISTS iot_kandang_murai
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE iot_kandang_murai;

CREATE TABLE IF NOT EXISTS sensor_data (
    id               INT           AUTO_INCREMENT PRIMARY KEY,
    suhu             FLOAT         NOT NULL,
    kelembapan       FLOAT         NOT NULL,
    kondisi_prediksi VARCHAR(20)   DEFAULT NULL,
    created_at       DATETIME      DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
```

Atau via CLI:

```bash
mysql -u root -p < database.sql
```

## 6. Konfigurasi Koneksi Database

Buat file:

```text
config/database.php
```

Isi file:

```php
<?php
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'iot_kandang_murai');
define('DB_USER', 'root');
define('DB_PASS', '');          // sesuaikan dengan password MySQL lokal

function get_pdo(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                   DB_HOST, DB_PORT, DB_NAME);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    return $pdo;
}
```

Catatan:

Untuk XAMPP, konfigurasi default biasanya:

```text
username: root
password: kosong
```

## 7. Persiapan Model AI

Model dilatih secara lokal menggunakan data sintetis berbasis aturan domain kandang murai. Proses training dilakukan sekali secara offline.

Aturan klasifikasi kondisi:

| Kondisi     | Suhu (°C)              | Kelembapan (%)          |
|-------------|------------------------|-------------------------|
| **Aman**    | 20 – 30                | 50 – 70                 |
| **Waspada** | 15 – 35 (area border)  | 40 – 80 (area border)   |
| **Bahaya**  | < 15 atau > 35         | < 40 atau > 80          |

Jalankan script training:

```bash
python3 ai_model/train_model.py
```

Output yang diharapkan:

```json
{"accuracy": 0.9933, "classes": ["Aman", "Bahaya", "Waspada"], "n_samples": 1500}
```

File model yang dihasilkan otomatis di folder `ai_model/`:

```text
model.pkl
scaler.pkl
label_encoder.pkl
```

## 8. Membuat Virtual Environment Python

Masuk ke folder project:

```bash
cd /Applications/XAMPP/htdocs/iot-ai-sensor-system
```

Catatan: sesuaikan dengan lokasi folder XAMPP kalian.

Buat virtual environment:

```bash
python3 -m venv venv
```

Aktifkan virtual environment:

```bash
source venv/bin/activate
```

Install library Python:

```bash
pip install numpy scikit-learn joblib
```

Jika model dibuat menggunakan scikit-learn versi tertentu, gunakan versi yang sama. Contoh:

```bash
pip install scikit-learn==1.6.0 numpy joblib
```

Simpan daftar library:

```bash
pip freeze > ai_model/requirements.txt
```

## 9. Script Python untuk Prediksi

Buat file:

```text
ai_model/predict.py
```

Isi file:

```python
#!/usr/bin/env python3
"""Inference script: python3 predict.py <suhu> <kelembapan>
Semua output ke stdout sebagai JSON."""
import sys
import os
import json

SCRIPT_DIR = os.path.dirname(os.path.abspath(__file__))


def main():
    if len(sys.argv) != 3:
        print(json.dumps({'error': 'Usage: predict.py <suhu> <kelembapan>'}))
        sys.exit(1)

    try:
        suhu       = float(sys.argv[1])
        kelembapan = float(sys.argv[2])
    except ValueError:
        print(json.dumps({'error': 'suhu dan kelembapan harus berupa angka'}))
        sys.exit(1)

    if not (0 <= suhu <= 50):
        print(json.dumps({'error': f'suhu {suhu} di luar rentang sensor (0-50)'}))
        sys.exit(1)
    if not (0 <= kelembapan <= 100):
        print(json.dumps({'error': f'kelembapan {kelembapan} di luar rentang sensor (0-100)'}))
        sys.exit(1)

    try:
        import joblib
        import numpy as np
        model  = joblib.load(os.path.join(SCRIPT_DIR, 'model.pkl'))
        scaler = joblib.load(os.path.join(SCRIPT_DIR, 'scaler.pkl'))
        le     = joblib.load(os.path.join(SCRIPT_DIR, 'label_encoder.pkl'))
    except FileNotFoundError as exc:
        print(json.dumps({
            'error': f'Model belum ditraining. Jalankan train_model.py terlebih dahulu. ({exc})'
        }))
        sys.exit(1)

    X     = np.array([[suhu, kelembapan]])
    X_sc  = scaler.transform(X)
    pred  = model.predict(X_sc)[0]
    proba = model.predict_proba(X_sc)[0]
    label = le.inverse_transform([pred])[0]
    conf  = round(float(max(proba)) * 100, 1)

    print(json.dumps({
        'suhu':          suhu,
        'kelembapan':    kelembapan,
        'kondisi':       label,
        'confidence':    conf,
        'probabilities': {
            cls: round(float(p) * 100, 1)
            for cls, p in zip(le.classes_, proba)
        },
    }))


if __name__ == '__main__':
    main()
```

## 10. Tes Script Python Manual

Masuk ke folder project dan aktifkan venv:

```bash
cd /Applications/XAMPP/htdocs/iot-ai-sensor-system
source venv/bin/activate
```

Tes prediksi untuk setiap kondisi:

```bash
# Kondisi Aman
python3 ai_model/predict.py 25 60

# Kondisi Waspada
python3 ai_model/predict.py 32 72

# Kondisi Bahaya
python3 ai_model/predict.py 38 85
```

Contoh output kondisi Aman:

```json
{
  "suhu": 25.0,
  "kelembapan": 60.0,
  "kondisi": "Aman",
  "confidence": 100.0,
  "probabilities": {"Aman": 100.0, "Bahaya": 0.0, "Waspada": 0.0}
}
```

Jika output JSON muncul untuk ketiga kasus, script Python sudah berjalan dengan benar.

## 11. API Insert Data Sensor

Buat file:

```text
api/insert_sensor.php
```

Isi file:

```php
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
        'message' => 'suhu (0-50) dan kelembapan (0-100) diperlukan dan harus valid',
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
```

## 12. API Prediksi dengan Model Python

Buat file:

```text
api/predict_sensor.php
```

Isi file:

```php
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
$python3 = realpath(__DIR__ . '/../venv/bin/python')
        ?: '/usr/bin/python3';   // fallback ke sistem jika venv tidak ada
$script  = realpath(__DIR__ . '/../ai_model/predict.py');

if ($script === false) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'predict.py tidak ditemukan']);
    exit;
}

$suhu_arg = escapeshellarg((string) $row['suhu']);
$hum_arg  = escapeshellarg((string) $row['kelembapan']);

// 2>&1 agar Python traceback juga ter-capture
$cmd    = escapeshellcmd($python3) . " " . escapeshellarg($script) . " $suhu_arg $hum_arg 2>&1";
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
    // intentionally ignored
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
```

## 13. API Riwayat Data Sensor

Buat file:

```text
api/get_history.php
```

Isi file:

```php
<?php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=UTF-8');

$limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 10;
$limit = max(1, min($limit, 50));

try {
    $stmt = get_pdo()->prepare(
        'SELECT * FROM sensor_data ORDER BY id DESC LIMIT :limit'
    );
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();

    echo json_encode(['status' => 'success', 'data' => $rows]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
```

## 14. Simulasi Sensor Manual

Buat file:

```text
simulation/generate_sensor.php
```

Isi file:

```php
<?php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=UTF-8');

// Range lebar mencakup semua zona (Aman/Waspada/Bahaya) untuk demo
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
```

## 15. Dashboard Web

Dashboard utama berada pada file:

```text
index.php
```

Fungsi utama dashboard:

1. Menampilkan suhu, kelembapan, dan kondisi terkini dengan badge warna.
2. Menampilkan riwayat 10 data sensor terbaru.
3. Tombol "Simulasi Sensor Baru" untuk generate dan prediksi manual.
4. Auto-refresh prediksi dan riwayat setiap 30 detik.

Badge warna kondisi kandang:

- **Aman** — hijau
- **Waspada** — kuning
- **Bahaya** — merah

## 16. Cara Menjalankan Aplikasi

Aktifkan XAMPP:

```text
Apache: Start
MySQL: Start
```

Pastikan database sudah dibuat melalui phpMyAdmin dan model sudah ditraining:

```bash
python3 ai_model/train_model.py
```

Buka aplikasi:

```text
http://localhost/iot-ai-sensor-system/
```

## 17. Urutan Penggunaan

Untuk penggunaan manual:

```text
1. Buka dashboard.
2. Klik "Simulasi Sensor Baru".
3. Sistem generate data sensor acak.
4. Sistem memanggil model AI untuk prediksi.
5. Hasil prediksi (badge kondisi) muncul di dashboard.
```

Untuk penggunaan otomatis:

```text
1. Dashboard melakukan auto-refresh setiap 30 detik.
2. Sistem memanggil api/predict_sensor.php secara otomatis.
3. Dashboard diperbarui tanpa perlu reload halaman.
4. Riwayat data tabel ikut diperbarui.
```

## 18. Troubleshooting

### 18.1 Python virtual environment tidak ditemukan

Pesan error:

```text
shell_exec tidak menghasilkan output
```

Solusi:

Pastikan folder `venv` berada di root project:

```text
iot-ai-sensor-system/venv/
```

Jika belum ada, buat ulang:

```bash
python3 -m venv venv
source venv/bin/activate
pip install numpy scikit-learn joblib
```

### 18.2 File predict.py tidak ditemukan

Pesan error:

```json
{"error": "predict.py tidak ditemukan"}
```

Solusi:

Pastikan file berada di:

```text
ai_model/predict.py
```

### 18.3 File model tidak ditemukan

Pesan error:

```json
{"error": "Model belum ditraining. Jalankan train_model.py terlebih dahulu."}
```

Solusi:

```bash
python3 ai_model/train_model.py
ls ai_model/*.pkl   # harus ada 3 file: model.pkl, scaler.pkl, label_encoder.pkl
```

### 18.4 Output Python tidak valid

Pesan error:

```json
{"status": "error", "message": "Output predict.py bukan JSON valid"}
```

Solusi:

Tes script Python secara manual:

```bash
source venv/bin/activate
python3 ai_model/predict.py 25 60
```

Jika error muncul, perbaiki dependency Python atau cek kompatibilitas versi scikit-learn:

```bash
pip install scikit-learn==1.6.0 numpy joblib
```

### 18.5 shell_exec tidak berjalan

Jika PHP tidak bisa menjalankan Python, cek apakah `shell_exec()` aktif.

Buat file `check_shell.php`:

```php
<?php
echo shell_exec("which python3");
?>
```

Buka melalui browser:

```text
http://localhost/iot-ai-sensor-system/check_shell.php
```

Jika tidak ada output, kemungkinan `shell_exec()` dinonaktifkan di konfigurasi PHP.

### 18.6 Permission error pada file .pkl

Jika model tidak bisa dibaca oleh web server:

```bash
chmod 644 ai_model/*.pkl
```

Catatan: `train_model.py` sudah otomatis menjalankan `chmod 644` setelah training selesai.

## 19. Endpoint API

Daftar endpoint:

| Endpoint | Method | Fungsi |
|---|---|---|
| `/api/insert_sensor.php` | POST | Menyimpan data sensor baru |
| `/api/get_latest_sensor.php` | GET | Mengambil data sensor terbaru |
| `/api/get_history.php` | GET | Mengambil riwayat data sensor |
| `/api/predict_sensor.php` | GET | Memprediksi kondisi + simpan ke DB |
| `/simulation/generate_sensor.php` | GET | Generate data sensor simulasi |

## 20. Catatan Penting

Project ini menggunakan model AI yang dilatih secara lokal dengan data sintetis berbasis aturan domain kandang murai.

Aplikasi ini berfokus pada:

1. Pembuatan web PHP MySQL.
2. Penyimpanan data sensor suhu dan kelembapan.
3. Integrasi PHP dengan Python lokal via `shell_exec()`.
4. Pembacaan file model `.pkl` untuk inferensi.
5. Prediksi otomatis kondisi kandang pada dashboard web.

Catatan keterbatasan:

- Data sensor menggunakan **simulasi** (bukan hardware fisik real-time DHT11/ESP32).
- Model dilatih dengan **data sintetis** berbasis aturan domain, bukan data lapangan sesungguhnya.
- Kolom `kondisi_prediksi` bernilai `NULL` untuk baris yang diinsert tanpa memanggil prediksi.

## 21. Ringkasan Alur Kerja

```text
User membuka dashboard
      ↓
User klik "Simulasi Sensor Baru"
      ↓
JavaScript memanggil simulation/generate_sensor.php
      ↓
PHP membuat data suhu dan kelembapan acak
      ↓
PHP menyimpan data ke MySQL (sensor_data)
      ↓
JavaScript memanggil api/predict_sensor.php
      ↓
PHP SELECT data terbaru → shell_exec() → ai_model/predict.py
      ↓
Python membaca model.pkl, scaler.pkl, label_encoder.pkl
      ↓
Python menghasilkan prediksi (Aman / Waspada / Bahaya)
      ↓
PHP menyimpan kondisi_prediksi ke MySQL
      ↓
Dashboard menampilkan badge kondisi + riwayat diperbarui
      ↓
Auto-refresh diulang setiap 30 detik
```

## 22. Status Project

Project ini merupakan prototipe pembelajaran untuk integrasi:

```text
PHP Web Application (Native)
MySQL Database
Python AI Inference (Random Forest)
IoT Sensor Simulation (DHT11 — Suhu & Kelembapan)
Realtime Dashboard (auto-refresh 30 detik)
```
