<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_permission('dashboard.view');

$user = current_user();
$pageTitle = 'Dashboard';
$activeMenu = 'dashboard';

// Data berbeda sesuai role
if (is_admin()) {
    // Admin & Super Admin Stats
    $todayBookings = (int)$pdo->query("SELECT COUNT(*) FROM booking WHERE tanggal = CURDATE() AND status != 'dibatalkan'")->fetchColumn();
    $yesterdayBookings = (int)$pdo->query("SELECT COUNT(*) FROM booking WHERE tanggal = DATE_SUB(CURDATE(), INTERVAL 1 DAY) AND status != 'dibatalkan'")->fetchColumn();
    $diffToday = $todayBookings - $yesterdayBookings;

    $revMonth = (float)$pdo->query("SELECT COALESCE(SUM(jumlah), 0) FROM pembayaran WHERE status = 'lunas' AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())")->fetchColumn();
    $revLastMonth = (float)$pdo->query("SELECT COALESCE(SUM(jumlah), 0) FROM pembayaran WHERE status = 'lunas' AND MONTH(created_at) = MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) AND YEAR(created_at) = YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))")->fetchColumn();
    $revPct = $revLastMonth > 0 ? round((($revMonth - $revLastMonth) / $revLastMonth) * 100, 1) : 100;

    $activeCourts = (int)$pdo->query("SELECT COUNT(*) FROM lapangan WHERE status = 'aktif'")->fetchColumn();
    $totalCourts = (int)$pdo->query("SELECT COUNT(*) FROM lapangan")->fetchColumn();

    $totalMembers = (int)$pdo->query("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.slug = 'member'")->fetchColumn();

    // Grafik 14 hari pendapatan
    $revSeriesStmt = $pdo->query("
        SELECT DATE(b.tanggal) AS tgl, COALESCE(SUM(p.jumlah), 0) AS total
        FROM booking b
        JOIN pembayaran p ON p.booking_id = b.id AND p.status = 'lunas'
        WHERE b.tanggal >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
          AND b.tanggal <= CURDATE()
        GROUP BY DATE(b.tanggal)
        ORDER BY tgl ASC
    ");
    $revMap = [];
    foreach ($revSeriesStmt->fetchAll() as $r) {
        $revMap[$r['tgl']] = (int)$r['total'];
    }
    $revLabels = [];
    $revValues = [];
    for ($i = 13; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-{$i} days"));
        $revLabels[] = date('d M', strtotime($d));
        $revValues[] = $revMap[$d] ?? 0;
    }

    // Grafik status booking
    $statusStmt = $pdo->query("SELECT status, COUNT(*) AS cnt FROM booking GROUP BY status");
    $statusMap = ['pending' => 0, 'dikonfirmasi' => 0, 'selesai' => 0, 'dibatalkan' => 0];
    foreach ($statusStmt->fetchAll() as $sr) {
        $statusMap[$sr['status']] = (int)$sr['cnt'];
    }

    // Grafik okupansi per lapangan (total jam terjual 30 hari terakhir)
    $occStmt = $pdo->query("
        SELECT l.kode, l.nama, COALESCE(SUM(CASE WHEN b.status IN ('dikonfirmasi','selesai') THEN b.durasi ELSE 0 END), 0) AS total_jam
        FROM lapangan l
        LEFT JOIN booking b ON b.lapangan_id = l.id AND b.tanggal >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY l.id, l.kode, l.nama
        ORDER BY l.kode ASC
    ");
    $occRows = $occStmt->fetchAll();
    $occLabels = array_map(fn($r) => $r['kode'], $occRows);
    $occValues = array_map(fn($r) => (int)$r['total_jam'], $occRows);

    // Booking terbaru
    $recentBookings = $pdo->query("
        SELECT b.*, l.nama AS nama_lapangan, l.kode AS kode_lapangan
        FROM booking b
        JOIN lapangan l ON l.id = b.lapangan_id
        ORDER BY b.created_at DESC
        LIMIT 6
    ")->fetchAll();

    // Pembayaran menunggu verifikasi
    $waitingPayments = $pdo->query("
        SELECT p.*, b.kode_booking, b.nama_pemesan, b.tanggal, l.kode AS kode_lapangan
        FROM pembayaran p
        JOIN booking b ON b.id = p.booking_id
        JOIN lapangan l ON l.id = b.lapangan_id
        WHERE p.status = 'menunggu'
        ORDER BY p.created_at ASC
        LIMIT 5
    ")->fetchAll();
} elseif (is_kasir()) {
    // Kasir Dashboard
    $todaySchedule = $pdo->query("
        SELECT b.*, l.kode AS kode_lapangan, l.nama AS nama_lapangan,
               (SELECT p.status FROM pembayaran p WHERE p.booking_id = b.id ORDER BY p.id DESC LIMIT 1) AS pay_status
        FROM booking b
        JOIN lapangan l ON l.id = b.lapangan_id
        WHERE b.tanggal = CURDATE()
        ORDER BY b.jam_mulai ASC, l.kode ASC
    ")->fetchAll();

    $cashToday = (float)$pdo->query("SELECT COALESCE(SUM(jumlah), 0) FROM pembayaran WHERE status = 'lunas' AND metode = 'tunai' AND DATE(created_at) = CURDATE()")->fetchColumn();
    $nonCashToday = (float)$pdo->query("SELECT COALESCE(SUM(jumlah), 0) FROM pembayaran WHERE status = 'lunas' AND metode != 'tunai' AND DATE(created_at) = CURDATE()")->fetchColumn();
    $trxTodayCount = (int)$pdo->query("SELECT COUNT(*) FROM pembayaran WHERE status = 'lunas' AND DATE(created_at) = CURDATE()")->fetchColumn();
} else {
    // Member Dashboard
    $activeStmt = $pdo->prepare("
        SELECT b.*, l.nama AS nama_lapangan, l.kode AS kode_lapangan, l.tipe_lantai,
               (SELECT p.status FROM pembayaran p WHERE p.booking_id = b.id ORDER BY p.id DESC LIMIT 1) AS pay_status
        FROM booking b
        JOIN lapangan l ON l.id = b.lapangan_id
        WHERE b.user_id = ? AND b.status IN ('pending', 'dikonfirmasi')
        ORDER BY b.tanggal ASC, b.jam_mulai ASC
    ");
    $activeStmt->execute([$user['id']]);
    $myActiveBookings = $activeStmt->fetchAll();

    $histStmt = $pdo->prepare("
        SELECT b.*, l.nama AS nama_lapangan, l.kode AS kode_lapangan
        FROM booking b
        JOIN lapangan l ON l.id = b.lapangan_id
        WHERE b.user_id = ?
        ORDER BY b.created_at DESC
        LIMIT 5
    ");
    $histStmt->execute([$user['id']]);
    $myHistory = $histStmt->fetchAll();
}

require ROOT_PATH . '/includes/header.php';
?>

<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <span>SmashCourt</span>
      <i class="bi bi-chevron-right"></i>
      <span class="text-dark fw-semibold">Dashboard</span>
    </div>
    <h1 class="sc-page-title">Halo, <?= e($user['name']) ?></h1>
    <p class="sc-page-subtitle">
      <?= is_admin() ? 'Ringkasan operasional arena, pendapatan, dan aktivitas booking terbaru.' : (is_kasir() ? 'Panel layanan front-desk, jadwal hari ini, dan penerimaan kas.' : 'Kelola jadwal main Anda, cek slot lapangan, dan pantau status pembayaran.') ?>
    </p>
  </div>
  <div class="d-flex gap-2">
    <?php if (can('booking.view')): ?>
    <a href="<?= e(url('modules/booking/ketersediaan.php')) ?>" class="btn btn-outline-secondary">
      <i class="bi bi-calendar2-week"></i> Cek Ketersediaan
    </a>
    <?php endif; ?>
    <?php if (can('booking.create')): ?>
    <a href="<?= e(url('modules/booking/create.php')) ?>" class="btn btn-primary">
      <i class="bi bi-plus-lg"></i> <?= is_kasir() ? 'Booking Walk-in' : 'Booking Baru' ?>
    </a>
    <?php endif; ?>
  </div>
</div>

<?php if (is_admin()): ?>
<!-- ADMIN / SUPER ADMIN DASHBOARD -->
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="sc-stat-card">
      <div class="d-flex justify-content-between align-items-start mb-3">
        <span class="sc-stat-icon" style="background: rgba(15,157,116,0.12); color: #0F9D74;">
          <i class="bi bi-calendar2-check"></i>
        </span>
        <span class="<?= $diffToday >= 0 ? 'sc-trend-up' : 'sc-trend-down' ?>">
          <i class="bi bi-arrow-<?= $diffToday >= 0 ? 'up' : 'down' ?>-short"></i><?= ($diffToday >= 0 ? '+' : '') . $diffToday ?> vs kemarin
        </span>
      </div>
      <div class="sc-stat-value"><?= $todayBookings ?></div>
      <div class="sc-stat-label">Booking Hari Ini</div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="sc-stat-card">
      <div class="d-flex justify-content-between align-items-start mb-3">
        <span class="sc-stat-icon" style="background: rgba(37,99,235,0.12); color: #2563EB;">
          <i class="bi bi-wallet2"></i>
        </span>
        <span class="<?= $revPct >= 0 ? 'sc-trend-up' : 'sc-trend-down' ?>">
          <i class="bi bi-arrow-<?= $revPct >= 0 ? 'up' : 'down' ?>-short"></i><?= ($revPct >= 0 ? '+' : '') . $revPct ?>% bln lalu
        </span>
      </div>
      <div class="sc-stat-value" style="font-size: 22px;"><?= format_rupiah($revMonth) ?></div>
      <div class="sc-stat-label">Pendapatan Bulan Ini</div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="sc-stat-card">
      <div class="d-flex justify-content-between align-items-start mb-3">
        <span class="sc-stat-icon" style="background: rgba(14,165,233,0.12); color: #0EA5E9;">
          <i class="bi bi-columns-gap"></i>
        </span>
        <span class="sc-trend-up"><?= $activeCourts ?>/<?= $totalCourts ?> siap pakai</span>
      </div>
      <div class="sc-stat-value"><?= $activeCourts ?></div>
      <div class="sc-stat-label">Lapangan Aktif</div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="sc-stat-card">
      <div class="d-flex justify-content-between align-items-start mb-3">
        <span class="sc-stat-icon" style="background: rgba(245,158,11,0.14); color: #D97706;">
          <i class="bi bi-people-fill"></i>
        </span>
        <span class="sc-trend-up"><i class="bi bi-check2"></i> Terdaftar</span>
      </div>
      <div class="sc-stat-value"><?= $totalMembers ?></div>
      <div class="sc-stat-label">Total Member</div>
    </div>
  </div>
</div>

<!-- Charts -->
<div class="row g-3 mb-4">
  <div class="col-lg-8">
    <div class="sc-card h-100">
      <div class="sc-card-header">
        <div>
          <h5 class="sc-card-title">Tren Pendapatan (14 Hari Terakhir)</h5>
          <small class="text-muted">Berdasarkan pembayaran lunas per tanggal bermain</small>
        </div>
        <a href="<?= e(url('modules/laporan/index.php')) ?>" class="btn btn-sm btn-outline-secondary">Detail Laporan</a>
      </div>
      <div class="sc-card-body">
        <canvas id="chartRevenue" height="115"></canvas>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="sc-card h-100">
      <div class="sc-card-header">
        <h5 class="sc-card-title">Status Booking</h5>
      </div>
      <div class="sc-card-body d-flex flex-column align-items-center justify-content-center">
        <div style="max-width: 240px; width: 100%;">
          <canvas id="chartStatus"></canvas>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="sc-card h-100">
      <div class="sc-card-header">
        <h5 class="sc-card-title">Okupansi Lapangan (30 Hari)</h5>
      </div>
      <div class="sc-card-body">
        <canvas id="chartOccupancy" height="200"></canvas>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="sc-card h-100">
      <div class="sc-card-header">
        <h5 class="sc-card-title">Booking Terbaru</h5>
        <a href="<?= e(url('modules/booking/index.php')) ?>" class="small fw-semibold">Lihat Semua</a>
      </div>
      <div class="sc-table-wrap">
        <table class="table table-hover">
          <thead>
            <tr>
              <th>Kode &amp; Pemesan</th>
              <th>Jadwal</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recentBookings as $rb): ?>
            <tr>
              <td>
                <a href="<?= e(url('modules/booking/detail.php?id=' . $rb['id'])) ?>" class="fw-bold d-block"><?= e($rb['kode_booking']) ?></a>
                <small class="text-muted"><?= e($rb['nama_pemesan']) ?></small>
              </td>
              <td>
                <div class="fw-semibold small"><?= e($rb['kode_lapangan']) ?> • <?= format_tanggal_id($rb['tanggal'], false) ?></div>
                <small class="text-muted"><?= format_jam($rb['jam_mulai']) ?> - <?= format_jam($rb['jam_selesai']) ?></small>
              </td>
              <td><?= status_badge($rb['status']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-3">
    <div class="sc-card h-100">
      <div class="sc-card-header">
        <h5 class="sc-card-title">Menunggu Verifikasi</h5>
        <span class="badge bg-warning-subtle text-warning"><?= count($waitingPayments) ?></span>
      </div>
      <div class="sc-card-body p-3">
        <?php if (empty($waitingPayments)): ?>
          <div class="text-center py-4 text-muted small">
            <i class="bi bi-check2-all fs-3 text-success d-block mb-1"></i>
            Tidak ada pembayaran tertunda.
          </div>
        <?php else: ?>
          <div class="d-flex flex-column gap-2">
            <?php foreach ($waitingPayments as $wp): ?>
            <div class="p-3 rounded-3 border bg-light">
              <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="fw-bold small"><?= e($wp['kode_booking']) ?></span>
                <span class="badge bg-primary-subtle text-primary text-uppercase"><?= e($wp['metode']) ?></span>
              </div>
              <div class="small text-muted mb-1"><?= e($wp['nama_pemesan']) ?></div>
              <div class="d-flex justify-content-between align-items-center">
                <strong class="text-success small"><?= format_rupiah($wp['jumlah']) ?></strong>
                <a href="<?= e(url('modules/pembayaran/index.php?status=menunggu')) ?>" class="btn btn-sm btn-primary py-1 px-2">Cek</a>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php
$extraScripts = '<script>
document.addEventListener("DOMContentLoaded", () => {
  const ctxRev = document.getElementById("chartRevenue");
  if (ctxRev) {
    const g = ctxRev.getContext("2d").createLinearGradient(0, 0, 0, 260);
    g.addColorStop(0, "rgba(15, 157, 116, 0.28)");
    g.addColorStop(1, "rgba(15, 157, 116, 0.0)");
    new Chart(ctxRev, {
      type: "line",
      data: {
        labels: ' . json_encode($revLabels) . ',
        datasets: [{
          label: "Pendapatan (Rp)",
          data: ' . json_encode($revValues) . ',
          borderColor: "#0F9D74",
          backgroundColor: g,
          borderWidth: 2.5,
          fill: true,
          tension: 0.35,
          pointBackgroundColor: "#0F9D74",
          pointRadius: 3.5
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
          y: {
            beginAtZero: true,
            ticks: { callback: v => "Rp " + Number(v).toLocaleString("id-ID") }
          }
        }
      }
    });
  }

  const ctxStatus = document.getElementById("chartStatus");
  if (ctxStatus) {
    new Chart(ctxStatus, {
      type: "doughnut",
      data: {
        labels: ["Pending", "Dikonfirmasi", "Selesai", "Dibatalkan"],
        datasets: [{
          data: ' . json_encode(array_values($statusMap)) . ',
          backgroundColor: ["#F59E0B", "#2563EB", "#16A34A", "#DC2626"],
          borderWidth: 0
        }]
      },
      options: {
        cutout: "66%",
        plugins: { legend: { position: "bottom" } }
      }
    });
  }

  const ctxOcc = document.getElementById("chartOccupancy");
  if (ctxOcc) {
    new Chart(ctxOcc, {
      type: "bar",
      data: {
        labels: ' . json_encode($occLabels) . ',
        datasets: [{
          label: "Total Jam",
          data: ' . json_encode($occValues) . ',
          backgroundColor: "#2563EB",
          borderRadius: 8
        }]
      },
      options: {
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
      }
    });
  }
});
</script>';
?>

<?php elseif (is_kasir()): ?>
<!-- KASIR DASHBOARD -->
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="sc-card p-4 h-100 d-flex flex-column justify-content-between" style="background: linear-gradient(135deg, #0F172A, #0B7A5A); color: #fff;">
      <div>
        <span class="badge bg-white bg-opacity-25 mb-2">Front-Desk Loket</span>
        <h4 class="fw-bold mb-1">Booking Walk-in Cepat</h4>
        <p class="small text-white-50 mb-3">Input pemesanan tamu langsung di tempat dan terima pembayaran tunai.</p>
      </div>
      <a href="<?= e(url('modules/booking/create.php')) ?>" class="btn btn-primary btn-lg w-100">
        <i class="bi bi-plus-circle-fill"></i> Buat Booking Walk-in
      </a>
    </div>
  </div>
  <div class="col-md-4">
    <div class="sc-stat-card">
      <div class="sc-stat-icon mb-3" style="background: rgba(22,163,74,0.12); color: #16A34A;"><i class="bi bi-cash-stack"></i></div>
      <div class="sc-stat-value" style="font-size: 24px;"><?= format_rupiah($cashToday) ?></div>
      <div class="sc-stat-label">Kas Tunai Hari Ini</div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="sc-stat-card">
      <div class="sc-stat-icon mb-3" style="background: rgba(37,99,235,0.12); color: #2563EB;"><i class="bi bi-qr-code-scan"></i></div>
      <div class="sc-stat-value" style="font-size: 24px;"><?= format_rupiah($nonCashToday) ?></div>
      <div class="sc-stat-label">Non-Tunai Hari Ini (<?= $trxTodayCount ?> Transaksi)</div>
    </div>
  </div>
</div>

<div class="sc-card">
  <div class="sc-card-header">
    <h5 class="sc-card-title">Jadwal Lapangan Hari Ini (<?= format_tanggal_id(date('Y-m-d')) ?>)</h5>
    <a href="<?= e(url('modules/booking/ketersediaan.php')) ?>" class="btn btn-sm btn-outline-secondary">Lihat Grid Slot</a>
  </div>
  <div class="sc-table-wrap">
    <table class="table table-hover">
      <thead>
        <tr>
          <th>Jam</th>
          <th>Lapangan</th>
          <th>Pemesan</th>
          <th>Total</th>
          <th>Status</th>
          <th class="text-end">Aksi Cepat</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($todaySchedule)): ?>
          <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada jadwal booking untuk hari ini.</td></tr>
        <?php else: ?>
          <?php foreach ($todaySchedule as $row): ?>
          <tr>
            <td class="fw-bold"><?= format_jam($row['jam_mulai']) ?> - <?= format_jam($row['jam_selesai']) ?></td>
            <td><?= e($row['kode_lapangan']) ?> • <?= e($row['nama_lapangan']) ?></td>
            <td>
              <div class="fw-semibold"><?= e($row['nama_pemesan']) ?></div>
              <small class="text-muted"><?= e($row['kode_booking']) ?></small>
            </td>
            <td class="fw-bold"><?= format_rupiah($row['total_harga']) ?></td>
            <td><?= status_badge($row['status']) ?></td>
            <td class="text-end">
              <?php if ($row['status'] === 'pending'): ?>
                <a href="<?= e(url('modules/pembayaran/create.php?booking_id=' . $row['id'])) ?>" class="btn btn-sm btn-primary">Terima Bayar</a>
              <?php endif; ?>
              <a href="<?= e(url('modules/booking/struk.php?id=' . $row['id'])) ?>" class="btn btn-sm btn-outline-secondary" target="_blank"><i class="bi bi-printer"></i> Struk</a>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php else: ?>
<!-- MEMBER DASHBOARD -->
<div class="row g-3 mb-4">
  <div class="col-lg-8">
    <div class="sc-card h-100">
      <div class="sc-card-header">
        <h5 class="sc-card-title">Booking Aktif Saya</h5>
        <a href="<?= e(url('modules/booking/create.php')) ?>" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg"></i> Booking Baru</a>
      </div>
      <div class="sc-card-body">
        <?php if (empty($myActiveBookings)): ?>
          <div class="sc-empty-state py-4">
            <i class="bi bi-calendar-x fs-1 text-muted d-block mb-2"></i>
            <h6 class="fw-bold">Belum Ada Booking Aktif</h6>
            <p class="text-muted small mb-3">Ayo cek jadwal kosong dan pesan lapangan sekarang.</p>
            <a href="<?= e(url('modules/booking/ketersediaan.php')) ?>" class="btn btn-primary btn-sm">Cek Ketersediaan</a>
          </div>
        <?php else: ?>
          <div class="row g-3">
            <?php foreach ($myActiveBookings as $ab): ?>
            <div class="col-md-6">
              <div class="p-3 rounded-4 border h-100 d-flex flex-column justify-content-between" style="background: #F8FAFC;">
                <div>
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold text-primary small"><?= e($ab['kode_booking']) ?></span>
                    <?= status_badge($ab['status']) ?>
                  </div>
                  <h6 class="fw-bold mb-1"><?= e($ab['nama_lapangan']) ?></h6>
                  <div class="small text-muted mb-2">
                    <i class="bi bi-calendar3 me-1"></i> <?= format_tanggal_id($ab['tanggal']) ?><br>
                    <i class="bi bi-clock me-1"></i> <?= format_jam($ab['jam_mulai']) ?> - <?= format_jam($ab['jam_selesai']) ?> (<?= (int)$ab['durasi'] ?> jam)
                  </div>
                  <div class="fw-extrabold text-dark mb-3"><?= format_rupiah($ab['total_harga']) ?></div>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                  <?php if ($ab['status'] === 'pending' && $ab['pay_status'] !== 'menunggu'): ?>
                  <a href="<?= e(url('modules/pembayaran/create.php?booking_id=' . $ab['id'])) ?>" class="btn btn-sm btn-primary flex-grow-1">Upload Bukti Bayar</a>
                  <?php endif; ?>
                  <a href="<?= e(url('modules/booking/detail.php?id=' . $ab['id'])) ?>" class="btn btn-sm btn-outline-secondary">Detail</a>
                  <a href="<?= e(url('modules/booking/struk.php?id=' . $ab['id'])) ?>" class="btn btn-sm btn-outline-secondary" target="_blank"><i class="bi bi-printer"></i></a>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="sc-card mb-3" style="background: linear-gradient(135deg, #0F9D74, #0B7A5A); color: #fff;">
      <div class="sc-card-body">
        <span class="badge bg-white bg-opacity-25 mb-2">Pengumuman GOR</span>
        <h6 class="fw-bold mb-2">Jam Prime Time &amp; Batas Bayar</h6>
        <p class="small text-white-50 mb-0">Pembayaran booking online maksimal dilakukan dalam <strong>2 jam</strong> setelah pemesanan. Gunakan QRIS atau Transfer Bank untuk verifikasi lebih cepat.</p>
      </div>
    </div>
    <div class="sc-card">
      <div class="sc-card-header">
        <h6 class="sc-card-title">Riwayat Terakhir</h6>
        <a href="<?= e(url('modules/booking/index.php')) ?>" class="small">Semua</a>
      </div>
      <div class="list-group list-group-flush">
        <?php if (empty($myHistory)): ?>
          <div class="p-3 text-muted small text-center">Belum ada riwayat booking.</div>
        <?php else: ?>
          <?php foreach ($myHistory as $mh): ?>
          <a href="<?= e(url('modules/booking/detail.php?id=' . $mh['id'])) ?>" class="list-group-item list-group-item-action px-3 py-2">
            <div class="d-flex justify-content-between align-items-center">
              <strong class="small"><?= e($mh['kode_lapangan']) ?> • <?= format_tanggal_id($mh['tanggal'], false) ?></strong>
              <?= status_badge($mh['status']) ?>
            </div>
            <div class="small text-muted"><?= format_jam($mh['jam_mulai']) ?> - <?= format_jam($mh['jam_selesai']) ?> • <?= format_rupiah($mh['total_harga']) ?></div>
          </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<?php require ROOT_PATH . '/includes/footer.php'; ?>

