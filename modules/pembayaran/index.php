<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_permission('pembayaran.view');

$user = current_user();
$statusFilter = $_GET['status'] ?? '';

$where = [];
$params = [];

if (is_member()) {
    $where[] = 'b.user_id = ?';
    $params[] = $user['id'];
}
if (in_array($statusFilter, ['menunggu', 'lunas', 'ditolak'], true)) {
    $where[] = 'p.status = ?';
    $params[] = $statusFilter;
}

$sql = "SELECT p.*, b.kode_booking, b.nama_pemesan, b.tanggal, b.jam_mulai, b.jam_selesai,
               l.kode AS kode_lapangan, v.name AS verifier_name
        FROM pembayaran p
        JOIN booking b ON b.id = p.booking_id
        JOIN lapangan l ON l.id = b.lapangan_id
        LEFT JOIN users v ON v.id = p.verified_by";
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY p.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll();

$pageTitle = 'Manajemen Pembayaran';
$activeMenu = 'pembayaran';
require ROOT_PATH . '/includes/header.php';
?>

<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <a href="<?= e(url('modules/dashboard/index.php')) ?>">Dashboard</a>
      <i class="bi bi-chevron-right"></i>
      <span class="text-dark fw-semibold">Pembayaran</span>
    </div>
    <h1 class="sc-page-title"><?= is_member() ? 'Riwayat Pembayaran Saya' : 'Verifikasi & Data Pembayaran' ?></h1>
    <p class="sc-page-subtitle">Kelola transaksi pembayaran tunai, transfer bank, QRIS, serta verifikasi bukti bayar.</p>
  </div>
  <?php if (can('pembayaran.create')): ?>
  <a href="<?= e(url('modules/pembayaran/create.php')) ?>" class="btn btn-primary">
    <i class="bi bi-plus-lg"></i> <?= is_member() ? 'Upload Bukti Bayar' : 'Catat Pembayaran' ?>
  </a>
  <?php endif; ?>
</div>

<div class="sc-card p-3 mb-3">
  <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
    <select name="status" class="form-select" style="max-width: 240px;" onchange="this.form.submit()">
      <option value="">Semua Status Pembayaran</option>
      <option value="menunggu" <?= $statusFilter === 'menunggu' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
      <option value="lunas" <?= $statusFilter === 'lunas' ? 'selected' : '' ?>>Lunas</option>
      <option value="ditolak" <?= $statusFilter === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
    </select>
    <?php if ($statusFilter !== ''): ?>
      <a href="<?= e(url('modules/pembayaran/index.php')) ?>" class="btn btn-outline-secondary">Reset</a>
    <?php endif; ?>
  </form>
</div>

<div class="sc-card">
  <?php if (empty($payments)): ?>
    <div class="sc-empty-state">
      <i class="bi bi-credit-card-2-back fs-1 text-muted d-block mb-2"></i>
      <h6 class="fw-bold">Belum Ada Data Pembayaran</h6>
      <p class="text-muted small mb-0">Transaksi pembayaran yang masuk akan muncul di sini.</p>
    </div>
  <?php else: ?>
    <div class="sc-table-wrap p-3">
      <table class="table table-hover table-striped js-datatable w-100">
        <thead>
          <tr>
            <th>Kode Bayar</th>
            <th>Booking &amp; Pemesan</th>
            <th>Metode</th>
            <th>Jumlah</th>
            <th>Bukti</th>
            <th>Status</th>
            <th class="text-end">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($payments as $p): ?>
          <tr>
            <td>
              <div class="fw-bold"><?= e($p['kode_pembayaran']) ?></div>
              <small class="text-muted"><?= format_datetime_id($p['created_at']) ?></small>
            </td>
            <td>
              <a href="<?= e(url('modules/booking/detail.php?id=' . $p['booking_id'])) ?>" class="fw-bold"><?= e($p['kode_booking']) ?></a>
              <div class="small text-muted"><?= e($p['nama_pemesan']) ?> • <?= e($p['kode_lapangan']) ?></div>
            </td>
            <td><span class="badge bg-light text-dark border text-uppercase"><?= e($p['metode']) ?></span></td>
            <td class="fw-bold text-success"><?= format_rupiah($p['jumlah']) ?></td>
            <td>
              <?php if (!empty($p['bukti_bayar'])): ?>
                <a href="<?= e(asset('uploads/' . $p['bukti_bayar'])) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                  <i class="bi bi-image"></i> Lihat
                </a>
              <?php else: ?>
                <span class="text-muted small">-</span>
              <?php endif; ?>
            </td>
            <td><?= status_badge($p['status']) ?></td>
            <td class="text-end text-nowrap">
              <a href="<?= e(url('modules/booking/struk.php?id=' . $p['booking_id'])) ?>" target="_blank" class="btn btn-sm btn-outline-secondary btn-icon" data-bs-toggle="tooltip" title="Cetak Struk">
                <i class="bi bi-printer"></i>
              </a>
              <?php if (!is_member() && can('pembayaran.update') && $p['status'] === 'menunggu'): ?>
                <form method="POST" action="<?= e(url('modules/pembayaran/verify.php')) ?>" class="d-inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                  <input type="hidden" name="action" value="lunas">
                  <button type="submit" class="btn btn-sm btn-primary" data-bs-toggle="tooltip" title="Setujui & Tandai Lunas">
                    <i class="bi bi-check2-circle"></i> Verifikasi
                  </button>
                </form>
                <form method="POST" action="<?= e(url('modules/pembayaran/verify.php')) ?>" class="js-confirm-delete d-inline" data-title="Tolak Pembayaran?" data-text="Pembayaran akan ditandai ditolak." data-confirm="Ya, Tolak">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                  <input type="hidden" name="action" value="ditolak">
                  <button type="submit" class="btn btn-sm btn-outline-danger btn-icon" data-bs-toggle="tooltip" title="Tolak">
                    <i class="bi bi-x-lg"></i>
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

