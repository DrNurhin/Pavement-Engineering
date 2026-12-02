<?php
require_once '../db/session.php';
requireLogin();
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kalkulator Marshall Mix Design</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<nav class="navbar">
    <div class="navbar-brand">🛣️ Pavement Engineering</div>
    <div class="navbar-right">
        <?php if ($_SESSION['role'] === 'pelajar'): ?>
            <a href="dashboard.php" class="btn btn-sm btn-outline">📚 Nota</a>
        <?php else: ?>
            <a href="../pensyarah/dashboard.php" class="btn btn-sm btn-outline">← Dashboard</a>
        <?php endif; ?>
        <span class="navbar-name"><?= htmlspecialchars($_SESSION['nama']) ?></span>
        <a href="../logout.php" class="btn btn-sm btn-outline">Log Keluar</a>
    </div>
</nav>

<div class="container">
    <h2 class="page-title">🧮 Marshall Mix Design Checker</h2>
    <p class="text-muted">Masukkan nilai ujian Marshall untuk semak sama ada campuran asphalt memenuhi piawaian JKR.</p>

    <div class="two-col">

        <!-- Form Input -->
        <div class="card">
            <div class="card-header"><h3>📥 Input Nilai Ujian</h3></div>
            <div class="card-body">
                <form id="form-marshall">

                    <div class="form-group">
                        <label>Gmm — Specific Gravity of Mix (Max Theoretical)
                            <span class="tooltip-icon" title="Ketumpatan maksimum campuran tanpa rongga (Rice Test)">ℹ</span>
                        </label>
                        <input type="number" id="Gmm" step="0.001" min="1" max="3" placeholder="cth: 2.520" required>
                    </div>

                    <div class="form-group">
                        <label>Gmb — Bulk Specific Gravity of Compacted Mix
                            <span class="tooltip-icon" title="Ketumpatan pukal sampel yang dipadatkan">ℹ</span>
                        </label>
                        <input type="number" id="Gmb" step="0.001" min="1" max="3" placeholder="cth: 2.390" required>
                    </div>

                    <div class="form-group">
                        <label>Gsb — Bulk Specific Gravity of Aggregate
                            <span class="tooltip-icon" title="Ketumpatan pukal agregat gabungan">ℹ</span>
                        </label>
                        <input type="number" id="Gsb" step="0.001" min="1" max="3" placeholder="cth: 2.680" required>
                    </div>

                    <div class="form-group">
                        <label>Pb — Bitumen Content (%)
                            <span class="tooltip-icon" title="Peratusan kandungan bitumen dalam campuran (mengikut berat)">ℹ</span>
                        </label>
                        <input type="number" id="Pb" step="0.1" min="0" max="20" placeholder="cth: 5.5" required>
                    </div>

                    <div class="form-group">
                        <label>Stability — Marshall Stability (kN)
                            <span class="tooltip-icon" title="Kekuatan campuran menahan beban (minimum 8.0 kN untuk JKR)">ℹ</span>
                        </label>
                        <input type="number" id="Stability" step="0.1" min="0" placeholder="cth: 10.5" required>
                    </div>

                    <div class="form-group">
                        <label>Flow — Marshall Flow (mm)
                            <span class="tooltip-icon" title="Aliran campuran semasa ujian (had: 2–4 mm untuk JKR)">ℹ</span>
                        </label>
                        <input type="number" id="Flow" step="0.1" min="0" placeholder="cth: 3.2" required>
                    </div>

                    <div class="btn-group">
                        <button type="submit" class="btn btn-primary">Kira & Semak</button>
                        <button type="reset"  class="btn btn-outline" id="btn-reset">Set Semula</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Keputusan -->
        <div class="card" id="card-keputusan" style="display:none;">
            <div class="card-header">
                <h3>📊 Keputusan</h3>
                <div id="verdict-badge"></div>
            </div>
            <div class="card-body">
                <table class="table table-result">
                    <thead>
                        <tr>
                            <th>Parameter</th>
                            <th>Nilai</th>
                            <th>Had JKR</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="result-tbody"></tbody>
                </table>

                <div id="formula-box" class="formula-box">
                    <h4>📐 Formula Digunakan</h4>
                    <ul id="formula-list"></ul>
                </div>
            </div>
        </div>

    </div><!-- end two-col -->

    <!-- Rujukan Had JKR -->
    <div class="card">
        <div class="card-header"><h3>📋 Piawaian JKR — Had Penerimaan</h3></div>
        <div class="card-body">
            <table class="table">
                <thead>
                    <tr>
                        <th>Parameter</th>
                        <th>Minimum</th>
                        <th>Maksimum</th>
                        <th>Unit</th>
                        <th>Nota</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td>Air Voids (Va)</td><td>3.0</td><td>5.0</td><td>%</td><td>Rongga dalam campuran</td></tr>
                    <tr><td>VMA</td><td>14.0</td><td>—</td><td>%</td><td>Voids in Mineral Aggregate</td></tr>
                    <tr><td>VFA</td><td>65.0</td><td>75.0</td><td>%</td><td>Voids Filled with Asphalt</td></tr>
                    <tr><td>Stability</td><td>8.0</td><td>—</td><td>kN</td><td>Kekuatan campuran</td></tr>
                    <tr><td>Flow</td><td>2.0</td><td>4.0</td><td>mm</td><td>Aliran campuran</td></tr>
                </tbody>
            </table>
        </div>
    </div>

</div><!-- end container -->

<script src="../assets/js/app.js"></script>
<script>
// ---- Had JKR ----
const HAD = {
    Va:        { min: 3.0,  max: 5.0,  unit: '%',  label: 'Air Voids (Va)' },
    VMA:       { min: 14.0, max: null, unit: '%',  label: 'VMA' },
    VFA:       { min: 65.0, max: 75.0, unit: '%',  label: 'VFA' },
    Stability: { min: 8.0,  max: null, unit: 'kN', label: 'Stability' },
    Flow:      { min: 2.0,  max: 4.0,  unit: 'mm', label: 'Flow' },
};

function pass(value, min, max) {
    if (min !== null && value < min) return false;
    if (max !== null && value > max) return false;
    return true;
}

function hadLabel(min, max) {
    if (min !== null && max !== null) return min + ' – ' + max;
    if (min !== null) return '≥ ' + min;
    if (max !== null) return '≤ ' + max;
    return '—';
}

document.getElementById('form-marshall').addEventListener('submit', function(e) {
    e.preventDefault();

    const Gmm       = parseFloat(document.getElementById('Gmm').value);
    const Gmb       = parseFloat(document.getElementById('Gmb').value);
    const Gsb       = parseFloat(document.getElementById('Gsb').value);
    const Pb        = parseFloat(document.getElementById('Pb').value);
    const Stability = parseFloat(document.getElementById('Stability').value);
    const Flow      = parseFloat(document.getElementById('Flow').value);

    // ---- Pengiraan ----
    const Va  = (1 - Gmb / Gmm) * 100;
    const VMA = 100 - (Gmb * (100 - Pb) / Gsb);
    const VFA = ((VMA - Va) / VMA) * 100;

    const keputusan = {
        Va:        { value: Va,        ...HAD.Va },
        VMA:       { value: VMA,       ...HAD.VMA },
        VFA:       { value: VFA,       ...HAD.VFA },
        Stability: { value: Stability, ...HAD.Stability },
        Flow:      { value: Flow,      ...HAD.Flow },
    };

    // ---- Papar hasil ----
    const tbody = document.getElementById('result-tbody');
    tbody.innerHTML = '';
    let semuaPass = true;

    for (const [key, r] of Object.entries(keputusan)) {
        const lulus = pass(r.value, r.min, r.max);
        if (!lulus) semuaPass = false;

        const tr = document.createElement('tr');
        tr.className = lulus ? 'row-pass' : 'row-fail';
        tr.innerHTML = `
            <td><strong>${r.label}</strong></td>
            <td>${r.value.toFixed(2)} ${r.unit}</td>
            <td>${hadLabel(r.min, r.max)} ${r.unit}</td>
            <td class="status-cell">${lulus ? '<span class="badge badge-pass">✅ LULUS</span>' : '<span class="badge badge-fail">❌ GAGAL</span>'}</td>
        `;
        tbody.appendChild(tr);
    }

    // Verdict keseluruhan
    const verdictBadge = document.getElementById('verdict-badge');
    verdictBadge.innerHTML = semuaPass
        ? '<span class="badge badge-pass badge-lg">✅ CAMPURAN DITERIMA</span>'
        : '<span class="badge badge-fail badge-lg">❌ CAMPURAN DITOLAK</span>';

    // Formula
    document.getElementById('formula-list').innerHTML = `
        <li><strong>Va</strong> = (1 − Gmb/Gmm) × 100 = (1 − ${Gmb}/${Gmm}) × 100 = <strong>${Va.toFixed(2)}%</strong></li>
        <li><strong>VMA</strong> = 100 − (Gmb × (100−Pb) / Gsb) = 100 − (${Gmb} × ${(100-Pb).toFixed(1)} / ${Gsb}) = <strong>${VMA.toFixed(2)}%</strong></li>
        <li><strong>VFA</strong> = (VMA − Va) / VMA × 100 = (${VMA.toFixed(2)} − ${Va.toFixed(2)}) / ${VMA.toFixed(2)} × 100 = <strong>${VFA.toFixed(2)}%</strong></li>
    `;

    document.getElementById('card-keputusan').style.display = 'block';
    document.getElementById('card-keputusan').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
});

document.getElementById('btn-reset').addEventListener('click', function() {
    document.getElementById('card-keputusan').style.display = 'none';
});
</script>
</body>
</html>
