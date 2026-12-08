<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_permission('pembayaran.create');

$user = current_user();
$preBookingId = (int)($_GET['booking_id'] ?? 0);

// Daftar booking yang masih pending & belum lunas
if (is_member()) {
    $bStmt = $pdo->prepare("SELECT b.*, l.kode AS kode_lapangan, l.nama AS nama_lapangan
                            FROM booking b
                            JOIN lapangan l ON l.id = b.lapangan_id
                            WHERE b.user_id = ? AND b.status = 'pending'
                            ORDER BY b.created_at DESC");
    $bStmt->execute([$user['id']]);
} else {
    $bStmt = $pdo->query("SELECT b.*, l.kode AS kode_lapangan, l.nama AS nama_lapangan
                          FROM booking b
                          JOIN lapangan l ON l.id = b.lapangan_id
                          WHERE b.status = 'pending'
                          ORDER BY b.created_at DESC");
}
$pendingBookings = $bStmt->fetchAll();

$errors = [];

if (is_post()) {
    verify_csrf();
    $bookingId = (int)($_POST['booking_id'] ?? 0);
    $metode = $_POST['metode'] ?? 'transfer';
    $catatan = trim($_POST['catatan'] ?? '');

    $bkStmt = $pdo->prepare("SELECT * FROM booking WHERE id = ? LIMIT 1");
    $bkStmt->execute([$bookingId]);
    $bk = $bkStmt->fetch();

    if (!$bk || $bk['status'] !== 'pending') {
        $errors[] = 'Booking tidak valid atau sudah tidak berstatus pending.';
    } elseif (is_member() && (int)$bk['user_id'] !== (int)$user['id']) {
        http_response_code(403);
        require ROOT_PATH . '/errors/403.php';
        exit;
    }

    if (!in_array($metode, ['tunai', 'transfer', 'qris'], true)) {
        $errors[] = 'Metode pembayaran tidak valid.';
    }
    if (is_member() && $metode === 'tunai') {
        $errors[] = 'Pembayaran tunai hanya dapat dicatat oleh petugas kasir di lokasi.';
    }

    $buktiFile = null;
    if (empty($errors) && $metode !== 'tunai') {
        if (empty($_FILES['bukti_bayar']['name']) && is_member()) {
            $errors[] = 'Mohon unggah bukti transfer atau QRIS Anda (JPG/PNG/WEBP, maks 2MB).';
        } elseif (!empty($_FILES['bukti_bayar']['name'])) {
            $up = upload_image($_FILES['bukti_bayar'], 'pembayaran');
            if (!$up['ok']) {
                $errors[] = $up['error'];
            } else {
                $buktiFile = $up['filename'];
            }
        }
    }

    if (empty($errors)) {
        $kodePay = generate_payment_code($pdo);
        $isDirectCash = !is_member() && $metode === 'tunai';
        $payStatus = $isDirectCash ? 'lunas' : 'menunggu';
        $verifiedBy = $isDirectCash ? $user['id'] : null;
        $verifiedAt = $isDirectCash ? date('Y-m-d H:i:s') : null;

        $pdo->beginTransaction();
        try {
            $ins = $pdo->prepare("INSERT INTO pembayaran (booking_id, kode_pembayaran, metode, jumlah, bukti_bayar, status, verified_by, verified_at, catatan)
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $ins->execute([$bookingId, $kodePay, $metode, $bk['total_harga'], $buktiFile, $payStatus, $verifiedBy, $verifiedAt, $catatan]);

            if ($isDirectCash) {
                $upd = $pdo->prepare("UPDATE booking SET status = 'dikonfirmasi', expired_at = NULL WHERE id = ?");
                $upd->execute([$bookingId]);
            }
            $pdo->commit();
            set_flash('success', $isDirectCash ? 'Pembayaran tunai diterima. Booking dikonfirmasi!' : 'Bukti pembayaran berhasil dikirim dan menunggu verifikasi admin.');
            redirect('modules/booking/detail.php?id=' . $bookingId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Gagal menyimpan pembayaran.';
        }
    }
}

$pageTitle = is_member() ? 'Upload Bukti Pembayaran' : 'Catat Pembayaran';
$activeMenu = 'pembayaran';
require ROOT_PATH . '/includes/header.php';
?>

<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <a href="<?= e(url('modules/dashboard/index.php')) ?>">Dashboard</a>
      <i class="bi bi-chevron-right"></i>
      <a href="<?= e(url('modules/pembayaran/index.php')) ?>">Pembayaran</a>
      <i class="bi bi-chevron-right"></i>
      <span class="text-dark fw-semibold">Input Pembayaran</span>
    </div>
    <h1 class="sc-page-title"><?= is_member() ? 'Upload Bukti Pembayaran' : 'Terima / Catat Pembayaran' ?></h1>
    <p class="sc-page-subtitle">Pilih kode booking pending lalu lengkapi metode dan bukti pembayaran.</p>
  </div>
  <a href="<?= e(url('modules/pembayaran/index.php')) ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger rounded-4 mb-4">
  <ul class="mb-0 small">
    <?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-7">
    <form method="POST" enctype="multipart/form-data" class="sc-card p-4 js-submit-loading">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label">Pilih Booking Pending</label>
        <select name="booking_id" id="payBookingSelect" class="form-select" required>
          <option value="">-- Pilih Booking --</option>
          <?php foreach ($pendingBookings as $pb): ?>
            <option value="<?= (int)$pb['id'] ?>" data-total="<?= (int)$pb['total_harga'] ?>" <?= $preBookingId === (int)$pb['id'] ? 'selected' : '' ?>>
              <?= e($pb['kode_booking']) ?> — <?= e($pb['nama_pemesan']) ?> (<?= e($pb['kode_lapangan']) ?>, <?= format_rupiah($pb['total_harga']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="mb-3">
        <label class="form-label">Metode Pembayaran</label>
        <select name="metode" id="payMetode" class="form-select" required>
          <?php if (!is_member()): ?>
            <option value="tunai">Tunai (Kasir Front-Desk - Langsung Lunas)</option>
          <?php endif; ?>
          <option value="transfer">Transfer Bank (BCA / Mandiri)</option>
          <option value="qris">QRIS SmashCourt</option>
        </select>
      </div>

      <div class="mb-3" id="buktiWrap">
        <label class="form-label">Upload Bukti Pembayaran (JPG/PNG/WEBP, Maks 2MB)</label>
        <input type="file" name="bukti_bayar" accept="image/jpeg,image/png,image/webp" class="form-control">
      </div>

      <div class="mb-4">
        <label class="form-label">Catatan (Opsional)</label>
        <input type="text" name="catatan" class="form-control" placeholder="Contoh: Transfer dari BCA a.n. Andi">
      </div>

      <button type="submit" class="btn btn-primary btn-lg w-100">
        <i class="bi bi-check2-circle"></i> Kirim Pembayaran
      </button>
    </form>
  </div>

  <div class="col-lg-5">
    <div class="sc-card p-4">
      <h6 class="fw-bold mb-3"><i class="bi bi-bank me-1 text-success"></i> Informasi Rekening &amp; QRIS</h6>
      <div class="p-3 rounded-3 bg-light mb-3">
        <div class="small text-muted">Bank BCA</div>
        <div class="fw-extrabold fs-5">123-456-7890</div>
        <div class="small">a.n. PT SmashCourt Arena Indonesia</div>
      </div>
      <div class="p-3 rounded-3 bg-light mb-3">
        <div class="small text-muted">Bank Mandiri</div>
        <div class="fw-extrabold fs-5">140-009-8765432</div>
        <div class="small">a.n. PT SmashCourt Arena Indonesia</div>
      </div>
      <div class="small text-muted">
        <i class="bi bi-shield-check text-success me-1"></i>
        Total tagihan akan terverifikasi otomatis sesuai nominal pada data booking.
      </div>
    </div>
  </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', () => {
  const metode = document.getElementById('payMetode');
  const buktiWrap = document.getElementById('buktiWrap');
  const sync = () => {
    if (metode.value === 'tunai') {
      buktiWrap.classList.add('d-none');
    } else {
      buktiWrap.classList.remove('d-none');
    }
  };
  metode.addEventListener('change', sync);
  sync();
});
</script>
HTML;
require ROOT_PATH . '/includes/footer.php';
?>

