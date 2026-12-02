<?php
require_once 'db/session.php';
require_once 'db/config.php';
requireLogin();

$db         = getDB();
$user_id    = $_SESSION['user_id'];
$role       = $_SESSION['role'];
$nama       = $_SESSION['nama'];

// ---- Data bergantung kepada role ----
if ($role === 'pensyarah') {

    $total_nota    = $db->query("SELECT COUNT(*) FROM nota")->fetchColumn();
    $total_pelajar = $db->query("SELECT COUNT(*) FROM users WHERE role='pelajar'")->fetchColumn();
    $total_topik   = $db->query("SELECT COUNT(*) FROM topik")->fetchColumn();

    // Nota paling terkini
    $nota_terkini = $db->query("
        SELECT n.nama_fail, t.tajuk, n.tarikh_upload
        FROM nota n
        JOIN topik t ON n.topik_id = t.id
        ORDER BY n.tarikh_upload DESC
        LIMIT 4
    ")->fetchAll();

} else {

    // Progress baca pelajar
    $total_nota  = $db->query("SELECT COUNT(*) FROM nota")->fetchColumn();
    $total_baca  = $db->prepare("
        SELECT COUNT(*) FROM nota_status WHERE pelajar_id = ? AND sudah_baca = 1
    ");
    $total_baca->execute([$user_id]);
    $total_baca  = $total_baca->fetchColumn();
    $peratus     = $total_nota > 0 ? round(($total_baca / $total_nota) * 100) : 0;

    // Topik yang belum ada nota dibaca
    $topik_belum = $db->prepare("
        SELECT t.tajuk, COUNT(n.id) AS jml_nota
        FROM topik t
        LEFT JOIN nota n ON n.topik_id = t.id
        LEFT JOIN nota_status ns ON ns.nota_id = n.id AND ns.pelajar_id = ? AND ns.sudah_baca = 1
        GROUP BY t.id
        HAVING jml_nota > 0 AND SUM(CASE WHEN ns.id IS NOT NULL THEN 1 ELSE 0 END) = 0
        ORDER BY t.urutan
        LIMIT 3
    ");
    $topik_belum->execute([$user_id]);
    $topik_belum = $topik_belum->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Pavement Engineering</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .hero {
            background: linear-gradient(135deg, #1d4ed8 0%, #1e3a8a 100%);
            color: #fff;
            border-radius: 10px;
            padding: 28px 32px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }
        .hero-text h2 { font-size: 22px; font-weight: 700; margin-bottom: 4px; }
        .hero-text p  { opacity: .85; font-size: 14px; }
        .hero-icon    { font-size: 56px; opacity: .9; }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }
        @media (max-width: 700px) { .feature-grid { grid-template-columns: 1fr 1fr; } }

        .feature-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 24px 20px;
            text-align: center;
            text-decoration: none;
            color: #1e293b;
            box-shadow: 0 1px 3px rgba(0,0,0,.08);
            transition: box-shadow .15s, transform .15s;
            display: block;
        }
        .feature-card:hover {
            box-shadow: 0 6px 20px rgba(29,78,216,.15);
            transform: translateY(-2px);
            text-decoration: none;
        }
        .feature-card .fc-icon { font-size: 36px; margin-bottom: 10px; }
        .feature-card .fc-title { font-size: 15px; font-weight: 600; margin-bottom: 4px; }
        .feature-card .fc-desc  { font-size: 12px; color: #64748b; }

        .progress-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 20px 24px;
            margin-bottom: 24px;
        }
        .progress-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        .progress-header h3 { font-size: 15px; font-weight: 600; }

        .activity-list { list-style: none; }
        .activity-list li {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 10px 0;
            border-bottom: 1px solid #e2e8f0;
            font-size: 13px;
        }
        .activity-list li:last-child { border-bottom: none; }
        .activity-dot {
            width: 8px; height: 8px;
            background: #1d4ed8;
            border-radius: 50%;
            margin-top: 5px;
            flex-shrink: 0;
        }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="navbar-brand">🛣️ Pavement Engineering</div>
    <div class="navbar-right">
        <span class="badge <?= $role === 'pensyarah' ? 'badge-pensyarah' : 'badge-pelajar' ?>">
            <?= ucfirst($role) ?>
        </span>
        <span class="navbar-name"><?= htmlspecialchars($nama) ?></span>
        <a href="logout.php" class="btn btn-sm btn-outline" style="color:#fff;border-color:rgba(255,255,255,.5)">Log Keluar</a>
    </div>
</nav>

<div class="container">

    <!-- Hero -->
    <div class="hero">
        <div class="hero-text">
            <h2>Selamat Datang, <?= htmlspecialchars(explode(' ', $nama)[0]) ?>! 👋</h2>
            <p>
                <?php if ($role === 'pensyarah'): ?>
                    Panel Pensyarah — urus nota kuliah dan pantau kandungan kursus.
                <?php else: ?>
                    Dashboard Pelajar — akses nota, kalkulator, dan jejak kemajuan anda.
                <?php endif; ?>
            </p>
        </div>
        <div class="hero-icon">🛣️</div>
    </div>

    <?php if ($role === 'pelajar'): ?>
    <!-- Progress Bar Pelajar -->
    <div class="progress-card">
        <div class="progress-header">
            <h3>Kemajuan Pembelajaran</h3>
            <strong style="color:#1d4ed8"><?= $peratus ?>%</strong>
        </div>
        <div class="progress-bar-track">
            <div class="progress-bar-fill" style="width:<?= $peratus ?>%"></div>
        </div>
        <small class="text-muted"><?= $total_baca ?> daripada <?= $total_nota ?> nota telah dibaca</small>
    </div>
    <?php endif; ?>

    <!-- Kad Statistik -->
    <div class="stats-grid" style="margin-bottom:24px">
        <?php if ($role === 'pensyarah'): ?>
        <div class="stat-card">
            <div class="stat-number"><?= $total_nota ?></div>
            <div class="stat-label">Jumlah Nota</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $total_topik ?></div>
            <div class="stat-label">Topik Kuliah</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $total_pelajar ?></div>
            <div class="stat-label">Pelajar Berdaftar</div>
        </div>
        <?php else: ?>
        <div class="stat-card">
            <div class="stat-number"><?= $total_nota ?></div>
            <div class="stat-label">Jumlah Nota</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $total_baca ?></div>
            <div class="stat-label">Nota Dibaca</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $peratus ?>%</div>
            <div class="stat-label">Kemajuan</div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Feature Cards -->
    <h3 style="font-size:15px;font-weight:600;margin-bottom:14px;color:#64748b;text-transform:uppercase;letter-spacing:.5px">
        Akses Pantas
    </h3>
    <div class="feature-grid">
        <?php if ($role === 'pensyarah'): ?>
        <a href="pensyarah/dashboard.php" class="feature-card">
            <div class="fc-icon">📤</div>
            <div class="fc-title">Upload Nota</div>
            <div class="fc-desc">Muat naik PDF kuliah mengikut topik</div>
        </a>
        <a href="pelajar/kalkulator.php" class="feature-card">
            <div class="fc-icon">🧮</div>
            <div class="fc-title">Kalkulator Marshall</div>
            <div class="fc-desc">Cuba kalkulator mix design</div>
        </a>
        <a href="pelajar/dashboard.php" class="feature-card">
            <div class="fc-icon">📚</div>
            <div class="fc-title">Lihat Sebagai Pelajar</div>
            <div class="fc-desc">Semak paparan modul pelajar</div>
        </a>
        <?php else: ?>
        <a href="pelajar/dashboard.php" class="feature-card">
            <div class="fc-icon">📚</div>
            <div class="fc-title">Modul & Nota</div>
            <div class="fc-desc">Semak dan muat turun nota kuliah</div>
        </a>
        <a href="pelajar/kalkulator.php" class="feature-card">
            <div class="fc-icon">🧮</div>
            <div class="fc-title">Kalkulator Marshall</div>
            <div class="fc-desc">Semak campuran asphalt anda</div>
        </a>
        <a href="pelajar/dashboard.php#topik-4" class="feature-card">
            <div class="fc-icon">🔬</div>
            <div class="fc-title">Makmal & Ujian</div>
            <div class="fc-desc">Nota topik makmal turapan</div>
        </a>
        <?php endif; ?>
    </div>

    <!-- Panel bawah: Activity / Topik Belum Baca -->
    <div class="two-col">

        <?php if ($role === 'pensyarah'): ?>
        <div class="card">
            <div class="card-header"><h3>📋 Nota Terbaru Dimuat Naik</h3></div>
            <div class="card-body" style="padding:0">
                <?php if (empty($nota_terkini)): ?>
                    <p class="text-muted" style="padding:16px">Tiada nota lagi.</p>
                <?php else: ?>
                <ul class="activity-list" style="padding:0 18px">
                    <?php foreach ($nota_terkini as $n): ?>
                    <li>
                        <div class="activity-dot"></div>
                        <div>
                            <div style="font-weight:500"><?= htmlspecialchars($n['nama_fail']) ?></div>
                            <small class="text-muted"><?= htmlspecialchars($n['tajuk']) ?> —
                                <?= date('d M Y, H:i', strtotime($n['tarikh_upload'])) ?>
                            </small>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>

        <?php else: ?>
        <div class="card">
            <div class="card-header"><h3>📌 Topik Belum Mula Dibaca</h3></div>
            <div class="card-body" style="padding:0">
                <?php if (empty($topik_belum)): ?>
                    <p class="text-muted" style="padding:16px">
                        <?= $total_nota > 0 ? '🎉 Tahniah! Semua topik telah dimulakan.' : 'Tiada nota lagi.' ?>
                    </p>
                <?php else: ?>
                <ul class="activity-list" style="padding:0 18px">
                    <?php foreach ($topik_belum as $t): ?>
                    <li>
                        <div class="activity-dot" style="background:#d97706"></div>
                        <div>
                            <div style="font-weight:500"><?= htmlspecialchars($t['tajuk']) ?></div>
                            <small class="text-muted"><?= $t['jml_nota'] ?> nota belum dibaca</small>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
                <div style="padding:12px 18px;border-top:1px solid #e2e8f0">
                    <a href="pelajar/dashboard.php" class="btn btn-primary btn-sm">Buka Semua Nota →</a>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Panduan Kursus -->
        <div class="card">
            <div class="card-header"><h3>📖 Topik Kursus</h3></div>
            <div class="card-body" style="padding:0">
                <ul class="activity-list" style="padding:0 18px">
                    <?php
                    $topik_all = $db->query("SELECT tajuk, kategori FROM topik ORDER BY urutan")->fetchAll();
                    foreach ($topik_all as $t):
                    ?>
                    <li>
                        <div class="activity-dot" style="background:#94a3b8"></div>
                        <div>
                            <div style="font-weight:500"><?= htmlspecialchars($t['tajuk']) ?></div>
                            <small class="text-muted"><?= htmlspecialchars($t['kategori']) ?></small>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

    </div><!-- end two-col -->
</div><!-- end container -->

<script src="assets/js/app.js"></script>
</body>
</html>
