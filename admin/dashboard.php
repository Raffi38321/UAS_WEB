<?php
require_once '../config.php';

requireAdmin();

$db = getDB();

// Handle update status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
  $lid    = intval($_POST['laporan_id']);
  $status = sanitize($_POST['status']);
  $cat    = sanitize($_POST['catatan'] ?? '');
  $valid  = ['menunggu','diproses','selesai','ditolak'];
  if (in_array($status, $valid) && $lid) {
    $stmt = $db->prepare("UPDATE laporan SET status=?, catatan_admin=?" . ($status==='selesai' ? ", tanggal_selesai=NOW()" : "") . " WHERE id=?");
    $stmt->execute([$status, $cat, $lid]);
    $strack = $db->prepare("INSERT INTO tracking (laporan_id,status_baru,keterangan,diubah_oleh) VALUES (?,?,?,?)");
    $strack->execute([$lid, $status, $cat ?: 'Status diperbarui oleh admin', $_SESSION['admin_nama']]);
  }
  header('Location: dashboard.php');
  exit;
}

// Stats
$stats = [
  'total'    => $db->query("SELECT COUNT(*) FROM laporan")->fetchColumn(),
  'menunggu' => $db->query("SELECT COUNT(*) FROM laporan WHERE status='menunggu'")->fetchColumn(),
  'diproses' => $db->query("SELECT COUNT(*) FROM laporan WHERE status='diproses'")->fetchColumn(),
  'selesai'  => $db->query("SELECT COUNT(*) FROM laporan WHERE status='selesai'")->fetchColumn(),
  'darurat'  => $db->query("SELECT COUNT(*) FROM laporan WHERE tingkat_keparahan='darurat' AND status!='selesai'")->fetchColumn(),
];

// Filter
$where = '1=1';
$params = [];
$f_status = $_GET['status'] ?? '';
$f_kep    = $_GET['kep'] ?? '';
$f_cari   = $_GET['cari'] ?? '';
if ($f_status) { $where .= " AND status=?"; $params[] = $f_status; }
if ($f_kep)    { $where .= " AND tingkat_keparahan=?"; $params[] = $f_kep; }
if ($f_cari)   { $where .= " AND (kode_laporan LIKE ? OR nama_pelapor LIKE ? OR alamat LIKE ?)"; $params[] = "%$f_cari%"; $params[] = "%$f_cari%"; $params[] = "%$f_cari%"; }

// Pagination
$perPage = 10;
$page = max(1, intval($_GET['p'] ?? 1));
$offset = ($page - 1) * $perPage;
$total_filter = $db->prepare("SELECT COUNT(*) FROM laporan WHERE $where");
$total_filter->execute($params);
$total_rows = $total_filter->fetchColumn();
$total_pages = ceil($total_rows / $perPage);

$stmt = $db->prepare("SELECT * FROM laporan WHERE $where ORDER BY tanggal_laporan DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$laporans = $stmt->fetchAll();

// Chart data: last 7 days
$chartDays = []; $chartCount = [];
for ($i = 6; $i >= 0; $i--) {
  $d = date('Y-m-d', strtotime("-$i days"));
  $chartDays[] = date('d/m', strtotime("-$i days"));
  $r = $db->prepare("SELECT COUNT(*) FROM laporan WHERE DATE(tanggal_laporan)=?");
  $r->execute([$d]);
  $chartCount[] = $r->fetchColumn();
}

// Chart jenis
$jenisData = $db->query("SELECT jenis_sampah, COUNT(*) as c FROM laporan GROUP BY jenis_sampah")->fetchAll();
$jenisLabels = array_column($jenisData, 'jenis_sampah');
$jenisCounts = array_column($jenisData, 'c');

// Chart status
$statusData = $db->query("SELECT status, COUNT(*) as c FROM laporan GROUP BY status")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Admin — LaporSampah</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
  <style>
    :root {
      --hijau: #16a34a; --hijau-m: #22c55e; --hijau-g: #14532d;
      --kuning: #f59e0b; --merah: #ef4444; --biru: #3b82f6; --ungu: #7c3aed;
      --bg: #f0fdf4; --card: #ffffff;
      --border: #d1fae5; --teks: #1a2e1a; --abu: #6b7280;
      --sidebar-w: 240px;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg); color: var(--teks); display: flex; min-height: 100vh; }

    /* SIDEBAR */
    .sidebar {
      width: var(--sidebar-w); background: var(--hijau-g);
      position: fixed; top: 0; left: 0; height: 100vh;
      display: flex; flex-direction: column;
      box-shadow: 4px 0 24px rgba(0,0,0,0.15);
      z-index: 200;
    }
    .sidebar-brand {
      padding: 20px 20px 16px;
      border-bottom: 1px solid rgba(255,255,255,0.08);
      display: flex; align-items: center; gap: 10px;
    }
    .brand-icon {
      width: 38px; height: 38px; border-radius: 10px;
      background: var(--hijau-m); display: flex; align-items: center;
      justify-content: center; font-size: 1.2rem; flex-shrink: 0;
    }
    .brand-name { font-weight: 800; color: #fff; font-size: 0.95rem; line-height: 1.2; }
    .brand-sub { color: #86efac; font-size: 0.7rem; font-weight: 500; }
    .sidebar-nav { flex: 1; padding: 12px 0; overflow-y: auto; }
    .nav-section { padding: 10px 20px 6px; font-size: 0.68rem; font-weight: 700; color: #4b7c4b; letter-spacing: 1.5px; text-transform: uppercase; }
    .nav-item a {
      display: flex; align-items: center; gap: 10px;
      padding: 10px 20px; color: #86efac; text-decoration: none;
      font-weight: 600; font-size: 0.88rem; transition: all 0.2s;
      border-left: 3px solid transparent;
    }
    .nav-item a:hover, .nav-item a.aktif {
      background: rgba(255,255,255,0.08); color: #fff;
      border-left-color: var(--hijau-m);
    }
    .nav-item a i { width: 18px; text-align: center; }
    .sidebar-foot {
      padding: 16px 20px;
      border-top: 1px solid rgba(255,255,255,0.08);
    }
    .sidebar-foot .admin-name { color: #fff; font-weight: 700; font-size: 0.88rem; }
    .sidebar-foot .admin-role { color: #86efac; font-size: 0.76rem; }
    .btn-logout {
      display: block; width: 100%; margin-top: 8px;
      padding: 8px; background: rgba(239,68,68,0.15);
      border: 1px solid rgba(239,68,68,0.3);
      border-radius: 8px; color: #fca5a5; text-align: center;
      text-decoration: none; font-size: 0.82rem; font-weight: 700;
      transition: all 0.2s;
    }
    .btn-logout:hover { background: rgba(239,68,68,0.25); color: #fff; }

    /* MAIN */
    .main { margin-left: var(--sidebar-w); flex: 1; display: flex; flex-direction: column; }
    .topbar {
      background: #fff; padding: 14px 28px;
      border-bottom: 1px solid var(--border);
      display: flex; align-items: center; justify-content: space-between;
      position: sticky; top: 0; z-index: 100;
    }
    .topbar h1 { font-size: 1.1rem; font-weight: 800; color: var(--teks); }
    .topbar-right { display: flex; align-items: center; gap: 12px; }
    .topbar-date { font-size: 0.82rem; color: var(--abu); font-family: 'Space Mono', monospace; }
    .badge-notif {
      background: var(--merah); color: #fff;
      border-radius: 50px; padding: 3px 10px;
      font-size: 0.75rem; font-weight: 700;
    }

    /* CONTENT */
    .content { padding: 28px; flex: 1; }

    /* STAT CARDS */
    .stats-grid {
      display: grid; grid-template-columns: repeat(4,1fr); gap: 16px; margin-bottom: 24px;
    }
    .stat-card {
      background: var(--card); border-radius: 14px;
      padding: 20px; border: 1px solid var(--border);
      box-shadow: 0 2px 12px rgba(22,163,74,0.06);
      position: relative; overflow: hidden;
    }
    .stat-card::after {
      content: '';
      position: absolute; bottom: 0; left: 0; right: 0; height: 3px;
    }
    .stat-card.c1::after { background: var(--biru); }
    .stat-card.c2::after { background: var(--kuning); }
    .stat-card.c3::after { background: var(--hijau); }
    .stat-card.c4::after { background: var(--merah); }
    .stat-icon {
      width: 42px; height: 42px; border-radius: 12px;
      display: flex; align-items: center; justify-content: center;
      font-size: 1.1rem; margin-bottom: 12px;
    }
    .c1 .stat-icon { background: #dbeafe; }
    .c2 .stat-icon { background: #fef3c7; }
    .c3 .stat-icon { background: #dcfce7; }
    .c4 .stat-icon { background: #fee2e2; }
    .stat-val { font-size: 1.8rem; font-weight: 800; color: var(--teks); line-height: 1; }
    .stat-label { font-size: 0.8rem; color: var(--abu); font-weight: 600; margin-top: 4px; }
    .stat-delta { font-size: 0.76rem; font-weight: 700; margin-top: 6px; }
    .stat-delta.up { color: var(--hijau); }
    .stat-delta.warn { color: var(--kuning); }

    /* CHARTS ROW */
    .charts-row { display: grid; grid-template-columns: 2fr 1fr; gap: 16px; margin-bottom: 24px; }
    .chart-card {
      background: var(--card); border-radius: 14px;
      border: 1px solid var(--border);
      box-shadow: 0 2px 12px rgba(22,163,74,0.06);
      padding: 20px;
    }
    .chart-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; }
    .chart-header h3 { font-size: 0.95rem; font-weight: 800; }
    .chart-header .sub { font-size: 0.76rem; color: var(--abu); }
    canvas { max-height: 240px; }

    /* TABLE */
    .table-card {
      background: var(--card); border-radius: 14px;
      border: 1px solid var(--border);
      box-shadow: 0 2px 12px rgba(22,163,74,0.06);
      overflow: hidden;
    }
    .table-header {
      padding: 16px 20px;
      border-bottom: 1px solid var(--border);
      display: flex; align-items: center; justify-content: space-between;
    }
    .table-header h3 { font-size: 0.95rem; font-weight: 800; }
    .filter-row {
      display: flex; gap: 8px; padding: 12px 20px;
      background: #f8fff8; border-bottom: 1px solid var(--border);
      flex-wrap: wrap; align-items: center;
    }
    .filter-row select, .filter-row input {
      padding: 6px 12px; border: 1.5px solid var(--border);
      border-radius: 8px; font-family: inherit; font-size: 0.82rem;
      background: #fff; outline: none;
    }
    .filter-row select:focus, .filter-row input:focus { border-color: var(--hijau); }
    .btn-filter {
      padding: 6px 14px; background: var(--hijau); color: #fff;
      border: none; border-radius: 8px; font-family: inherit;
      font-weight: 700; font-size: 0.82rem; cursor: pointer;
    }
    table { width: 100%; border-collapse: collapse; }
    th {
      background: #f0fdf4; padding: 10px 16px;
      font-size: 0.76rem; font-weight: 700; color: var(--abu);
      text-align: left; text-transform: uppercase; letter-spacing: 0.5px;
      border-bottom: 1px solid var(--border);
    }
    td {
      padding: 11px 16px; border-bottom: 1px solid #f0fdf4;
      font-size: 0.85rem; vertical-align: middle;
    }
    tr:hover td { background: #f8fff8; }
    .kode-cell { font-family: 'Space Mono', monospace; font-size: 0.8rem; font-weight: 700; color: var(--hijau-g); }
    .badge-status {
      display: inline-flex; align-items: center; gap: 5px;
      padding: 3px 10px; border-radius: 50px;
      font-size: 0.75rem; font-weight: 700;
    }
    .bs-menunggu { background: #fef3c7; color: #92400e; }
    .bs-diproses  { background: #dbeafe; color: #1e40af; }
    .bs-selesai   { background: #dcfce7; color: #166534; }
    .bs-ditolak   { background: #fee2e2; color: #991b1b; }
    .badge-kep {
      display: inline-flex; align-items: center; gap: 4px;
      padding: 2px 8px; border-radius: 50px;
      font-size: 0.72rem; font-weight: 700;
    }
    .bk-ringan  { background: #dcfce7; color: #166534; }
    .bk-sedang  { background: #fef3c7; color: #92400e; }
    .bk-berat   { background: #fee2e2; color: #991b1b; }
    .bk-darurat { background: #ede9fe; color: #5b21b6; }
    .btn-detail {
      padding: 5px 12px; background: var(--hijau);
      color: #fff; border: none; border-radius: 7px;
      font-size: 0.78rem; font-weight: 700; cursor: pointer;
      text-decoration: none; display: inline-block;
      transition: all 0.2s;
    }
    .btn-detail:hover { background: var(--hijau-g); }
    .pagination {
      display: flex; gap: 6px; padding: 16px 20px; justify-content: flex-end;
    }
    .page-btn {
      padding: 5px 12px; border-radius: 7px;
      border: 1.5px solid var(--border);
      background: #fff; font-size: 0.82rem; font-weight: 700;
      cursor: pointer; transition: all 0.2s; text-decoration: none; color: var(--teks);
    }
    .page-btn.aktif, .page-btn:hover { background: var(--hijau); color: #fff; border-color: var(--hijau); }

    /* MODAL */
    .modal-overlay {
      display: none; position: fixed; inset: 0;
      background: rgba(0,0,0,0.5); backdrop-filter: blur(4px);
      z-index: 500; align-items: center; justify-content: center;
      padding: 24px;
    }
    .modal-overlay.show { display: flex; }
    .modal {
      background: #fff; border-radius: 20px;
      max-width: 580px; width: 100%; max-height: 90vh;
      overflow-y: auto; box-shadow: 0 24px 80px rgba(0,0,0,0.25);
    }
    .modal-header {
      padding: 20px 24px; border-bottom: 1px solid var(--border);
      display: flex; align-items: center; justify-content: space-between;
      position: sticky; top: 0; background: #fff; z-index: 1;
    }
    .modal-header h3 { font-size: 1rem; font-weight: 800; }
    .modal-close {
      width: 32px; height: 32px; border-radius: 50%;
      background: #f3f4f6; border: none; cursor: pointer;
      display: flex; align-items: center; justify-content: center;
      font-size: 0.9rem;
    }
    .modal-body { padding: 24px; }
    .detail-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 16px; }
    .detail-item .dl { font-size: 0.75rem; font-weight: 700; color: var(--abu); text-transform: uppercase; letter-spacing: 0.5px; }
    .detail-item .dv { font-size: 0.9rem; font-weight: 600; margin-top: 2px; }
    .foto-display { border-radius: 10px; overflow: hidden; border: 1px solid var(--border); margin-bottom: 16px; }
    .foto-display img { width: 100%; height: 200px; object-fit: cover; display: block; }
    .form-update { border-top: 1px solid var(--border); padding-top: 16px; margin-top: 4px; }
    .form-update label { font-weight: 700; font-size: 0.82rem; color: #374151; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px; display: block; }
    .form-update select, .form-update textarea {
      width: 100%; padding: 9px 13px;
      border: 1.5px solid var(--border); border-radius: 9px;
      font-family: inherit; font-size: 0.88rem; margin-bottom: 12px;
      outline: none;
    }
    .form-update select:focus, .form-update textarea:focus { border-color: var(--hijau); }
    .btn-update {
      padding: 10px 24px; background: var(--hijau); color: #fff;
      border: none; border-radius: 9px; font-family: inherit;
      font-weight: 800; font-size: 0.9rem; cursor: pointer;
    }

    @media (max-width: 900px) {
      .sidebar { transform: translateX(-100%); }
      .main { margin-left: 0; }
      .stats-grid { grid-template-columns: repeat(2,1fr); }
      .charts-row { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon">🗑️</div>
    <div>
      <div class="brand-name">LaporSampah</div>
      <div class="brand-sub">Panel Admin</div>
    </div>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-section">Utama</div>
    <div class="nav-item"><a href="dashboard.php" class="aktif"><i class="fa fa-tachometer-alt"></i> Dashboard</a></div>
    <div class="nav-item"><a href="dashboard.php?status=menunggu"><i class="fa fa-inbox"></i> Menunggu <span style="margin-left:auto;background:#f59e0b;color:#fff;border-radius:50px;padding:1px 8px;font-size:0.72rem;"><?= $stats['menunggu'] ?></span></a></div>
    <div class="nav-item"><a href="dashboard.php?status=diproses"><i class="fa fa-tools"></i> Diproses</a></div>
    <div class="nav-item"><a href="dashboard.php?status=selesai"><i class="fa fa-check-circle"></i> Selesai</a></div>
    <div class="nav-item"><a href="dashboard.php?kep=darurat"><i class="fa fa-exclamation-triangle"></i> Darurat <span style="margin-left:auto;background:#ef4444;color:#fff;border-radius:50px;padding:1px 8px;font-size:0.72rem;"><?= $stats['darurat'] ?></span></a></div>
    <div class="nav-section">Sistem</div>
    <div class="nav-item"><a href="../index.php" target="_blank"><i class="fa fa-external-link-alt"></i> Halaman Publik</a></div>
  </nav>
  <div class="sidebar-foot">
    <div class="admin-name">👤 <?= htmlspecialchars($_SESSION['admin_nama']) ?></div>
    <div class="admin-role">Administrator</div>
    <a href="logout.php" class="btn-logout">🚪 Keluar</a>
  </div>
</div>

<!-- MAIN -->
<div class="main">
  <div class="topbar">
    <h1><i class="fa fa-chart-line" style="color:var(--hijau);margin-right:8px;"></i>Dashboard Laporan Sampah</h1>
    <div class="topbar-right">
      <?php if ($stats['darurat'] > 0): ?>
        <span class="badge-notif">⚠️ <?= $stats['darurat'] ?> Darurat</span>
      <?php endif; ?>
      <div class="topbar-date"><?= date('d M Y, H:i') ?></div>
    </div>
  </div>

  <div class="content">

    <!-- STAT CARDS -->
    <div class="stats-grid">
      <div class="stat-card c1">
        <div class="stat-icon">📋</div>
        <div class="stat-val"><?= $stats['total'] ?></div>
        <div class="stat-label">Total Laporan</div>
        <div class="stat-delta up">Keseluruhan</div>
      </div>
      <div class="stat-card c2">
        <div class="stat-icon">⏳</div>
        <div class="stat-val"><?= $stats['menunggu'] ?></div>
        <div class="stat-label">Menunggu Tindak</div>
        <div class="stat-delta warn">Perlu perhatian</div>
      </div>
      <div class="stat-card c3">
        <div class="stat-icon">✅</div>
        <div class="stat-val"><?= $stats['selesai'] ?></div>
        <div class="stat-label">Berhasil Diselesaikan</div>
        <div class="stat-delta up">
          <?= $stats['total'] > 0 ? round($stats['selesai']/$stats['total']*100) : 0 ?>% Tingkat Keberhasilan
        </div>
      </div>
      <div class="stat-card c4">
        <div class="stat-icon">🚨</div>
        <div class="stat-val"><?= $stats['darurat'] ?></div>
        <div class="stat-label">Kasus Darurat Aktif</div>
        <div class="stat-delta" style="color:var(--merah);">Segera tangani!</div>
      </div>
    </div>

    <!-- CHARTS -->
    <div class="charts-row">
      <div class="chart-card">
        <div class="chart-header">
          <div>
            <h3>Tren Laporan</h3>
            <div class="sub">7 hari terakhir</div>
          </div>
        </div>
        <canvas id="chartTren"></canvas>
      </div>
      <div class="chart-card">
        <div class="chart-header">
          <div>
            <h3>Jenis Sampah</h3>
            <div class="sub">Distribusi</div>
          </div>
        </div>
        <canvas id="chartJenis"></canvas>
      </div>
    </div>

    <!-- TABLE -->
    <div class="table-card">
      <div class="table-header">
        <h3>📋 Daftar Laporan</h3>
        <small style="color:var(--abu);">Total: <?= $total_rows ?> laporan</small>
      </div>
      <form method="GET">
        <div class="filter-row">
          <input type="text" name="cari" placeholder="🔍 Cari nama/kode/alamat..." value="<?= htmlspecialchars($f_cari) ?>">
          <select name="status">
            <option value="">Semua Status</option>
            <option value="menunggu" <?= $f_status==='menunggu'?'selected':'' ?>>⏳ Menunggu</option>
            <option value="diproses" <?= $f_status==='diproses'?'selected':'' ?>>🔧 Diproses</option>
            <option value="selesai"  <?= $f_status==='selesai'?'selected':'' ?>>✅ Selesai</option>
            <option value="ditolak"  <?= $f_status==='ditolak'?'selected':'' ?>>❌ Ditolak</option>
          </select>
          <select name="kep">
            <option value="">Semua Keparahan</option>
            <option value="ringan"  <?= $f_kep==='ringan'?'selected':'' ?>>🟢 Ringan</option>
            <option value="sedang"  <?= $f_kep==='sedang'?'selected':'' ?>>🟡 Sedang</option>
            <option value="berat"   <?= $f_kep==='berat'?'selected':'' ?>>🔴 Berat</option>
            <option value="darurat" <?= $f_kep==='darurat'?'selected':'' ?>>🟣 Darurat</option>
          </select>
          <button type="submit" class="btn-filter">Filter</button>
          <?php if ($f_status||$f_kep||$f_cari): ?>
            <a href="dashboard.php" style="font-size:0.82rem;color:var(--abu);font-weight:700;">✕ Reset</a>
          <?php endif; ?>
        </div>
      </form>

      <table>
        <thead>
          <tr>
            <th>Kode</th>
            <th>Pelapor</th>
            <th>Jenis</th>
            <th>Keparahan</th>
            <th>Lokasi</th>
            <th>Status</th>
            <th>Tanggal</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($laporans)): ?>
          <tr><td colspan="8" style="text-align:center;color:var(--abu);padding:32px;">Tidak ada data laporan</td></tr>
          <?php else: foreach ($laporans as $l):
            $jenisIcon = ['organik'=>'🌿','anorganik'=>'♻️','b3'=>'☠️','campuran'=>'🗑️','bangkai'=>'💀'];
            $kepClass  = ['ringan'=>'bk-ringan','sedang'=>'bk-sedang','berat'=>'bk-berat','darurat'=>'bk-darurat'];
          ?>
          <tr>
            <td class="kode-cell"><?= htmlspecialchars($l['kode_laporan']) ?></td>
            <td>
              <div style="font-weight:600;"><?= htmlspecialchars($l['nama_pelapor']) ?></div>
              <?php if ($l['no_hp']): ?>
              <div style="font-size:0.76rem;color:var(--abu);"><?= htmlspecialchars($l['no_hp']) ?></div>
              <?php endif; ?>
            </td>
            <td><?= ($jenisIcon[$l['jenis_sampah']] ?? '') . ' ' . ucfirst($l['jenis_sampah']) ?></td>
            <td><span class="badge-kep <?= $kepClass[$l['tingkat_keparahan']] ?? '' ?>"><?= ucfirst($l['tingkat_keparahan']) ?></span></td>
            <td>
              <div style="font-size:0.83rem;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($l['alamat']) ?></div>
              <?php if ($l['kecamatan']): ?><div style="font-size:0.75rem;color:var(--abu);"><?= htmlspecialchars($l['kecamatan']) ?></div><?php endif; ?>
            </td>
            <td><span class="badge-status bs-<?= $l['status'] ?>"><?= ucfirst($l['status']) ?></span></td>
            <td style="font-size:0.78rem;color:var(--abu);white-space:nowrap;"><?= formatTanggal($l['tanggal_laporan']) ?></td>
            <td>
              <button class="btn-detail" onclick="openDetail(<?= htmlspecialchars(json_encode($l)) ?>)">Detail</button>
            </td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>

      <?php if ($total_pages > 1): ?>
      <div class="pagination">
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <a class="page-btn <?= $i===$page?'aktif':'' ?>" href="?<?= http_build_query(array_merge($_GET, ['p'=>$i])) ?>"><?= $i ?></a>
        <?php endfor; ?>
      </div>
      <?php endif; ?>
    </div>

  </div>
</div><!-- /main -->

<!-- MODAL DETAIL -->
<div class="modal-overlay" id="modalOverlay" onclick="if(event.target===this)closeModal()">
  <div class="modal" id="modalBox">
    <div class="modal-header">
      <h3 id="modalTitle">Detail Laporan</h3>
      <button class="modal-close" onclick="closeModal()">✕</button>
    </div>
    <div class="modal-body" id="modalBody"></div>
  </div>
</div>

<script>
// Charts
const ctx1 = document.getElementById('chartTren').getContext('2d');
new Chart(ctx1, {
  type: 'bar',
  data: {
    labels: <?= json_encode($chartDays) ?>,
    datasets: [{
      label: 'Laporan',
      data: <?= json_encode($chartCount) ?>,
      backgroundColor: 'rgba(22,163,74,0.15)',
      borderColor: '#16a34a',
      borderWidth: 2,
      borderRadius: 8,
    }]
  },
  options: {
    responsive: true, maintainAspectRatio: true,
    plugins: { legend: { display: false } },
    scales: {
      y: { beginAtZero: true, ticks: { stepSize: 1 }, grid: { color: '#f0fdf4' } },
      x: { grid: { display: false } }
    }
  }
});

const ctx2 = document.getElementById('chartJenis').getContext('2d');
new Chart(ctx2, {
  type: 'doughnut',
  data: {
    labels: <?= json_encode(array_map('ucfirst', $jenisLabels)) ?>,
    datasets: [{
      data: <?= json_encode($jenisCounts) ?>,
      backgroundColor: ['#22c55e','#3b82f6','#f59e0b','#ef4444','#7c3aed'],
      borderWidth: 2, borderColor: '#fff'
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { position: 'bottom', labels: { font: { size: 11, family: 'Plus Jakarta Sans' } } } },
    cutout: '65%'
  }
});

// Modal
function openDetail(data) {
  const jenisIcon = {organik:'🌿',anorganik:'♻️',b3:'☠️',campuran:'🗑️',bangkai:'💀'};
  const kepColor  = {ringan:'#16a34a',sedang:'#f59e0b',berat:'#ef4444',darurat:'#7c3aed'};
  document.getElementById('modalTitle').textContent = 'Laporan ' + data.kode_laporan;
  
  let fotoHtml = '';
  if (data.foto_laporan) {
    fotoHtml = `<div class="foto-display"><img src="../uploads/${data.foto_laporan}" alt="Foto laporan" onerror="this.style.display='none'"></div>`;
  }

  let mapHtml = '';
  if (data.latitude && data.longitude) {
    mapHtml = `<div style="border-radius:10px;overflow:hidden;border:1px solid #d1fae5;margin-bottom:16px;height:180px;">
      <iframe style="width:100%;height:100%;border:none;" src="https://www.openstreetmap.org/export/embed.html?bbox=${parseFloat(data.longitude)-0.005},${parseFloat(data.latitude)-0.005},${parseFloat(data.longitude)+0.005},${parseFloat(data.latitude)+0.005}&layer=mapnik&marker=${data.latitude},${data.longitude}"></iframe>
    </div>`;
  }

  document.getElementById('modalBody').innerHTML = `
    ${fotoHtml}
    <div class="detail-grid">
      <div class="detail-item"><div class="dl">Pelapor</div><div class="dv">${data.nama_pelapor}</div></div>
      <div class="detail-item"><div class="dl">No. HP</div><div class="dv">${data.no_hp || '-'}</div></div>
      <div class="detail-item"><div class="dl">Jenis</div><div class="dv">${(jenisIcon[data.jenis_sampah]||'') + ' ' + data.jenis_sampah}</div></div>
      <div class="detail-item"><div class="dl">Keparahan</div><div class="dv" style="color:${kepColor[data.tingkat_keparahan]};font-weight:800;">${data.tingkat_keparahan.toUpperCase()}</div></div>
      <div class="detail-item" style="grid-column:1/-1;"><div class="dl">Alamat</div><div class="dv">${data.alamat}</div></div>
      <div class="detail-item" style="grid-column:1/-1;"><div class="dl">Deskripsi</div><div class="dv" style="font-weight:400;line-height:1.6;">${data.deskripsi}</div></div>
      ${data.latitude ? `<div class="detail-item"><div class="dl">Koordinat GPS</div><div class="dv" style="font-family:'Space Mono',monospace;font-size:0.8rem;">${data.latitude}, ${data.longitude}</div></div>` : ''}
      <div class="detail-item"><div class="dl">Dilaporkan</div><div class="dv" style="font-size:0.82rem;">${data.tanggal_laporan}</div></div>
    </div>
    ${mapHtml}
    <div class="form-update">
      <form method="POST">
        <input type="hidden" name="action" value="update_status">
        <input type="hidden" name="laporan_id" value="${data.id}">
        <label>Update Status</label>
        <select name="status">
          <option value="menunggu" ${data.status==='menunggu'?'selected':''}>⏳ Menunggu</option>
          <option value="diproses"  ${data.status==='diproses'?'selected':''}>🔧 Diproses</option>
          <option value="selesai"   ${data.status==='selesai'?'selected':''}>✅ Selesai</option>
          <option value="ditolak"   ${data.status==='ditolak'?'selected':''}>❌ Ditolak</option>
        </select>
        <label>Catatan Admin</label>
        <textarea name="catatan" rows="3" placeholder="Keterangan penanganan, alasan penolakan, dll...">${data.catatan_admin || ''}</textarea>
        <button type="submit" class="btn-update">💾 Simpan Perubahan</button>
      </form>
    </div>
  `;
  document.getElementById('modalOverlay').classList.add('show');
}

function closeModal() {
  document.getElementById('modalOverlay').classList.remove('show');
}

document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });
</script>
</body>
</html>
