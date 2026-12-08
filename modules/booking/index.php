<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_permission('booking.view');

$user = current_user();
$statusFilter = $_GET['status'] ?? '';
$searchQ = trim($_GET['q'] ?? '');

$where = [];
$params = [];

if (is_member()) {
    $where[] = 'b.user_id = ?';
    $params[] = $user['id'];
}
if (in_array($statusFilter, ['pending', 'dikonfirmasi', 'selesai', 'dibatalkan'], true)) {
    $where[] = 'b.status = ?';
    $params[] = $statusFilter;
}
if ($searchQ !== '') {
    $where[] = '(b.kode_booking LIKE ? OR b.nama_pemesan LIKE ? OR l.nama LIKE ?)';
    $like = '%' . $searchQ . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql = "SELECT b.*, l.kode AS kode_lapangan, l.nama AS nama_lapangan,
               (SELECT p.status FROM pembayaran p WHERE p.booking_id = b.id ORDER BY p.id DESC LIMIT 1) AS pay_status
        FROM booking b
        JOIN lapangan l ON l.id = b.lapangan_id";
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY b.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

$pageTitle = 'Data Booking';
$activeMenu = 'booking';
require ROOT_PATH . '/includes/header.php';
?>

<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <a href="<?= e(url('modules/dashboard/index.php')) ?>">Dashboard</a>
      <i class="bi bi-chevron-right"></i>
      <span class="text-dark fw-semibold">Data Booking</span>
    </div>
    <h1 class="sc-page-title"><?= is_member() ? 'Riwayat Booking Saya' : 'Daftar Semua Booking' ?></h1>
    <p class="sc-page-subtitle">Pantau status reservasi lapangan, batas pembayaran, dan cetak struk transaksi.</p>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= e(url('modules/booking/ketersediaan.php')) ?>" class="btn btn-outline-secondary">
      <i class="bi bi-calendar2-week"></i> Cek Slot
    </a>
    <?php if (can('booking.create')): ?>
    <a href="<?= e(url('modules/booking/create.php')) ?>" class="btn btn-primary">
      <i class="bi bi-plus-lg"></i> Booking Baru
    </a>
    <?php endif; ?>
  </div>
</div>

<div class="sc-card p-3 mb-3">
  <form method="GET" class="row g-2 align-items-center">
    <div class="col-md-4">
      <input type="text" name="q" class="form-control" placeholder="Cari kode booking / nama pemesan..." value="<?= e($searchQ) ?>">
    </div>
    <div class="col-md-3">
      <select name="status" class="form-select" onchange="this.form.submit()">
        <option value="">Semua Status</option>
        <?php foreach (['pending' => 'Pending', 'dikonfirmasi' => 'Dikonfirmasi', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'] as $k => $v): ?>
          <option value="<?= e($k) ?>" <?= $statusFilter === $k ? 'selected' : '' ?>><?= e($v) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-auto">
      <button type="submit" class="btn btn-primary">Filter</button>
      <?php if ($statusFilter !== '' || $searchQ !== ''): ?>
        <a href="<?= e(url('modules/booking/index.php')) ?>" class="btn btn-outline-secondary">Reset</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<div class="sc-card">
  <?php if (empty($bookings)): ?>
    <div class="sc-empty-state">
      <i class="bi bi-journal-x fs-1 text-muted d-block mb-2"></i>
      <h6 class="fw-bold">Belum Ada Data Booking</h6>
      <p class="text-muted small mb-3">Tidak ditemukan booking yang sesuai filter saat ini.</p>
      <?php if (can('booking.create')): ?>
      <a href="<?= e(url('modules/booking/create.php')) ?>" class="btn btn-primary btn-sm">Buat Booking Baru</a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="sc-table-wrap p-3">
      <table class="table table-hover table-striped js-datatable w-100">
        <thead>
          <tr>
            <th>Kode Booking</th>
            <th>Pemesan</th>
            <th>Lapangan &amp; Jadwal</th>
            <th>Total</th>
            <th>Status Booking</th>
            <th>Pembayaran</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($bookings as $b): ?>
          <tr>
            <td>
              <a href="<?= e(url('modules/booking/detail.php?id=' . $b['id'])) ?>" class="fw-bold"><?= e($b['kode_booking']) ?></a>
              <div class="small text-muted"><?= format_datetime_id($b['created_at']) ?></div>
            </td>
            <td>
              <div class="fw-semibold"><?= e($b['nama_pemesan']) ?></div>
              <small class="text-muted"><?= e($b['no_hp_pemesan'] ?: '-') ?></small>
            </td>
            <td>
              <div class="fw-semibold"><?= e($b['kode_lapangan']) ?> • <?= format_tanggal_id($b['tanggal'], false) ?></div>
              <small class="text-muted"><?= format_jam($b['jam_mulai']) ?> - <?= format_jam($b['jam_selesai']) ?> (<?= (int)$b['durasi'] ?> jam)</small>
            </td>
            <td class="fw-bold"><?= format_rupiah($b['total_harga']) ?></td>
            <td><?= status_badge($b['status']) ?></td>
            <td><?= $b['pay_status'] ? status_badge($b['pay_status']) : status_badge('menunggu') ?></td>
            <td class="text-end text-nowrap">
              <a href="<?= e(url('modules/booking/detail.php?id=' . $b['id'])) ?>" class="btn btn-sm btn-outline-secondary btn-icon" data-bs-toggle="tooltip" title="Detail">
                <i class="bi bi-eye"></i>
              </a>
              <a href="<?= e(url('modules/booking/struk.php?id=' . $b['id'])) ?>" class="btn btn-sm btn-outline-secondary btn-icon" target="_blank" data-bs-toggle="tooltip" title="Cetak Struk">
                <i class="bi bi-printer"></i>
              </a>
              <?php if ($b['status'] === 'pending' && can('pembayaran.create') && $b['pay_status'] !== 'lunas'): ?>
              <a href="<?= e(url('modules/pembayaran/create.php?booking_id=' . $b['id'])) ?>" class="btn btn-sm btn-primary btn-icon" data-bs-toggle="tooltip" title="Bayar / Upload Bukti">
                <i class="bi bi-credit-card"></i>
              </a>
              <?php endif; ?>
              <?php if (can('booking.delete') && !is_member()): ?>
              <form method="POST" action="<?= e(url('modules/booking/delete.php')) ?>" class="js-confirm-delete d-inline" data-title="Hapus Booking?" data-text="Booking <?= e($b['kode_booking']) ?> akan dihapus permanen.">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger btn-icon" data-bs-toggle="tooltip" title="Hapus">
                  <i class="bi bi-trash"></i>
                </button>
              </form>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require ROOT_PATH . '/includes/footer.php'; ?>

