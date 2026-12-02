<?php
require_once '../db/session.php';
require_once '../db/config.php';
requireLogin('pensyarah');

$db    = getDB();
$csrf  = generateCsrfToken();

$topik_list = $db->query("SELECT * FROM topik ORDER BY urutan")->fetchAll();

$total_nota    = $db->query("SELECT COUNT(*) FROM nota WHERE deleted_at IS NULL")->fetchColumn();
$total_pelajar = $db->query("SELECT COUNT(*) FROM users WHERE role='pelajar'")->fetchColumn();

$nota_list = $db->query("
    SELECT n.id, n.nama_fail, n.tarikh_upload, n.saiz_fail, t.tajuk
    FROM nota n
    JOIN topik t ON n.topik_id = t.id
    WHERE n.deleted_at IS NULL
    ORDER BY n.tarikh_upload DESC
    LIMIT 20
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pensyarah — Pavement Engineering</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <meta name="csrf-token" content="<?= $csrf ?>">
</head>
<body>

<nav class="navbar">
    <div class="navbar-brand"><a href="../home.php" style="color:#fff;text-decoration:none">🛣️ Pavement Engineering</a></div>
    <div class="navbar-right">
        <span class="badge badge-pensyarah">Pensyarah</span>
        <span class="navbar-name"><?= htmlspecialchars($_SESSION['nama']) ?></span>
        <a href="../logout.php" class="btn btn-sm" style="color:#fff;border:1px solid rgba(255,255,255,.5);background:transparent">Log Keluar</a>
    </div>
</nav>

<div class="container">
    <h2 class="page-title">Dashboard Pensyarah</h2>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?= $total_nota ?></div>
            <div class="stat-label">Jumlah Nota</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= count($topik_list) ?></div>
            <div class="stat-label">Topik Kuliah</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $total_pelajar ?></div>
            <div class="stat-label">Jumlah Pelajar</div>
        </div>
    </div>

    <div class="two-col">

        <!-- Panel Upload -->
        <div class="card">
            <div class="card-header"><h3>📤 Upload Nota Baharu</h3></div>
            <div class="card-body">
                <div id="upload-msg"></div>
                <form id="form-upload" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Topik</label>
                        <select name="topik_id" required>
                            <option value="">— Pilih Topik —</option>
                            <?php foreach ($topik_list as $t): ?>
                            <option value="<?= $t['id'] ?>">
                                <?= $t['urutan'] ?>. <?= htmlspecialchars($t['tajuk']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Fail PDF (maks. 10MB)</label>
                        <input type="file" name="fail" accept=".pdf" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Upload Nota</button>
                </form>
            </div>
        </div>

        <!-- Senarai Nota Terbaru -->
        <div class="card">
            <div class="card-header"><h3>📋 Semua Nota</h3></div>
            <div class="card-body" style="padding:0">
                <?php if (empty($nota_list)): ?>
                    <p class="text-muted" style="padding:16px">Tiada nota lagi.</p>
                <?php else: ?>
                <table class="table" id="nota-table">
                    <thead>
                        <tr>
                            <th>Fail</th>
                            <th>Topik</th>
                            <th>Tarikh</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($nota_list as $n):
                        $hari_lalu   = (time() - strtotime($n['tarikh_upload'])) / 86400;
                        $adalah_baru = $hari_lalu < 7;
                    ?>
                    <tr id="row-nota-<?= $n['id'] ?>">
                        <td>
                            <?php if ($adalah_baru): ?>
                                <span class="badge badge-new">Baru</span>
                            <?php endif; ?>
                            <?= htmlspecialchars($n['nama_fail']) ?>
                        </td>
                        <td><small><?= htmlspecialchars($n['tajuk']) ?></small></td>
                        <td><small><?= date('d/m/Y', strtotime($n['tarikh_upload'])) ?></small></td>
                        <td>
                            <button class="btn btn-sm btn-danger btn-padam"
                                    data-nota-id="<?= $n['id'] ?>"
                                    data-nama="<?= htmlspecialchars($n['nama_fail']) ?>">
                                🗑 Padam
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<script src="../assets/js/app.js"></script>
<script>
// Upload via AJAX
document.getElementById('form-upload').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const msgDiv   = document.getElementById('upload-msg');
    msgDiv.innerHTML = '<div class="alert alert-info">Sedang menghantar...</div>';

    csrfFetch('../api/upload.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                msgDiv.innerHTML = '<div class="alert alert-success">✅ ' + data.message + '</div>';
                this.reset();
                // Tambah row baharu ke jadual tanpa refresh
                const tbody = document.querySelector('#nota-table tbody');
                if (tbody) {
                    const tr = document.createElement('tr');
                    tr.id = 'row-nota-' + data.nota_id;
                    tr.innerHTML = `
                        <td><span class="badge badge-new">Baru</span> ${data.nama_fail}</td>
                        <td><small>—</small></td>
                        <td><small>${data.tarikh}</small></td>
                        <td>
                            <button class="btn btn-sm btn-danger btn-padam"
                                    data-nota-id="${data.nota_id}"
                                    data-nama="${data.nama_fail}">
                                🗑 Padam
                            </button>
                        </td>`;
                    tbody.prepend(tr);
                    attachPadamHandler(tr.querySelector('.btn-padam'));
                }
            } else {
                msgDiv.innerHTML = '<div class="alert alert-danger">❌ ' + data.error + '</div>';
            }
        })
        .catch(() => {
            msgDiv.innerHTML = '<div class="alert alert-danger">❌ Ralat semasa menghantar fail.</div>';
        });
});

// Padam nota
function attachPadamHandler(btn) {
    btn.addEventListener('click', function() {
        const notaId = this.dataset.notaId;
        const nama   = this.dataset.nama;
        if (!confirm('Padam nota "' + nama + '"?\n\nTindakan ini tidak boleh dibatalkan.')) return;

        csrfFetch('../api/padam_nota.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ nota_id: parseInt(notaId) })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const row = document.getElementById('row-nota-' + notaId);
                if (row) row.remove();
            } else {
                alert('Gagal memadam: ' + (data.error || 'Ralat tidak diketahui.'));
            }
        });
    });
}

document.querySelectorAll('.btn-padam').forEach(attachPadamHandler);
</script>
</body>
</html>
