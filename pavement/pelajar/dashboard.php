<?php
require_once '../db/session.php';
require_once '../db/config.php';
requireLogin('pelajar');

$db          = getDB();
$pelajar_id  = $_SESSION['user_id'];

// Ambil semua topik + bilangan nota per topik
$topik_list = $db->query("
    SELECT t.*, COUNT(n.id) AS jumlah_nota
    FROM topik t
    LEFT JOIN nota n ON n.topik_id = t.id
    GROUP BY t.id
    ORDER BY t.urutan
")->fetchAll();

// Ambil semua nota dengan status baca pelajar ini
$nota_list = $db->prepare("
    SELECT n.id, n.nama_fail, n.path_fail, n.tarikh_upload, n.topik_id,
           IFNULL(ns.sudah_baca, 0) AS sudah_baca
    FROM nota n
    LEFT JOIN nota_status ns ON ns.nota_id = n.id AND ns.pelajar_id = ?
    ORDER BY n.topik_id, n.tarikh_upload DESC
");
$nota_list->execute([$pelajar_id]);
$semua_nota = $nota_list->fetchAll();

// Susun nota mengikut topik
$nota_by_topik = [];
foreach ($semua_nota as $n) {
    $nota_by_topik[$n['topik_id']][] = $n;
}

// Kira progress keseluruhan
$total_nota  = count($semua_nota);
$total_baca  = count(array_filter($semua_nota, fn($n) => $n['sudah_baca']));
$peratus     = $total_nota > 0 ? round(($total_baca / $total_nota) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modul & Nota — Pavement Engineering</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<nav class="navbar">
    <div class="navbar-brand">🛣️ Pavement Engineering</div>
    <div class="navbar-right">
        <a href="kalkulator.php" class="btn btn-sm btn-outline">🧮 Kalkulator</a>
        <span class="badge badge-pelajar">Pelajar</span>
        <span class="navbar-name"><?= htmlspecialchars($_SESSION['nama']) ?></span>
        <a href="../logout.php" class="btn btn-sm btn-outline">Log Keluar</a>
    </div>
</nav>

<div class="container">
    <h2 class="page-title">Modul & Nota Kuliah</h2>

    <!-- Bar Progress Keseluruhan -->
    <div class="card progress-card">
        <div class="progress-label">
            <span>Kemajuan Pembelajaran</span>
            <span class="progress-pct"><?= $peratus ?>%</span>
        </div>
        <div class="progress-bar-track">
            <div class="progress-bar-fill" style="width: <?= $peratus ?>%"></div>
        </div>
        <small class="text-muted"><?= $total_baca ?> / <?= $total_nota ?> nota dibaca</small>
    </div>

    <!-- Senarai Topik -->
    <?php if (empty($topik_list)): ?>
        <div class="card">
            <div class="card-body">
                <p class="text-muted text-center">Tiada topik lagi. Sila tunggu pensyarah upload nota.</p>
            </div>
        </div>
    <?php endif; ?>

    <?php foreach ($topik_list as $topik): ?>
    <div class="card topik-card">
        <div class="card-header topik-header" data-topik="<?= $topik['id'] ?>">
            <div class="topik-info">
                <span class="topik-num"><?= $topik['urutan'] ?></span>
                <div>
                    <strong><?= htmlspecialchars($topik['tajuk']) ?></strong>
                    <small class="text-muted"> — <?= htmlspecialchars($topik['kategori']) ?></small>
                </div>
            </div>
            <div class="topik-meta">
                <span class="badge"><?= $topik['jumlah_nota'] ?> nota</span>
                <span class="toggle-icon">▼</span>
            </div>
        </div>

        <div class="topik-nota-list" id="topik-<?= $topik['id'] ?>">
            <?php if (empty($nota_by_topik[$topik['id']])): ?>
                <div class="nota-empty">Tiada nota untuk topik ini lagi.</div>
            <?php else: ?>
                <?php foreach ($nota_by_topik[$topik['id']] as $nota): ?>
                <div class="nota-item <?= $nota['sudah_baca'] ? 'sudah-baca' : '' ?>" id="nota-row-<?= $nota['id'] ?>">
                    <div class="nota-left">
                        <span class="nota-icon">📄</span>
                        <div>
                            <div class="nota-nama"><?= htmlspecialchars($nota['nama_fail']) ?></div>
                            <small class="text-muted">
                                Dimuat naik: <?= date('d M Y', strtotime($nota['tarikh_upload'])) ?>
                            </small>
                        </div>
                    </div>
                    <div class="nota-actions">
                        <a href="../api/muat_turun.php?id=<?= $nota['id'] ?>"
                           class="btn btn-sm btn-primary"
                           target="_blank">⬇ Muat Turun</a>
                        <button class="btn btn-sm <?= $nota['sudah_baca'] ? 'btn-success' : 'btn-outline' ?> btn-baca"
                                data-nota-id="<?= $nota['id'] ?>"
                                data-baca="<?= $nota['sudah_baca'] ?>">
                            <?= $nota['sudah_baca'] ? '✅ Sudah Baca' : '○ Tandai Baca' ?>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>

</div><!-- end container -->

<script src="../assets/js/app.js"></script>
<script>
// Toggle topik expand/collapse
document.querySelectorAll('.topik-header').forEach(header => {
    header.addEventListener('click', function() {
        const topikId = this.dataset.topik;
        const list    = document.getElementById('topik-' + topikId);
        const icon    = this.querySelector('.toggle-icon');
        list.classList.toggle('collapsed');
        icon.textContent = list.classList.contains('collapsed') ? '▶' : '▼';
    });
});

// Tandakan sudah baca
document.querySelectorAll('.btn-baca').forEach(btn => {
    btn.addEventListener('click', function() {
        const notaId  = this.dataset.notaId;
        const semasa  = parseInt(this.dataset.baca);
        const baharu  = semasa === 1 ? 0 : 1;

        fetch('../api/tandakan_baca.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ nota_id: notaId, sudah_baca: baharu })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                this.dataset.baca = baharu;
                const row = document.getElementById('nota-row-' + notaId);
                if (baharu === 1) {
                    this.textContent = '✅ Sudah Baca';
                    this.classList.replace('btn-outline', 'btn-success');
                    row.classList.add('sudah-baca');
                } else {
                    this.textContent = '○ Tandai Baca';
                    this.classList.replace('btn-success', 'btn-outline');
                    row.classList.remove('sudah-baca');
                }
                // Kemaskini bar progress
                updateProgress();
            }
        });
    });
});

function updateProgress() {
    const semua = document.querySelectorAll('.btn-baca').length;
    const baca  = document.querySelectorAll('.btn-baca[data-baca="1"]').length;
    const pct   = semua > 0 ? Math.round((baca / semua) * 100) : 0;
    document.querySelector('.progress-bar-fill').style.width = pct + '%';
    document.querySelector('.progress-pct').textContent = pct + '%';
    document.querySelector('.progress-card small').textContent =
        baca + ' / ' + semua + ' nota dibaca';
}
</script>
</body>
</html>
