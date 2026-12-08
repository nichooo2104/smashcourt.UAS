<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_permission('laporan.view');

$startDate = $_GET['start'] ?? date('Y-m-d', strtotime('-30 days'));
$endDate = $_GET['end'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) $startDate = date('Y-m-d', strtotime('-30 days'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) $endDate = date('Y-m-d');

// Ringkasan pendapatan & booking pada rentang tanggal
$sumStmt = $pdo->prepare("
    SELECT
        COUNT(DISTINCT b.id) AS total_booking,
        COALESCE(SUM(CASE WHEN b.status IN ('dikonfirmasi','selesai') THEN b.durasi ELSE 0 END), 0) AS total_jam,
        COALESCE(SUM(CASE WHEN p.status = 'lunas' THEN p.jumlah ELSE 0 END), 0) AS total_pendapatan,
        COALESCE(SUM(CASE WHEN p.status = 'lunas' AND p.metode = 'tunai' THEN p.jumlah ELSE 0 END), 0) AS total_tunai,
        COALESCE(SUM(CASE WHEN p.status = 'lunas' AND p.metode != 'tunai' THEN p.jumlah ELSE 0 END), 0) AS total_nontunai
    FROM booking b
    LEFT JOIN pembayaran p ON p.booking_id = b.id
    WHERE b.tanggal BETWEEN ? AND ?
");
$sumStmt->execute([$startDate, $endDate]);
$summary = $sumStmt->fetch();

// Okupansi & pendapatan per lapangan
$courtStmt = $pdo->prepare("
    SELECT l.kode, l.nama, l.tipe_lantai,
           COUNT(b.id) AS jumlah_booking,
           COALESCE(SUM(CASE WHEN b.status IN ('dikonfirmasi','selesai') THEN b.durasi ELSE 0 END), 0) AS total_jam,
           COALESCE(SUM(CASE WHEN p.status = 'lunas' THEN p.jumlah ELSE 0 END), 0) AS pendapatan
    FROM lapangan l
    LEFT JOIN booking b ON b.lapangan_id = l.id AND b.tanggal BETWEEN ? AND ? AND b.status != 'dibatalkan'
    LEFT JOIN pembayaran p ON p.booking_id = b.id
    GROUP BY l.id, l.kode, l.nama, l.tipe_lantai
    ORDER BY l.kode ASC
");
$courtStmt->execute([$startDate, $endDate]);
$courtStats = $courtStmt->fetchAll();

// Detail transaksi lunas
$trxStmt = $pdo->prepare("
    SELECT p.*, b.kode_booking, b.nama_pemesan, b.tanggal, b.jam_mulai, b.jam_selesai, l.kode AS kode_lapangan
    FROM pembayaran p
    JOIN booking b ON b.id = p.booking_id
    JOIN lapangan l ON l.id = b.lapangan_id
    WHERE b.tanggal BETWEEN ? AND ? AND p.status = 'lunas'
    ORDER BY b.tanggal DESC, b.jam_mulai DESC
");
$trxStmt->execute([$startDate, $endDate]);
$transactions = $trxStmt->fetchAll();

$pageTitle = 'Laporan & Analitik';
$activeMenu = 'laporan';
require ROOT_PATH . '/includes/header.php';
?>

<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <a href="<?= e(url('modules/dashboard/index.php')) ?>">Dashboard</a>
      <i class="bi bi-chevron-right"></i>
      <span class="text-dark fw-semibold">Laporan</span>
    </div>
    <h1 class="sc-page-title">Laporan Keuangan &amp; Okupansi</h1>
    <p class="sc-page-subtitle">Analisis pendapatan, metode pembayaran, serta performa utilisasi tiap lapangan.</p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= e(url('modules/laporan/export_csv.php?start=' . $startDate . '&end=' . $endDate)) ?>" class="btn btn-outline-secondary">
      <i class="bi bi-download"></i> Export CSV
    </a>
    <button type="button" onclick="window.print()" class="btn btn-primary">
      <i class="bi bi-printer"></i> Cetak Laporan
    </button>
  </div>
</div>

<!-- Filter Periode -->
<div class="sc-card p-3 mb-4 no-print">
  <form method="GET" class="row g-2 align-items-end">
    <div class="col-md-3">
      <label class="form-label">Dari Tanggal</label>
      <input type="text" name="start" class="form-control js-datepicker" value="<?= e($startDate) ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label">Sampai Tanggal</label>
      <input type="text" name="end" class="form-control js-datepicker" value="<?= e($endDate) ?>">
    </div>
    <div class="col-auto">
      <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Terapkan Periode</button>
    </div>
  </form>
</div>

<!-- KPI Summary -->
<div class="row g-3 mb-4">
  <div class="col-md-3">
    <div class="sc-stat-card">
      <div class="sc-stat-label mb-1">Total Pendapatan Lunas</div>
      <div class="sc-stat-value text-success" style="font-size: 22px;"><?= format_rupiah($summary['total_pendapatan']) ?></div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="sc-stat-card">
      <div class="sc-stat-label mb-1">Pembayaran Tunai vs Non-Tunai</div>
      <div class="fw-bold small">Tunai: <?= format_rupiah($summary['total_tunai']) ?></div>
      <div class="fw-bold small text-primary">QRIS/Transfer: <?= format_rupiah($summary['total_nontunai']) ?></div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="sc-stat-card">
      <div class="sc-stat-label mb-1">Total Booking</div>
      <div class="sc-stat-value"><?= (int)$summary['total_booking'] ?></div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="sc-stat-card">
      <div class="sc-stat-label mb-1">Total Jam Terpakai</div>
      <div class="sc-stat-value"><?= (int)$summary['total_jam'] ?> Jam</div>
    </div>
  </div>
</div>

<!-- Performa Per Lapangan -->
<div class="sc-card mb-4">
  <div class="sc-card-header">
    <h5 class="sc-card-title">Ringkasan per Lapangan (<?= format_tanggal_id($startDate, false) ?> s/d <?= format_tanggal_id($endDate, false) ?>)</h5>
  </div>
  <div class="sc-table-wrap">
    <table class="table table-hover">
      <thead>
        <tr>
          <th>Lapangan</th>
          <th>Tipe Lantai</th>
          <th class="text-center">Jumlah Booking</th>
          <th class="text-center">Total Jam</th>
          <th class="text-end">Pendapatan Lunas</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($courtStats as $cs): ?>
        <tr>
          <td class="fw-bold"><?= e($cs['kode']) ?> — <?= e($cs['nama']) ?></td>
          <td><?= e($cs['tipe_lantai']) ?></td>
          <td class="text-center"><?= (int)$cs['jumlah_booking'] ?></td>
          <td class="text-center"><?= (int)$cs['total_jam'] ?> Jam</td>
          <td class="text-end fw-bold text-success"><?= format_rupiah($cs['pendapatan']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Rincian Transaksi -->
<div class="sc-card">
  <div class="sc-card-header">
    <h5 class="sc-card-title">Rincian Transaksi Lunas</h5>
  </div>
  <div class="sc-table-wrap p-3">
    <table class="table table-hover table-striped js-datatable w-100">
      <thead>
        <tr>
          <th>Tanggal Main</th>
          <th>Kode Booking</th>
          <th>Lapangan</th>
          <th>Pemesan</th>
          <th>Metode</th>
          <th class="text-end">Nominal</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($transactions as $tr): ?>
        <tr>
          <td><?= format_tanggal_id($tr['tanggal'], false) ?> (<?= format_jam($tr['jam_mulai']) ?>-<?= format_jam($tr['jam_selesai']) ?>)</td>
          <td class="fw-bold"><?= e($tr['kode_booking']) ?></td>
          <td><?= e($tr['kode_lapangan']) ?></td>
          <td><?= e($tr['nama_pemesan']) ?></td>
          <td><span class="badge bg-light text-dark border text-uppercase"><?= e($tr['metode']) ?></span></td>
          <td class="text-end fw-bold text-success"><?= format_rupiah($tr['jumlah']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require ROOT_PATH . '/includes/footer.php'; ?>

