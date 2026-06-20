<?php
require_once __DIR__ . '/config/database.php';

// Pre-render server-side untuk hindari flash di first load
try {
    $latest = get_pdo()
        ->query('SELECT * FROM sensor_data ORDER BY id DESC LIMIT 1')
        ->fetch();
} catch (PDOException $e) {
    $latest = null;
}

function badge_class(string $kondisi): string {
    return match($kondisi) {
        'Aman'    => 'badge-aman',
        'Waspada' => 'badge-waspada',
        'Bahaya'  => 'badge-bahaya',
        default   => 'badge-unknown',
    };
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IoT Kandang Murai — Dashboard</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<header>
    <h1>Monitoring Kandang Murai</h1>
    <span class="live-dot" title="Auto-refresh aktif"></span>
</header>

<main>
    <!-- Sensor cards -->
    <div class="sensor-grid">
        <div class="sensor-card">
            <div class="sensor-label">Suhu</div>
            <div class="sensor-value" id="val-suhu">
                <?= $latest ? htmlspecialchars($latest['suhu']) . ' °C' : '—' ?>
            </div>
        </div>
        <div class="sensor-card">
            <div class="sensor-label">Kelembapan</div>
            <div class="sensor-value" id="val-hum">
                <?= $latest ? htmlspecialchars($latest['kelembapan']) . ' %' : '—' ?>
            </div>
        </div>
        <div class="sensor-card">
            <div class="sensor-label">Kondisi</div>
            <div id="val-kondisi">
                <?php if ($latest && $latest['kondisi_prediksi']): ?>
                    <span class="badge <?= badge_class($latest['kondisi_prediksi']) ?>">
                        <?= htmlspecialchars($latest['kondisi_prediksi']) ?>
                    </span>
                <?php else: ?>
                    <span class="badge badge-unknown">Belum diprediksi</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div id="timestamp">
        Terakhir diperbarui:
        <span id="ts"><?= $latest ? htmlspecialchars($latest['created_at']) : '—' ?></span>
    </div>

    <div id="error-box" class="error-box" style="display:none;"></div>

    <button id="btn-simulate" class="btn-primary">Simulasi Sensor Baru</button>

    <!-- History table -->
    <h2>Riwayat Data (10 Terbaru)</h2>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Suhu (°C)</th>
                <th>Kelembapan (%)</th>
                <th>Kondisi</th>
                <th>Waktu</th>
            </tr>
        </thead>
        <tbody id="tbody-history"></tbody>
    </table>
</main>

<script>
const BADGE = {
    Aman:    'badge-aman',
    Waspada: 'badge-waspada',
    Bahaya:  'badge-bahaya',
};

function makeBadge(kondisi) {
    const cls = BADGE[kondisi] ?? 'badge-unknown';
    const label = kondisi ?? '—';
    return `<span class="badge ${cls}">${label}</span>`;
}

function showError(msg) {
    const box = document.getElementById('error-box');
    box.textContent = msg;
    box.style.display = 'block';
}

function hideError() {
    document.getElementById('error-box').style.display = 'none';
}

async function updateCards() {
    const res  = await fetch('api/predict_sensor.php');
    const json = await res.json();
    if (json.status !== 'success') throw new Error(json.message);
    const d = json.data;
    document.getElementById('val-suhu').textContent  = d.suhu + ' °C';
    document.getElementById('val-hum').textContent   = d.kelembapan + ' %';
    document.getElementById('val-kondisi').innerHTML = makeBadge(d.kondisi_prediksi);
    document.getElementById('ts').textContent        = d.created_at;
}

async function updateHistory() {
    const res  = await fetch('api/get_history.php');
    const json = await res.json();
    if (json.status !== 'success') return;

    const tbody = document.getElementById('tbody-history');
    tbody.innerHTML = json.data.map(row => `
        <tr>
            <td>${row.id}</td>
            <td>${row.suhu}</td>
            <td>${row.kelembapan}</td>
            <td>${makeBadge(row.kondisi_prediksi)}</td>
            <td>${row.created_at}</td>
        </tr>
    `).join('');
}

async function refresh() {
    try {
        await updateCards();
        await updateHistory();
        hideError();
    } catch (e) {
        showError('Error: ' + e.message);
    }
}

document.getElementById('btn-simulate').addEventListener('click', async () => {
    const btn = document.getElementById('btn-simulate');
    btn.disabled    = true;
    btn.textContent = 'Memproses…';
    try {
        const r = await fetch('simulation/generate_sensor.php');
        const j = await r.json();
        if (j.status !== 'success') throw new Error(j.message);
        await refresh();
    } catch (e) {
        showError('Error: ' + e.message);
    } finally {
        btn.disabled    = false;
        btn.textContent = 'Simulasi Sensor Baru';
    }
});

// Initial load + auto-refresh setiap 30 detik
refresh();
setInterval(refresh, 30000);
</script>

</body>
</html>
