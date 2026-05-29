<?php
require_once 'config.php';

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
  if ($_POST['action'] === 'lapor') {
    $nama      = sanitize($_POST['nama'] ?? '');
    $hp        = sanitize($_POST['hp'] ?? '');
    $email     = sanitize($_POST['email'] ?? '');
    $jenis     = sanitize($_POST['jenis_sampah'] ?? '');
    $keparahan = sanitize($_POST['keparahan'] ?? '');
    $deskripsi = sanitize($_POST['deskripsi'] ?? '');
    $alamat    = sanitize($_POST['alamat'] ?? '');
    $lat       = floatval($_POST['lat'] ?? 0);
    $lng       = floatval($_POST['lng'] ?? 0);
    $kelurahan = sanitize($_POST['kelurahan'] ?? '');
    $kecamatan = sanitize($_POST['kecamatan'] ?? '');
    
    if (!$nama || !$deskripsi || !$alamat) {
      $error = 'Nama, deskripsi, dan alamat wajib diisi!';
    } else {
      $foto = null;
      if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $foto = uploadFoto($_FILES['foto'], 'laporan');
      }
      $kode = generateKodeLaporan();
      $db = getDB();
      $stmt = $db->prepare("INSERT INTO laporan (kode_laporan,nama_pelapor,no_hp,email_pelapor,jenis_sampah,tingkat_keparahan,deskripsi,alamat,latitude,longitude,kelurahan,kecamatan,foto_laporan,ip_address) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
      $stmt->execute([$kode,$nama,$hp,$email,$jenis,$keparahan,$deskripsi,$alamat,$lat,$lng,$kelurahan,$kecamatan,$foto,$_SERVER['REMOTE_ADDR']??'']);
      $lid = $db->lastInsertId();
      $strack = $db->prepare("INSERT INTO tracking (laporan_id,status_baru,keterangan,diubah_oleh) VALUES (?,?,?,?)");
      $strack->execute([$lid,'menunggu','Laporan diterima sistem','Sistem']);
      $success = "Laporan berhasil dikirim! Kode laporan Anda: <strong>{$kode}</strong>. Simpan kode ini untuk cek status.";
    }
  }
}

// Cek status
$tracking_data = null;
$cek_kode = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cek') {
  $cek_kode = strtoupper(sanitize($_POST['kode_laporan'] ?? ''));
  if ($cek_kode) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM laporan WHERE kode_laporan = ?");
    $stmt->execute([$cek_kode]);
    $tracking_data = $stmt->fetch();
    if ($tracking_data) {
      $stmt2 = $db->prepare("SELECT * FROM tracking WHERE laporan_id = ? ORDER BY created_at ASC");
      $stmt2->execute([$tracking_data['id']]);
      $tracking_data['history'] = $stmt2->fetchAll();
    }
  }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>LaporSampah — Sistem Pelaporan Sampah Liar</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root {
      --hijau: #16a34a;
      --hijau-muda: #22c55e;
      --hijau-gelap: #14532d;
      --kuning: #f59e0b;
      --merah: #ef4444;
      --abu: #6b7280;
      --putih: #ffffff;
      --bg: #f0fdf4;
      --card: #ffffff;
      --border: #d1fae5;
      --teks: #1a2e1a;
      --teks-2: #4b7c4b;
      --shadow: 0 4px 24px rgba(22,163,74,0.10);
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      background: var(--bg);
      color: var(--teks);
      min-height: 100vh;
    }

    /* NAVBAR */
    nav {
      background: var(--hijau-gelap);
      padding: 0 2rem;
      display: flex; align-items: center; justify-content: space-between;
      height: 64px;
      position: sticky; top: 0; z-index: 100;
      box-shadow: 0 2px 16px rgba(0,0,0,0.18);
    }
    .nav-brand {
      display: flex; align-items: center; gap: 10px;
      color: #fff; font-weight: 800; font-size: 1.2rem; letter-spacing: -0.5px;
      text-decoration: none;
    }
    .nav-brand .icon-wrap {
      width: 36px; height: 36px; border-radius: 10px;
      background: var(--hijau-muda);
      display: flex; align-items: center; justify-content: center;
      font-size: 1.1rem;
    }
    .nav-links { display: flex; gap: 8px; }
    .nav-links a {
      color: #bbf7d0; text-decoration: none; font-size: 0.88rem; font-weight: 600;
      padding: 6px 14px; border-radius: 8px; transition: all 0.2s;
    }
    .nav-links a:hover, .nav-links a.aktif {
      background: rgba(255,255,255,0.12); color: #fff;
    }

    /* HERO */
    .hero {
      background: linear-gradient(135deg, var(--hijau-gelap) 0%, #166534 60%, #15803d 100%);
      padding: 56px 2rem 48px;
      text-align: center;
      position: relative; overflow: hidden;
    }
    .hero::before {
      content: '';
      position: absolute; inset: 0;
      background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%2322c55e' fill-opacity='0.06'%3E%3Ccircle cx='30' cy='30' r='20'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    }
    .hero h1 {
      font-size: clamp(1.8rem, 4vw, 2.8rem);
      font-weight: 800; color: #fff;
      line-height: 1.2; margin-bottom: 12px;
      position: relative;
    }
    .hero h1 span { color: var(--hijau-muda); }
    .hero p {
      color: #bbf7d0; font-size: 1rem; max-width: 500px; margin: 0 auto 28px;
      position: relative;
    }
    .hero-stats {
      display: flex; gap: 24px; justify-content: center; flex-wrap: wrap;
      position: relative;
    }
    .stat-pill {
      background: rgba(255,255,255,0.12); backdrop-filter: blur(8px);
      border: 1px solid rgba(255,255,255,0.18);
      border-radius: 50px; padding: 8px 20px;
      color: #fff; font-weight: 700; font-size: 0.9rem;
      display: flex; align-items: center; gap: 8px;
    }
    .stat-pill i { color: var(--hijau-muda); }

    /* MAIN CONTAINER */
    .container { max-width: 1100px; margin: 0 auto; padding: 0 1.5rem; }

    /* TABS */
    .tab-wrap {
      background: #fff;
      border-bottom: 2px solid var(--border);
      position: sticky; top: 64px; z-index: 90;
    }
    .tabs {
      max-width: 1100px; margin: 0 auto;
      display: flex; gap: 0;
    }
    .tab-btn {
      padding: 14px 24px;
      border: none; background: none;
      font-family: 'Plus Jakarta Sans', sans-serif;
      font-size: 0.9rem; font-weight: 600;
      color: var(--abu); cursor: pointer;
      border-bottom: 3px solid transparent;
      margin-bottom: -2px; transition: all 0.2s;
      display: flex; align-items: center; gap: 8px;
    }
    .tab-btn:hover { color: var(--hijau); }
    .tab-btn.aktif { color: var(--hijau); border-bottom-color: var(--hijau); }

    /* SECTION */
    .section { padding: 40px 0; display: none; }
    .section.aktif { display: block; }

    /* FORM LAPOR */
    .form-grid {
      display: grid; grid-template-columns: 1fr 1fr; gap: 20px;
    }
    .form-grid.full { grid-template-columns: 1fr; }
    .card {
      background: var(--card);
      border-radius: 16px;
      box-shadow: var(--shadow);
      border: 1px solid var(--border);
      overflow: hidden;
    }
    .card-header {
      padding: 18px 24px;
      background: linear-gradient(90deg, #f0fdf4, #dcfce7);
      border-bottom: 1px solid var(--border);
      display: flex; align-items: center; gap: 10px;
    }
    .card-header h3 { font-size: 1rem; font-weight: 700; color: var(--hijau-gelap); }
    .card-header .badge {
      background: var(--hijau); color: #fff;
      border-radius: 50%; width: 26px; height: 26px;
      display: flex; align-items: center; justify-content: center;
      font-size: 0.75rem; font-weight: 700;
    }
    .card-body { padding: 24px; }

    .form-group { margin-bottom: 16px; }
    label {
      display: block; font-weight: 600; font-size: 0.85rem;
      color: var(--teks-2); margin-bottom: 6px;
    }
    label .wajib { color: var(--merah); }
    input, textarea, select {
      width: 100%; padding: 10px 14px;
      border: 1.5px solid #d1fae5;
      border-radius: 10px;
      font-family: inherit; font-size: 0.92rem;
      color: var(--teks); background: #f8fff8;
      transition: all 0.2s; outline: none;
    }
    input:focus, textarea:focus, select:focus {
      border-color: var(--hijau-muda);
      box-shadow: 0 0 0 3px rgba(34,197,94,0.12);
      background: #fff;
    }
    textarea { resize: vertical; min-height: 90px; }

    /* GPS BUTTON */
    .gps-wrap {
      display: flex; gap: 10px; align-items: flex-end;
    }
    .gps-wrap input { flex: 1; }
    .btn-gps {
      padding: 10px 16px;
      background: var(--hijau);
      color: #fff; border: none;
      border-radius: 10px; font-size: 0.85rem;
      font-weight: 700; cursor: pointer;
      white-space: nowrap; transition: all 0.2s;
      display: flex; align-items: center; gap: 6px;
    }
    .btn-gps:hover { background: var(--hijau-muda); }
    .btn-gps.loading { opacity: 0.7; pointer-events: none; }

    .gps-info {
      margin-top: 8px; padding: 10px 14px;
      background: #dcfce7; border-radius: 8px;
      font-size: 0.82rem; color: var(--hijau-gelap);
      display: none; align-items: center; gap: 8px;
    }
    .gps-info.show { display: flex; }

    /* MAP PREVIEW */
    #mapPreview {
      height: 220px; border-radius: 10px;
      border: 1.5px solid var(--border);
      background: #e8f5e9;
      display: flex; align-items: center; justify-content: center;
      color: var(--abu); font-size: 0.9rem; margin-top: 10px;
      overflow: hidden; position: relative;
    }
    #mapPreview.loaded { background: transparent; }
    #mapPreview iframe { width: 100%; height: 100%; border: none; }

    /* FOTO UPLOAD */
    .foto-upload {
      border: 2px dashed #a7f3d0;
      border-radius: 12px; padding: 32px;
      text-align: center; cursor: pointer;
      background: #f0fdf4; transition: all 0.2s;
      position: relative;
    }
    .foto-upload:hover, .foto-upload.dragover {
      border-color: var(--hijau-muda);
      background: #dcfce7;
    }
    .foto-upload input[type=file] {
      position: absolute; inset: 0; opacity: 0; cursor: pointer;
      width: 100%; height: 100%;
    }
    .foto-upload .upload-icon { font-size: 2.5rem; color: #86efac; margin-bottom: 10px; }
    .foto-upload p { color: var(--teks-2); font-size: 0.88rem; }
    .foto-preview { margin-top: 12px; display: flex; gap: 8px; flex-wrap: wrap; }
    .foto-preview img {
      width: 80px; height: 80px; object-fit: cover;
      border-radius: 8px; border: 2px solid var(--border);
    }

    /* SEVERITY RADIO */
    .severity-grid {
      display: grid; grid-template-columns: repeat(2,1fr); gap: 8px;
    }
    .severity-item input[type=radio] { display: none; }
    .severity-item label {
      display: flex; align-items: center; gap: 8px;
      padding: 10px 14px; border-radius: 10px;
      border: 2px solid var(--border);
      cursor: pointer; font-size: 0.88rem; font-weight: 600;
      transition: all 0.2s; background: #f8fff8;
    }
    .severity-item input:checked + label {
      border-color: var(--hijau-muda);
      background: #dcfce7; color: var(--hijau-gelap);
    }
    .severity-item label .dot {
      width: 10px; height: 10px; border-radius: 50%;
    }

    /* SUBMIT BTN */
    .btn-submit {
      width: 100%; padding: 14px;
      background: linear-gradient(135deg, var(--hijau), var(--hijau-muda));
      color: #fff; border: none; border-radius: 12px;
      font-family: inherit; font-size: 1rem; font-weight: 800;
      cursor: pointer; transition: all 0.3s;
      display: flex; align-items: center; justify-content: center; gap: 10px;
      box-shadow: 0 4px 16px rgba(34,197,94,0.30);
      letter-spacing: 0.3px;
    }
    .btn-submit:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 24px rgba(34,197,94,0.40);
    }

    /* ALERT */
    .alert {
      padding: 14px 18px; border-radius: 10px;
      margin-bottom: 20px; font-weight: 600; font-size: 0.9rem;
      display: flex; align-items: center; gap: 10px;
    }
    .alert-success { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
    .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }

    /* CEK STATUS */
    .cek-wrap {
      max-width: 600px; margin: 0 auto;
    }
    .cek-input-wrap {
      display: flex; gap: 10px; margin-bottom: 24px;
    }
    .cek-input-wrap input { flex: 1; font-size: 1rem; }
    .btn-cari {
      padding: 10px 24px;
      background: var(--hijau); color: #fff;
      border: none; border-radius: 10px;
      font-family: inherit; font-weight: 700; font-size: 0.9rem;
      cursor: pointer; transition: all 0.2s;
    }
    .btn-cari:hover { background: var(--hijau-gelap); }

    /* TRACKING RESULT */
    .tracking-card {
      background: #fff; border-radius: 16px;
      border: 1px solid var(--border);
      box-shadow: var(--shadow); overflow: hidden;
    }
    .tracking-header {
      padding: 20px 24px;
      background: linear-gradient(135deg, var(--hijau-gelap), #166534);
      color: #fff;
    }
    .tracking-header .kode { font-family: 'Space Mono', monospace; font-size: 1.1rem; }
    .tracking-header .status-badge {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 4px 14px; border-radius: 50px;
      font-size: 0.82rem; font-weight: 700; margin-top: 8px;
    }
    .status-menunggu { background: #fef3c7; color: #92400e; }
    .status-diproses { background: #dbeafe; color: #1e40af; }
    .status-selesai  { background: #dcfce7; color: #166534; }
    .status-ditolak  { background: #fee2e2; color: #991b1b; }

    .timeline {
      padding: 24px;
    }
    .timeline-item {
      display: flex; gap: 16px; margin-bottom: 24px;
      position: relative;
    }
    .timeline-item:not(:last-child)::after {
      content: '';
      position: absolute; left: 19px; top: 40px;
      width: 2px; bottom: -24px;
      background: var(--border);
    }
    .timeline-dot {
      width: 40px; height: 40px; border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      font-size: 0.9rem; flex-shrink: 0;
      border: 3px solid var(--border);
    }
    .timeline-dot.done { background: var(--hijau); border-color: var(--hijau); color: #fff; }
    .timeline-dot.pending { background: #e5e7eb; color: var(--abu); }
    .timeline-content h4 { font-size: 0.9rem; font-weight: 700; }
    .timeline-content p { font-size: 0.82rem; color: var(--abu); margin-top: 2px; }
    .timeline-content .time { font-family: 'Space Mono', monospace; font-size: 0.75rem; color: #9ca3af; margin-top: 4px; }

    /* INFO LAPORAN */
    .info-grid {
      display: grid; grid-template-columns: 1fr 1fr; gap: 12px; padding: 20px 24px;
      border-top: 1px solid var(--border);
    }
    .info-item { }
    .info-item .label { font-size: 0.75rem; color: var(--abu); font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
    .info-item .val { font-size: 0.9rem; font-weight: 600; color: var(--teks); margin-top: 2px; }

    /* RESPONSIVE */
    @media (max-width: 700px) {
      .form-grid { grid-template-columns: 1fr; }
      .hero { padding: 36px 1.2rem 32px; }
      .tabs { overflow-x: auto; }
      .tab-btn { white-space: nowrap; padding: 12px 16px; }
      .gps-wrap { flex-direction: column; }
      .btn-gps { width: 100%; justify-content: center; }
      .info-grid { grid-template-columns: 1fr; }
    }
  </style>
</head>
<body>

<nav>
  <a class="nav-brand" href="index.php">
    <span class="icon-wrap">🗑️</span>
    LaporSampah
  </a>
  <div class="nav-links">
    <a href="index.php" class="aktif"><i class="fa fa-home"></i> Beranda</a>
    <a href="admin/login.php"><i class="fa fa-lock"></i> Admin</a>
  </div>
</nav>

<div class="hero">
  <h1>Laporkan <span>Sampah Liar</span><br>di Sekitar Anda</h1>
  <p>Bersama wujudkan kota yang bersih dan sehat. Laporan Anda akan langsung ditindaklanjuti petugas.</p>
  <div class="hero-stats">
    <?php
    try {
      $db = getDB();
      $total = $db->query("SELECT COUNT(*) FROM laporan")->fetchColumn();
      $selesai = $db->query("SELECT COUNT(*) FROM laporan WHERE status='selesai'")->fetchColumn();
      $proses = $db->query("SELECT COUNT(*) FROM laporan WHERE status='diproses'")->fetchColumn();
    } catch(Exception $e) { $total=$selesai=$proses=0; }
    ?>
    <div class="stat-pill"><i class="fa fa-flag"></i> <?= $total ?> Laporan</div>
    <div class="stat-pill"><i class="fa fa-check-circle"></i> <?= $selesai ?> Diselesaikan</div>
    <div class="stat-pill"><i class="fa fa-spinner"></i> <?= $proses ?> Diproses</div>
  </div>
</div>

<div class="tab-wrap">
  <div class="tabs">
    <button class="tab-btn aktif" onclick="showTab('lapor',this)"><i class="fa fa-plus-circle"></i> Buat Laporan</button>
    <button class="tab-btn" onclick="showTab('cek',this)"><i class="fa fa-search"></i> Cek Status</button>
    <button class="tab-btn" onclick="showTab('panduan',this)"><i class="fa fa-book"></i> Panduan</button>
  </div>
</div>

<div class="container">

  <!-- ========== LAPOR ========== -->
  <div class="section aktif" id="sec-lapor">
    <div style="max-width:860px;margin:0 auto;">

    <?php if ($success): ?>
      <div class="alert alert-success"><i class="fa fa-check-circle"></i> <?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert alert-error"><i class="fa fa-exclamation-circle"></i> <?= $error ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" id="formLapor">
      <input type="hidden" name="action" value="lapor">

      <!-- DATA PELAPOR -->
      <div class="card" style="margin-bottom:20px;">
        <div class="card-header">
          <span class="badge">1</span>
          <h3>Data Pelapor</h3>
        </div>
        <div class="card-body">
          <div class="form-grid">
            <div class="form-group">
              <label>Nama Lengkap <span class="wajib">*</span></label>
              <input type="text" name="nama" placeholder="Nama Anda" required>
            </div>
            <div class="form-group">
              <label>No. HP / WhatsApp</label>
              <input type="tel" name="hp" placeholder="08xxxxxxxxxx">
            </div>
            <div class="form-group" style="grid-column:1/-1;">
              <label>Email (opsional)</label>
              <input type="email" name="email" placeholder="email@contoh.com">
            </div>
          </div>
        </div>
      </div>

      <!-- DETAIL SAMPAH -->
      <div class="card" style="margin-bottom:20px;">
        <div class="card-header">
          <span class="badge">2</span>
          <h3>Detail Sampah</h3>
        </div>
        <div class="card-body">
          <div class="form-grid">
            <div class="form-group">
              <label>Jenis Sampah <span class="wajib">*</span></label>
              <select name="jenis_sampah" required>
                <option value="">-- Pilih Jenis --</option>
                <option value="organik">🌿 Organik (sisa makanan, daun)</option>
                <option value="anorganik">♻️ Anorganik (plastik, logam)</option>
                <option value="b3">☠️ B3 (baterai, oli, kimia)</option>
                <option value="campuran">🗑️ Campuran</option>
                <option value="bangkai">💀 Bangkai Hewan</option>
              </select>
            </div>
            <div class="form-group">
              <label>Tingkat Keparahan <span class="wajib">*</span></label>
              <div class="severity-grid">
                <div class="severity-item">
                  <input type="radio" name="keparahan" id="kr1" value="ringan">
                  <label for="kr1"><span class="dot" style="background:#22c55e;"></span> Ringan</label>
                </div>
                <div class="severity-item">
                  <input type="radio" name="keparahan" id="kr2" value="sedang" checked>
                  <label for="kr2"><span class="dot" style="background:#f59e0b;"></span> Sedang</label>
                </div>
                <div class="severity-item">
                  <input type="radio" name="keparahan" id="kr3" value="berat">
                  <label for="kr3"><span class="dot" style="background:#ef4444;"></span> Berat</label>
                </div>
                <div class="severity-item">
                  <input type="radio" name="keparahan" id="kr4" value="darurat">
                  <label for="kr4"><span class="dot" style="background:#7c3aed;"></span> Darurat!</label>
                </div>
              </div>
            </div>
            <div class="form-group" style="grid-column:1/-1;">
              <label>Deskripsi Kondisi <span class="wajib">*</span></label>
              <textarea name="deskripsi" placeholder="Ceritakan kondisi sampah: ukuran tumpukan, sudah berapa lama, dampak yang dirasakan, dll..." required></textarea>
            </div>
          </div>
        </div>
      </div>

      <!-- LOKASI -->
      <div class="card" style="margin-bottom:20px;">
        <div class="card-header">
          <span class="badge">3</span>
          <h3><i class="fa fa-map-marker-alt" style="color:var(--hijau)"></i> Lokasi Sampah</h3>
        </div>
        <div class="card-body">
          <div class="form-group">
            <label>Alamat Lengkap <span class="wajib">*</span></label>
            <input type="text" name="alamat" id="alamatInput" placeholder="Jl. Siliwangi No. 5, RT 02/03" required>
          </div>
          <div class="form-grid">
            <div class="form-group">
              <label>Kelurahan</label>
              <input type="text" name="kelurahan" placeholder="Nama kelurahan">
            </div>
            <div class="form-group">
              <label>Kecamatan</label>
              <input type="text" name="kecamatan" placeholder="Nama kecamatan">
            </div>
          </div>
          <div class="form-group">
            <label><i class="fa fa-satellite"></i> Koordinat GPS (Otomatis)</label>
            <div class="gps-wrap">
              <input type="text" id="gpsDisplay" placeholder="Tekan tombol GPS untuk deteksi otomatis" readonly>
              <input type="hidden" name="lat" id="latInput">
              <input type="hidden" name="lng" id="lngInput">
              <button type="button" class="btn-gps" id="btnGPS" onclick="getGPS()">
                <i class="fa fa-crosshairs"></i> Deteksi GPS
              </button>
            </div>
            <div class="gps-info" id="gpsInfo">
              <i class="fa fa-check-circle"></i>
              <span id="gpsText">Lokasi terdeteksi</span>
            </div>
            <div id="mapPreview">
              <span><i class="fa fa-map" style="margin-right:6px;"></i>Peta akan muncul setelah GPS dideteksi</span>
            </div>
          </div>
        </div>
      </div>

      <!-- FOTO -->
      <div class="card" style="margin-bottom:24px;">
        <div class="card-header">
          <span class="badge">4</span>
          <h3><i class="fa fa-camera" style="color:var(--hijau)"></i> Foto Bukti</h3>
        </div>
        <div class="card-body">
          <div class="foto-upload" id="fotoZone">
            <input type="file" name="foto" id="fotoInput" accept="image/*" onchange="previewFoto(this)">
            <div class="upload-icon">📸</div>
            <p><strong>Klik atau seret foto ke sini</strong></p>
            <p style="color:#9ca3af;font-size:0.8rem;margin-top:4px;">JPG, PNG, WEBP • Maks. 5MB</p>
          </div>
          <div class="foto-preview" id="fotoPreview"></div>
        </div>
      </div>

      <button type="submit" class="btn-submit">
        <i class="fa fa-paper-plane"></i> Kirim Laporan Sekarang
      </button>
    </form>
    </div>
  </div><!-- /lapor -->

  <!-- ========== CEK STATUS ========== -->
  <div class="section" id="sec-cek">
    <div class="cek-wrap">
      <div class="card" style="margin-bottom:24px;">
        <div class="card-header">
          <span class="badge" style="background:var(--kuning);">🔍</span>
          <h3>Lacak Status Laporan</h3>
        </div>
        <div class="card-body">
          <form method="POST">
            <input type="hidden" name="action" value="cek">
            <p style="font-size:0.88rem;color:var(--abu);margin-bottom:14px;">Masukkan kode laporan yang Anda terima setelah mengirimkan laporan.</p>
            <div class="cek-input-wrap">
              <input type="text" name="kode_laporan" placeholder="Contoh: RPT-2026-0001" value="<?= htmlspecialchars($cek_kode) ?>" style="text-transform:uppercase;font-family:'Space Mono',monospace;font-size:1rem;">
              <button type="submit" class="btn-cari"><i class="fa fa-search"></i> Cari</button>
            </div>
          </form>
        </div>
      </div>

      <?php if ($cek_kode && !$tracking_data): ?>
        <div class="alert alert-error"><i class="fa fa-times-circle"></i> Kode laporan tidak ditemukan. Periksa kembali kode Anda.</div>
      <?php endif; ?>

      <?php if ($tracking_data): 
        $statusLabel = ['menunggu'=>'Menunggu','diproses'=>'Diproses','selesai'=>'Selesai','ditolak'=>'Ditolak'];
        $statusIcon  = ['menunggu'=>'⏳','diproses'=>'🔧','selesai'=>'✅','ditolak'=>'❌'];
        $jenis_label = ['organik'=>'Organik','anorganik'=>'Anorganik','b3'=>'B3/Limbah','campuran'=>'Campuran','bangkai'=>'Bangkai Hewan'];
        $kep_label   = ['ringan'=>'Ringan','sedang'=>'Sedang','berat'=>'Berat','darurat'=>'Darurat!'];
      ?>
      <div class="tracking-card">
        <div class="tracking-header">
          <div class="kode"><?= htmlspecialchars($tracking_data['kode_laporan']) ?></div>
          <div style="font-size:0.88rem;color:#86efac;margin-top:4px;"><?= htmlspecialchars($tracking_data['nama_pelapor']) ?></div>
          <div class="status-badge status-<?= $tracking_data['status'] ?>">
            <?= $statusIcon[$tracking_data['status']] ?> <?= $statusLabel[$tracking_data['status']] ?>
          </div>
        </div>

        <div class="info-grid">
          <div class="info-item">
            <div class="label">Jenis Sampah</div>
            <div class="val"><?= $jenis_label[$tracking_data['jenis_sampah']] ?? '-' ?></div>
          </div>
          <div class="info-item">
            <div class="label">Keparahan</div>
            <div class="val"><?= $kep_label[$tracking_data['tingkat_keparahan']] ?? '-' ?></div>
          </div>
          <div class="info-item" style="grid-column:1/-1;">
            <div class="label">Alamat</div>
            <div class="val"><?= htmlspecialchars($tracking_data['alamat']) ?></div>
          </div>
          <div class="info-item" style="grid-column:1/-1;">
            <div class="label">Deskripsi</div>
            <div class="val" style="font-weight:400;"><?= htmlspecialchars($tracking_data['deskripsi']) ?></div>
          </div>
          <?php if ($tracking_data['catatan_admin']): ?>
          <div class="info-item" style="grid-column:1/-1;">
            <div class="label">Catatan Petugas</div>
            <div class="val" style="color:var(--hijau-gelap);"><?= htmlspecialchars($tracking_data['catatan_admin']) ?></div>
          </div>
          <?php endif; ?>
        </div>

        <div class="timeline">
          <h4 style="font-size:0.9rem;color:var(--abu);font-weight:700;margin-bottom:16px;text-transform:uppercase;letter-spacing:0.5px;">Riwayat Penanganan</h4>
          <?php
          $steps = [
            'menunggu' => ['label'=>'Laporan Diterima','icon'=>'fa-inbox'],
            'diproses'  => ['label'=>'Sedang Diproses','icon'=>'fa-tools'],
            'selesai'   => ['label'=>'Penanganan Selesai','icon'=>'fa-check-double'],
          ];
          $statusOrder = ['menunggu','diproses','selesai'];
          $curIdx = array_search($tracking_data['status'], $statusOrder);
          foreach ($tracking_data['history'] as $hist):
            $sDone = true;
          ?>
          <div class="timeline-item">
            <div class="timeline-dot done">
              <i class="fa fa-check"></i>
            </div>
            <div class="timeline-content">
              <h4><?= $statusLabel[$hist['status_baru']] ?></h4>
              <?php if ($hist['keterangan']): ?>
              <p><?= htmlspecialchars($hist['keterangan']) ?></p>
              <?php endif; ?>
              <div class="time"><?= formatTanggal($hist['created_at']) ?> &bull; <?= htmlspecialchars($hist['diubah_oleh']) ?></div>
            </div>
          </div>
          <?php endforeach; ?>
          <?php if ($tracking_data['status'] === 'ditolak'): ?>
          <div class="timeline-item">
            <div class="timeline-dot" style="background:#fee2e2;border-color:#fca5a5;color:#ef4444;">
              <i class="fa fa-times"></i>
            </div>
            <div class="timeline-content">
              <h4 style="color:var(--merah);">Laporan Ditolak</h4>
              <?php if ($tracking_data['catatan_admin']): ?>
              <p><?= htmlspecialchars($tracking_data['catatan_admin']) ?></p>
              <?php endif; ?>
            </div>
          </div>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div><!-- /cek -->

  <!-- ========== PANDUAN ========== -->
  <div class="section" id="sec-panduan">
    <div style="max-width:700px;margin:0 auto;">
      <div class="card">
        <div class="card-header">
          <span class="badge" style="background:#7c3aed;">📖</span>
          <h3>Panduan Pelaporan</h3>
        </div>
        <div class="card-body">
          <div style="display:flex;flex-direction:column;gap:20px;">
            <?php
            $panduan = [
              ['🎯','Apa yang bisa dilaporkan?','Tumpukan sampah liar, TPS ilegal, pembuangan sampah sembarangan di sungai/jalan/lahan kosong, dan limbah berbahaya.'],
              ['📍','Aktifkan GPS','Gunakan tombol "Deteksi GPS" agar petugas dapat menemukan lokasi dengan tepat. Pastikan izin lokasi diaktifkan di browser Anda.'],
              ['📸','Foto yang baik','Ambil foto dari jarak yang cukup agar kondisi keseluruhan terlihat. Foto yang jelas mempercepat proses verifikasi.'],
              ['🔑','Simpan kode laporan','Setelah laporan terkirim, Anda akan mendapat kode unik (RPT-XXXX-XXXX). Gunakan kode ini untuk memantau status penanganan.'],
              ['⏱️','Waktu penanganan','Laporan "Darurat" ditangani dalam 1x24 jam. Laporan biasa dalam 3-5 hari kerja.'],
              ['📞','Pengaduan darurat','Untuk kondisi darurat (kebakaran akibat sampah, pencemaran air) segera hubungi: (0231) 208-000'],
            ];
            foreach ($panduan as [$icon,$judul,$isi]):
            ?>
            <div style="display:flex;gap:14px;align-items:flex-start;">
              <div style="font-size:1.6rem;flex-shrink:0;"><?= $icon ?></div>
              <div>
                <div style="font-weight:700;color:var(--teks);margin-bottom:4px;"><?= $judul ?></div>
                <div style="font-size:0.88rem;color:var(--abu);line-height:1.6;"><?= $isi ?></div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>

</div><!-- /container -->

<footer style="text-align:center;padding:32px 16px;background:var(--hijau-gelap);color:#86efac;font-size:0.82rem;margin-top:48px;">
  <p style="font-weight:700;color:#fff;margin-bottom:4px;">🗑️ LaporSampah — Sistem Pelaporan Sampah Liar</p>
  <p>Dinas Lingkungan Hidup &bull; <?= date('Y') ?></p>
</footer>

<script>
function showTab(id, btn) {
  document.querySelectorAll('.section').forEach(s => s.classList.remove('aktif'));
  document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('aktif'));
  document.getElementById('sec-'+id).classList.add('aktif');
  btn.classList.add('aktif');
}

// GPS Detection
function getGPS() {
  const btn = document.getElementById('btnGPS');
  btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Mendeteksi...';
  btn.classList.add('loading');
  
  if (!navigator.geolocation) {
    alert('Browser Anda tidak mendukung GPS'); btn.innerHTML = '<i class="fa fa-crosshairs"></i> Deteksi GPS'; btn.classList.remove('loading'); return;
  }
  navigator.geolocation.getCurrentPosition(
    pos => {
      const lat = pos.coords.latitude.toFixed(7);
      const lng = pos.coords.longitude.toFixed(7);
      document.getElementById('latInput').value = lat;
      document.getElementById('lngInput').value = lng;
      document.getElementById('gpsDisplay').value = lat + ', ' + lng;
      document.getElementById('gpsText').textContent = `Lat: ${lat}, Lng: ${lng} (akurasi: ${Math.round(pos.coords.accuracy)}m)`;
      document.getElementById('gpsInfo').classList.add('show');
      showMap(lat, lng);
      btn.innerHTML = '<i class="fa fa-check"></i> GPS Aktif';
      btn.style.background = '#16a34a';
      btn.classList.remove('loading');
    },
    err => {
      alert('Gagal deteksi GPS: ' + err.message);
      btn.innerHTML = '<i class="fa fa-crosshairs"></i> Deteksi GPS';
      btn.classList.remove('loading');
    },
    { enableHighAccuracy: true, timeout: 10000 }
  );
}

function showMap(lat, lng) {
  const map = document.getElementById('mapPreview');
  map.classList.add('loaded');
  map.innerHTML = `<iframe src="https://www.openstreetmap.org/export/embed.html?bbox=${parseFloat(lng)-0.005},${parseFloat(lat)-0.005},${parseFloat(lng)+0.005},${parseFloat(lat)+0.005}&layer=mapnik&marker=${lat},${lng}" allowfullscreen></iframe>`;
}

function previewFoto(input) {
  const preview = document.getElementById('fotoPreview');
  preview.innerHTML = '';
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = e => {
      const img = document.createElement('img');
      img.src = e.target.result;
      preview.appendChild(img);
    };
    reader.readAsDataURL(input.files[0]);
  }
}

// Drag and drop
const zone = document.getElementById('fotoZone');
['dragover','dragleave','drop'].forEach(evt => {
  zone.addEventListener(evt, e => { e.preventDefault(); });
});
zone.addEventListener('dragover', () => zone.classList.add('dragover'));
zone.addEventListener('dragleave', () => zone.classList.remove('dragover'));
zone.addEventListener('drop', e => {
  zone.classList.remove('dragover');
  const file = e.dataTransfer.files[0];
  if (file) {
    document.getElementById('fotoInput').files = e.dataTransfer.files;
    previewFoto(document.getElementById('fotoInput'));
  }
});

// Auto switch tab if cek status posted
<?php if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['action']) && $_POST['action']==='cek'): ?>
window.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.tab-btn')[1].click();
});
<?php endif; ?>
</script>
</body>
</html>
