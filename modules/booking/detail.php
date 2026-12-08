<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_permission('booking.view');

$user = current_user();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT b.*, l.kode AS kode_lapangan, l.nama AS nama_lapangan, l.tipe_lantai,
                              u.name AS akun_member, u.email AS email_member
                       FROM booking b
                       JOIN lapangan l ON l.id = b.lapangan_id
                       JOIN users u ON u.id = b.user_id
                       WHERE b.id = ? LIMIT 1");
$stmt->execute([$id]);
$booking = $stmt->fetch();

if (!$booking) {
    set_flash('error', 'Data booking tidak ditemukan.');
    redirect('modules/booking/index.php');
}

// Member hanya boleh melihat booking miliknya sendiri
if (is_member() && (int)$booking['user_id'] !== (int)$user['id']) {
    http_response_code(403);
    require ROOT_PATH . '/errors/403.php';
    exit;
}

// Detail fasilitas
$fasStmt = $pdo->prepare("SELECT bf.*, f.nama AS nama_fasilitas, f.satuan
                          FROM booking_fasilitas bf
                          JOIN fasilitas f ON f.id = bf.fasilitas_id
                          WHERE bf.booking_id = ?");
$fasStmt->execute([$id]);
$fasilitasRows = $fasStmt->fetchAll();

// Pembayaran terkait
$payStmt = $pdo->prepare("SELECT p.*, v.name AS verifier_name
                          FROM pembayaran p
                          LEFT JOIN users v ON v.id = p.verified_by
                          WHERE p.booking_id = ?
                          ORDER BY p.created_at DESC");
$payStmt->execute([$id]);
$payments = $payStmt->fetchAll();

$latestPay = $payments[0] ?? null;

$pageTitle = 'Detail Booking ' . $booking['kode_booking'];
$activeMenu = 'booking';
require ROOT_PATH . '/includes/header.php';
?>

<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <a href="<?= e(url('modules/dashboard/index.php')) ?>">Dashboard</a>
      <i class="bi bi-chevron-right"></i>
      <a href="<?= e(url('modules/booking/index.php')) ?>">Booking</a>
      <i class="bi bi-chevron-right"></i>
      <span class="text-dark fw-semibold"><?= e($booking['kode_booking']) ?></span>
    </div>
    <h1 class="sc-page-title">Detail Booking #<?= e($booking['kode_booking']) ?></h1>
    <p class="sc-page-subtitle">Dibuat pada <?= format_datetime_id($booking['created_at']) ?></p>
  </div>
  <div class="d-flex gap-2 flex-wrap">
    <a href="<?= e(url('modules/booking/index.php')) ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
    <a href="<?= e(url('modules/booking/struk.php?id=' . $id)) ?>" target="_blank" class="btn btn-outline-secondary">
      <i class="bi bi-printer"></i> Cetak Struk
    </a>
    <?php if ($booking['status'] === 'pending' && can('pembayaran.create') && (!$latestPay || $latestPay['status'] === 'ditolak')): ?>
    <a href="<?= e(url('modules/pembayaran/create.php?booking_id=' . $id)) ?>" class="btn btn-primary">
      <i class="bi bi-credit-card"></i> <?= is_member() ? 'Upload Bukti Bayar' : 'Terima Pembayaran' ?>
    </a>
    <?php endif; ?>
  </div>
</div>

<?php if ($booking['status'] === 'pending' && !empty($booking['expired_at']) && (!$latestPay || $latestPay['status'] === 'ditolak')): ?>
<div class="alert alert-warning d-flex align-items-center gap-2 rounded-4 mb-4">
  <i class="bi bi-hourglass-split fs-5"></i>
  <div>
    <strong>Menunggu Pembayaran:</strong> Harap selesaikan pembayaran sebelum <strong><?= format_datetime_id($booking['expired_at']) ?> WIB</strong> agar booking tidak dibatalkan otomatis oleh sistem.
  </div>
</div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-8">
    <div class="sc-card p-4 mb-4">
      <div class="d-flex justify-content-between align-items-center mb-3 pb-3 border-bottom">
        <h5 class="fw-bold mb-0">Informasi Reservasi</h5>
        <?= status_badge($booking['status']) ?>
      </div>

      <div class="row g-3">
        <div class="col-md-6">
          <div class="small text-muted">Lapangan</div>
          <div class="fw-bold"><?= e($booking['kode_lapangan']) ?> — <?= e($booking['nama_lapangan']) ?></div>
          <small class="text-muted">Lantai <?= e($booking['tipe_lantai']) ?></small>
        </div>
        <div class="col-md-6">
          <div class="small text-muted">Jadwal Bermain</div>
          <div class="fw-bold"><?= format_tanggal_id($booking['tanggal']) ?></div>
          <small class="text-success fw-semibold"><?= format_jam($booking['jam_mulai']) ?> - <?= format_jam($booking['jam_selesai']) ?> (<?= (int)$booking['durasi'] ?> Jam)</small>
        </div>
        <div class="col-md-6">
          <div class="small text-muted">Nama Pemesan</div>
          <div class="fw-bold"><?= e($booking['nama_pemesan']) ?></div>
          <small class="text-muted">HP: <?= e($booking['no_hp_pemesan'] ?: '-') ?></small>
        </div>
        <div class="col-md-6">
          <div class="small text-muted">Akun Terdaftar</div>
          <div class="fw-bold"><?= e($booking['akun_member']) ?></div>
          <small class="text-muted"><?= e($booking['email_member']) ?></small>
        </div>
        <?php if (!empty($booking['catatan'])): ?>
        <div class="col-12">
          <div class="small text-muted">Catatan</div>
          <div class="p-3 rounded-3 bg-light small"><?= e($booking['catatan']) ?></div>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Rincian Biaya -->
    <div class="sc-card p-4 mb-4">
      <h5 class="fw-bold mb-3">Rincian Biaya</h5>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Item</th>
              <th class="text-center">Qty / Durasi</th>
              <th class="text-end">Subtotal</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>
                <div class="fw-semibold">Sewa Lapangan (<?= e($booking['kode_lapangan']) ?>)</div>
                <small class="text-muted"><?= format_jam($booking['jam_mulai']) ?> - <?= format_jam($booking['jam_selesai']) ?></small>
              </td>
              <td class="text-center"><?= (int)$booking['durasi'] ?> Jam</td>
              <td class="text-end fw-semibold"><?= format_rupiah($booking['harga_lapangan']) ?></td>
            </tr>
            <?php foreach ($fasilitasRows as $fr): ?>
            <tr>
              <td>
                <div class="fw-semibold"><?= e($fr['nama_fasilitas']) ?></div>
                <small class="text-muted"><?= format_rupiah($fr['harga_satuan']) ?> / <?= e($fr['satuan']) ?></small>
              </td>
              <td class="text-center"><?= (int)$fr['qty'] ?></td>
              <td class="text-end fw-semibold"><?= format_rupiah($fr['subtotal']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr>
              <th colspan="2" class="text-end fs-6">Total Tagihan</th>
              <th class="text-end fs-5 text-success"><?= format_rupiah($booking['total_harga']) ?></th>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>

    <!-- Riwayat Pembayaran -->
    <div class="sc-card p-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Riwayat Pembayaran</h5>
        <?php if ($booking['status'] === 'pending' && can('pembayaran.create') && (!$latestPay || $latestPay['status'] === 'ditolak')): ?>
        <a href="<?= e(url('modules/pembayaran/create.php?booking_id=' . $id)) ?>" class="btn btn-sm btn-primary">Bayar Sekarang</a>
        <?php endif; ?>
      </div>

      <?php if (empty($payments)): ?>
        <p class="text-muted small mb-0">Belum ada pembayaran yang tercatat untuk booking ini.</p>
      <?php else: ?>
        <?php foreach ($payments as $p): ?>
        <div class="p-3 rounded-3 border mb-2 d-flex flex-wrap justify-content-between align-items-center gap-3">
          <div>
            <div class="fw-bold"><?= e($p['kode_pembayaran']) ?> • <span class="text-uppercase"><?= e($p['metode']) ?></span></div>
            <div class="small text-muted"><?= format_datetime_id($p['created_at']) ?> • <?= e($p['catatan'] ?: '-') ?></div>
            <?php if (!empty($p['bukti_bayar'])): ?>
              <a href="<?= e(asset('uploads/' . $p['bukti_bayar'])) ?>" target="_blank" class="small fw-semibold">
                <i class="bi bi-image me-1"></i>Lihat Bukti Transfer
              </a>
            <?php endif; ?>
          </div>
          <div class="text-end">
            <div class="fw-bold text-success mb-1"><?= format_rupiah($p['jumlah']) ?></div>
            <?= status_badge($p['status']) ?>
          </div>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <!-- Sidebar Aksi Status -->
  <div class="col-lg-4">
    <div class="sc-card p-4">
      <h6 class="fw-bold mb-3">Pengelolaan Status</h6>

      <?php if (can('booking.update')): ?>
        <?php if (is_member()): ?>
          <?php if ($booking['status'] === 'pending'): ?>
          <p class="small text-muted">Anda masih dapat membatalkan pesanan ini selama statusnya masih Pending.</p>
          <form method="POST" action="<?= e(url('modules/booking/update_status.php')) ?>" class="js-confirm-delete" data-title="Batalkan Booking?" data-text="Slot lapangan akan dilepas kembali." data-confirm="Ya, Batalkan">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="status" value="dibatalkan">
            <button type="submit" class="btn btn-outline-danger w-100"><i class="bi bi-x-circle"></i> Batalkan Booking</button>
          </form>
          <?php else: ?>
          <p class="small text-muted mb-0">Booking berstatus <strong><?= e(ucfirst($booking['status'])) ?></strong> tidak dapat dibatalkan secara mandiri.</p>
          <?php endif; ?>
        <?php else: ?>
          <form method="POST" action="<?= e(url('modules/booking/update_status.php')) ?>" class="js-submit-loading">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <div class="mb-3">
              <label class="form-label">Ubah Status Booking</label>
              <select name="status" class="form-select">
                <?php foreach (['pending' => 'Pending', 'dikonfirmasi' => 'Dikonfirmasi', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'] as $sk => $sv): ?>
                  <option value="<?= e($sk) ?>" <?= $booking['status'] === $sk ? 'selected' : '' ?>><?= e($sv) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <button type="submit" class="btn btn-primary w-100">Simpan Status</button>
          </form>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require ROOT_PATH . '/includes/footer.php'; ?>

