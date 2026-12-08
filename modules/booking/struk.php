<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_permission('booking.view');

$user = current_user();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT b.*, l.kode AS kode_lapangan, l.nama AS nama_lapangan, l.tipe_lantai,
                              c.name AS petugas_input
                       FROM booking b
                       JOIN lapangan l ON l.id = b.lapangan_id
                       JOIN users c ON c.id = b.created_by
                       WHERE b.id = ? LIMIT 1");
$stmt->execute([$id]);
$booking = $stmt->fetch();

if (!$booking) {
    set_flash('error', 'Data booking tidak ditemukan.');
    redirect('modules/booking/index.php');
}
if (is_member() && (int)$booking['user_id'] !== (int)$user['id']) {
    http_response_code(403);
    require ROOT_PATH . '/errors/403.php';
    exit;
}

$fasStmt = $pdo->prepare("SELECT bf.*, f.nama AS nama_fasilitas, f.satuan
                          FROM booking_fasilitas bf
                          JOIN fasilitas f ON f.id = bf.fasilitas_id
                          WHERE bf.booking_id = ?");
$fasStmt->execute([$id]);
$fasilitasRows = $fasStmt->fetchAll();

$payStmt = $pdo->prepare("SELECT * FROM pembayaran WHERE booking_id = ? ORDER BY id DESC LIMIT 1");
$payStmt->execute([$id]);
$payment = $payStmt->fetch();

$isLunas = $payment && $payment['status'] === 'lunas';

$pageTitle = 'Struk ' . $booking['kode_booking'];
$useAppShell = false;
require ROOT_PATH . '/includes/header.php';
?>

<style>
  .sc-receipt-sheet {
    max-width: 720px;
    margin: 32px auto;
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 16px;
    padding: 40px;
    position: relative;
    box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
  }
  .sc-stamp {
    position: absolute;
    top: 120px;
    right: 42px;
    padding: 8px 22px;
    border: 4px solid #16A34A;
    color: #16A34A;
    font-size: 24px;
    font-weight: 800;
    letter-spacing: 0.14em;
    border-radius: 10px;
    transform: rotate(-12deg);
    opacity: 0.85;
  }
  .sc-stamp.unpaid {
    border-color: #F59E0B;
    color: #D97706;
  }
  @media print {
    body { background: #fff !important; }
    .sc-receipt-sheet {
      margin: 0;
      border: none;
      box-shadow: none;
      padding: 16px;
    }
  }
</style>

<div class="container py-3">
  <div class="d-flex justify-content-between align-items-center mb-3 no-print" style="max-width: 720px; margin: 0 auto;">
    <a href="<?= e(url('modules/booking/detail.php?id=' . $id)) ?>" class="btn btn-outline-secondary">
      <i class="bi bi-arrow-left"></i> Kembali ke Detail
    </a>
    <button type="button" onclick="window.print()" class="btn btn-primary">
      <i class="bi bi-printer"></i> Cetak / Simpan PDF
    </button>
  </div>

  <div class="sc-receipt-sheet">
    <div class="sc-stamp <?= $isLunas ? '' : 'unpaid' ?>">
      <?= $isLunas ? 'LUNAS' : ($payment && $payment['status'] === 'menunggu' ? 'VERIFIKASI' : 'BELUM LUNAS') ?>
    </div>

    <div class="d-flex justify-content-between align-items-start pb-4 mb-4 border-bottom">
      <div class="d-flex align-items-center gap-3">
        <span class="sc-brand-icon" style="width: 48px; height: 48px;">
          <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M12 2L8 10h8L12 2z"/><path d="M9.5 10l-1.5 6h8l-1.5-6"/><circle cx="12" cy="19" r="3"/>
          </svg>
        </span>
        <div>
          <h3 class="fw-extrabold mb-0" style="color: #0F172A;">SmashCourt</h3>
          <div class="small text-muted">Jl. Olahraga Raya No. 88, Jakarta • Telp (021) 555-8899</div>
        </div>
      </div>
      <div class="text-end">
        <div class="small text-muted text-uppercase fw-bold">Struk / Invoice</div>
        <div class="fw-extrabold fs-5 text-dark"><?= e($booking['kode_booking']) ?></div>
        <div class="small text-muted"><?= format_datetime_id($booking['created_at']) ?></div>
      </div>
    </div>

    <div class="row g-3 mb-4">
      <div class="col-6">
        <div class="small text-muted">Kepada Pemesan</div>
        <div class="fw-bold"><?= e($booking['nama_pemesan']) ?></div>
        <div class="small text-muted"><?= e($booking['no_hp_pemesan'] ?: '-') ?></div>
      </div>
      <div class="col-6 text-end">
        <div class="small text-muted">Metode Pembayaran</div>
        <div class="fw-bold text-uppercase"><?= e($payment['metode'] ?? 'Belum dipilih') ?></div>
        <div class="small text-muted"><?= e($payment['kode_pembayaran'] ?? '-') ?></div>
      </div>
    </div>

    <table class="table border mb-4">
      <thead>
        <tr>
          <th>Deskripsi Layanan</th>
          <th class="text-center">Qty</th>
          <th class="text-end">Total</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>
            <div class="fw-bold"><?= e($booking['kode_lapangan']) ?> — <?= e($booking['nama_lapangan']) ?></div>
            <small class="text-muted"><?= format_tanggal_id($booking['tanggal']) ?> • <?= format_jam($booking['jam_mulai']) ?> - <?= format_jam($booking['jam_selesai']) ?></small>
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
        <tr class="table-light">
          <th colspan="2" class="text-end fs-6">TOTAL BAYAR</th>
          <th class="text-end fs-5 text-success"><?= format_rupiah($booking['total_harga']) ?></th>
        </tr>
      </tfoot>
    </table>

    <div class="d-flex justify-content-between align-items-center small text-muted pt-3 border-top">
      <div>Petugas: <?= e($booking['petugas_input']) ?></div>
      <div>Terima kasih telah bermain di SmashCourt!</div>
    </div>
  </div>
</div>

<?php require ROOT_PATH . '/includes/footer.php'; ?>

