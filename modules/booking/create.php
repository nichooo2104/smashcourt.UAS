<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_permission('booking.create');

$user = current_user();
$lapanganList = $pdo->query("SELECT * FROM lapangan WHERE status = 'aktif' ORDER BY kode ASC")->fetchAll();
$fasilitasList = $pdo->query("SELECT * FROM fasilitas WHERE status = 'tersedia' AND stok > 0 ORDER BY kategori ASC, nama ASC")->fetchAll();

$members = [];
if (!is_member()) {
    $members = $pdo->query("SELECT u.id, u.name, u.phone, u.email FROM users u WHERE u.is_active = 1 ORDER BY u.name ASC")->fetchAll();
}

$preLapangan = (int)($_GET['lapangan_id'] ?? ($lapanganList[0]['id'] ?? 0));
$preTanggal = $_GET['tanggal'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $preTanggal) || $preTanggal < date('Y-m-d')) {
    $preTanggal = date('Y-m-d');
}
$preJam = $_GET['jam_mulai'] ?? '';
$preDurasi = max(1, min(4, (int)($_GET['durasi'] ?? 1)));

$errors = [];

if (is_post()) {
    verify_csrf();

    $lapanganId = (int)($_POST['lapangan_id'] ?? 0);
    $tanggal = trim($_POST['tanggal'] ?? '');
    $jamMulai = trim($_POST['jam_mulai'] ?? '');
    $durasi = (int)($_POST['durasi'] ?? 1);
    $catatan = trim($_POST['catatan'] ?? '');
    $fasQtyInput = $_POST['fasilitas'] ?? []; // [fasilitas_id => qty]

    if (is_member()) {
        $targetUserId = (int)$user['id'];
        $namaPemesan = trim($_POST['nama_pemesan'] ?? $user['name']);
        $noHpPemesan = trim($_POST['no_hp_pemesan'] ?? ($user['phone'] ?? ''));
    } else {
        $targetUserId = (int)($_POST['user_id'] ?? $user['id']);
        $namaPemesan = trim($_POST['nama_pemesan'] ?? '');
        $noHpPemesan = trim($_POST['no_hp_pemesan'] ?? '');
        if ($namaPemesan === '' && $targetUserId > 0) {
            $uStmt = $pdo->prepare("SELECT name, phone FROM users WHERE id = ?");
            $uStmt->execute([$targetUserId]);
            $uRow = $uStmt->fetch();
            if ($uRow) {
                $namaPemesan = $uRow['name'];
                if ($noHpPemesan === '') {
                    $noHpPemesan = $uRow['phone'] ?? '';
                }
            }
        }
    }

    // Validasi dasar
    $today = date('Y-m-d');
    if ($lapanganId <= 0) {
        $errors[] = 'Pilih lapangan terlebih dahulu.';
    } else {
        $lChk = $pdo->prepare("SELECT * FROM lapangan WHERE id = ? AND status = 'aktif'");
        $lChk->execute([$lapanganId]);
        if (!$lChk->fetch()) {
            $errors[] = 'Lapangan tidak valid atau sedang dalam pemeliharaan.';
        }
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || $tanggal < $today) {
        $errors[] = 'Tidak dapat melakukan booking pada tanggal yang sudah lewat.';
    }

    if (!preg_match('/^\d{2}:00$/', $jamMulai)) {
        $errors[] = 'Format jam mulai tidak valid.';
    } else {
        $startHour = (int)substr($jamMulai, 0, 2);
        if ($tanggal === $today && $startHour <= (int)date('H')) {
            $errors[] = 'Jam mulai yang dipilih sudah terlewat.';
        }
    }

    if ($durasi < 1 || $durasi > 4) {
        $errors[] = 'Durasi bermain harus 1 sampai 4 jam.';
    }

    if (mb_strlen($namaPemesan) < 2) {
        $errors[] = 'Nama pemesan wajib diisi.';
    }

    // Hitung harga lapangan di server
    $priceRes = ['ok' => false, 'total' => 0];
    if (empty($errors)) {
        $priceRes = calculate_court_price($pdo, $lapanganId, $tanggal, $jamMulai, $durasi);
        if (!$priceRes['ok']) {
            $errors[] = $priceRes['error'];
        }
    }

    // Validasi & hitung fasilitas di server
    $selectedFacilities = [];
    $hargaFasilitas = 0;
    if (empty($errors) && is_array($fasQtyInput)) {
        foreach ($fasQtyInput as $fid => $qty) {
            $fid = (int)$fid;
            $qty = (int)$qty;
            if ($fid > 0 && $qty > 0) {
                $fStmt = $pdo->prepare("SELECT * FROM fasilitas WHERE id = ? AND status = 'tersedia'");
                $fStmt->execute([$fid]);
                $fRow = $fStmt->fetch();
                if (!$fRow) {
                    $errors[] = 'Salah satu fasilitas tidak tersedia.';
                    break;
                }
                if ($qty > (int)$fRow['stok']) {
                    $errors[] = 'Stok ' . $fRow['nama'] . ' tidak mencukupi (tersedia: ' . $fRow['stok'] . ').';
                    break;
                }
                $sub = (int)$fRow['harga_sewa'] * $qty;
                $hargaFasilitas += $sub;
                $selectedFacilities[] = [
                    'fasilitas_id' => $fid,
                    'qty'          => $qty,
                    'harga_satuan' => (int)$fRow['harga_sewa'],
                    'subtotal'     => $sub,
                ];
            }
        }
    }

    if (empty($errors)) {
        $startHour = (int)substr($jamMulai, 0, 2);
        $jamMulaiDb = sprintf('%02d:00:00', $startHour);
        $jamSelesaiDb = sprintf('%02d:00:00', $startHour + $durasi);

        try {
            $pdo->beginTransaction();

            // Lock baris kandidat untuk cegah race condition double booking
            $lockStmt = $pdo->prepare("SELECT id FROM booking
                                       WHERE lapangan_id = ? AND tanggal = ?
                                         AND status IN ('pending', 'dikonfirmasi', 'selesai')
                                         AND jam_mulai < ? AND jam_selesai > ?
                                       FOR UPDATE");
            $lockStmt->execute([$lapanganId, $tanggal, $jamSelesaiDb, $jamMulaiDb]);
            if ($lockStmt->fetch()) {
                $pdo->rollBack();
                $errors[] = 'Maaf, jadwal lapangan pada jam tersebut baru saja terisi (anti double-booking). Silakan pilih jam lain.';
            } else {
                $kodeBooking = generate_booking_code($pdo);
                $hargaLapangan = (int)$priceRes['total'];
                $totalHarga = $hargaLapangan + $hargaFasilitas;

                $payCashNow = !is_member() && !empty($_POST['bayar_tunai_langsung']) && can('pembayaran.create');
                $statusBooking = $payCashNow ? 'dikonfirmasi' : 'pending';
                $expiredAt = $payCashNow ? null : date('Y-m-d H:i:s', strtotime('+' . BOOKING_EXPIRE_HOURS . ' hours'));

                $ins = $pdo->prepare("INSERT INTO booking
                    (kode_booking, user_id, created_by, nama_pemesan, no_hp_pemesan, lapangan_id, tanggal, jam_mulai, jam_selesai, durasi, harga_lapangan, harga_fasilitas, total_harga, status, catatan, expired_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $ins->execute([
                    $kodeBooking,
                    $targetUserId,
                    $user['id'],
                    $namaPemesan,
                    $noHpPemesan,
                    $lapanganId,
                    $tanggal,
                    $jamMulaiDb,
                    $jamSelesaiDb,
                    $durasi,
                    $hargaLapangan,
                    $hargaFasilitas,
                    $totalHarga,
                    $statusBooking,
                    $catatan,
                    $expiredAt,
                ]);
                $bookingId = (int)$pdo->lastInsertId();

                if (!empty($selectedFacilities)) {
                    $insFas = $pdo->prepare("INSERT INTO booking_fasilitas (booking_id, fasilitas_id, qty, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)");
                    foreach ($selectedFacilities as $sf) {
                        $insFas->execute([$bookingId, $sf['fasilitas_id'], $sf['qty'], $sf['harga_satuan'], $sf['subtotal']]);
                    }
                }

                if ($payCashNow) {
                    $kodePay = generate_payment_code($pdo);
                    $insPay = $pdo->prepare("INSERT INTO pembayaran (booking_id, kode_pembayaran, metode, jumlah, status, verified_by, verified_at, catatan)
                                             VALUES (?, ?, 'tunai', ?, 'lunas', ?, NOW(), 'Pembayaran tunai langsung saat walk-in')");
                    $insPay->execute([$bookingId, $kodePay, $totalHarga, $user['id']]);
                }

                $pdo->commit();
                set_flash('success', 'Booking ' . $kodeBooking . ' berhasil dibuat!');
                redirect('modules/booking/detail.php?id=' . $bookingId);
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Terjadi kesalahan saat menyimpan booking: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Buat Booking Baru';
$activeMenu = 'booking_create';
require ROOT_PATH . '/includes/header.php';
?>

<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <a href="<?= e(url('modules/dashboard/index.php')) ?>">Dashboard</a>
      <i class="bi bi-chevron-right"></i>
      <a href="<?= e(url('modules/booking/index.php')) ?>">Booking</a>
      <i class="bi bi-chevron-right"></i>
      <span class="text-dark fw-semibold">Buat Baru</span>
    </div>
    <h1 class="sc-page-title"><?= is_kasir() ? 'Input Booking Walk-in / Member' : 'Booking Lapangan Online' ?></h1>
    <p class="sc-page-subtitle">Ikuti 4 langkah mudah untuk memilih lapangan, jam bermain, serta fasilitas tambahan.</p>
  </div>
  <a href="<?= e(url('modules/booking/ketersediaan.php')) ?>" class="btn btn-outline-secondary">
    <i class="bi bi-calendar2-week"></i> Cek Grid Ketersediaan
  </a>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger rounded-4 mb-4">
  <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Tidak dapat memproses booking:</div>
  <ul class="mb-0 small">
    <?php foreach ($errors as $err): ?>
      <li><?= e($err) ?></li>
    <?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<!-- Stepper Indicator -->
<div class="sc-stepper">
  <div class="sc-step active" data-step-ind="1">
    <span class="sc-step-num">1</span>
    <div class="d-none d-sm-block"><div class="fw-bold small">Tanggal &amp; Lapangan</div></div>
  </div>
  <div class="sc-step" data-step-ind="2">
    <span class="sc-step-num">2</span>
    <div class="d-none d-sm-block"><div class="fw-bold small">Jam &amp; Durasi</div></div>
  </div>
  <div class="sc-step" data-step-ind="3">
    <span class="sc-step-num">3</span>
    <div class="d-none d-sm-block"><div class="fw-bold small">Sewa Alat</div></div>
  </div>
  <div class="sc-step" data-step-ind="4">
    <span class="sc-step-num">4</span>
    <div class="d-none d-sm-block"><div class="fw-bold small">Konfirmasi</div></div>
  </div>
</div>

<form method="POST" id="bookingWizardForm" class="js-submit-loading">
  <?= csrf_field() ?>
  <div class="row g-4">
    <!-- Kiri: Konten Stepper -->
    <div class="col-lg-8">
      <!-- STEP 1 -->
      <div class="sc-card p-4 mb-3 wizard-step" data-step="1">
        <h5 class="fw-bold mb-3">1. Pilih Tanggal, Lapangan &amp; Pemesan</h5>

        <div class="row g-3 mb-4">
          <div class="col-md-6">
            <label class="form-label">Tanggal Bermain</label>
            <input type="text" name="tanggal" id="bkTanggal" class="form-control js-datepicker" data-min-date="today" value="<?= e($preTanggal) ?>" required>
          </div>
          <?php if (!is_member()): ?>
          <div class="col-md-6">
            <label class="form-label">Akun Member (Opsional / Walk-in)</label>
            <select name="user_id" id="bkUserSelect" class="form-select">
              <?php foreach ($members as $m): ?>
                <option value="<?= (int)$m['id'] ?>" data-name="<?= e($m['name']) ?>" data-phone="<?= e($m['phone'] ?? '') ?>" <?= (int)$m['id'] === (int)$user['id'] ? 'selected' : '' ?>>
                  <?= e($m['name']) ?> (<?= e($m['email']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <?php endif; ?>
          <div class="col-md-6">
            <label class="form-label">Nama Pemesan / Tim</label>
            <input type="text" name="nama_pemesan" id="bkNamaPemesan" class="form-control" value="<?= e($user['name']) ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">No. HP / WhatsApp</label>
            <input type="text" name="no_hp_pemesan" id="bkPhonePemesan" class="form-control" value="<?= e($user['phone'] ?? '') ?>" placeholder="0812xxxxxxxx" required>
          </div>
        </div>

        <label class="form-label mb-2">Pilih Lapangan</label>
        <div class="row g-3 mb-4">
          <?php foreach ($lapanganList as $lap): ?>
          <div class="col-md-6">
            <label class="d-block cursor-pointer h-100">
              <input type="radio" name="lapangan_id" value="<?= (int)$lap['id'] ?>" class="btn-check js-lapangan-radio"
                     data-nama="<?= e($lap['kode'] . ' — ' . $lap['nama']) ?>"
                     <?= (int)$lap['id'] === $preLapangan ? 'checked' : '' ?>>
              <div class="sc-card p-3 h-100 border-2 court-radio-card">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <span class="badge bg-light text-dark border"><?= e($lap['kode']) ?></span>
                  <span class="small text-success fw-semibold"><?= e($lap['tipe_lantai']) ?></span>
                </div>
                <div class="fw-bold"><?= e($lap['nama']) ?></div>
                <small class="text-muted"><?= e(mb_strimwidth($lap['deskripsi'] ?? '', 0, 75, '...')) ?></small>
              </div>
            </label>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="d-flex justify-content-end">
          <button type="button" class="btn btn-primary js-next-step" data-next="2">Lanjut: Pilih Jam <i class="bi bi-arrow-right"></i></button>
        </div>
      </div>

      <!-- STEP 2 -->
      <div class="sc-card p-4 mb-3 wizard-step d-none" data-step="2">
        <h5 class="fw-bold mb-3">2. Pilih Jam Mulai &amp; Durasi (1 - 4 Jam)</h5>

        <div class="row g-3 mb-3 align-items-end">
          <div class="col-md-6">
            <label class="form-label">Durasi Bermain</label>
            <select name="durasi" id="bkDurasi" class="form-select">
              <?php for ($d = 1; $d <= 4; $d++): ?>
                <option value="<?= $d ?>" <?= $preDurasi === $d ? 'selected' : '' ?>><?= $d ?> Jam</option>
              <?php endfor; ?>
            </select>
          </div>
          <div class="col-md-6">
            <div class="small text-muted">Klik salah satu jam mulai yang tersedia di bawah ini. Sistem otomatis memvalidasi ketersediaan sesuai durasi pilihan Anda.</div>
          </div>
        </div>

        <input type="hidden" name="jam_mulai" id="bkJamMulai" value="<?= e($preJam) ?>">

        <div id="slotsLoading" class="text-center py-4 d-none">
          <div class="spinner-border text-success" role="status"></div>
          <div class="small text-muted mt-2">Memuat ketersediaan slot...</div>
        </div>
        <div id="slotsGrid" class="row g-2 mb-4"></div>

        <div class="d-flex justify-content-between">
          <button type="button" class="btn btn-outline-secondary js-prev-step" data-prev="1"><i class="bi bi-arrow-left"></i> Kembali</button>
          <button type="button" class="btn btn-primary js-next-step" data-next="3">Lanjut: Sewa Alat <i class="bi bi-arrow-right"></i></button>
        </div>
      </div>

      <!-- STEP 3 -->
      <div class="sc-card p-4 mb-3 wizard-step d-none" data-step="3">
        <h5 class="fw-bold mb-1">3. Tambah Sewa Fasilitas / Alat (Opsional)</h5>
        <p class="text-muted small mb-3">Pilih perlengkapan tambahan yang ingin disiapkan di lapangan.</p>

        <div class="row g-3 mb-4">
          <?php foreach ($fasilitasList as $fas): ?>
          <div class="col-md-6">
            <div class="p-3 rounded-3 border d-flex justify-content-between align-items-center gap-2 h-100">
              <div>
                <span class="badge bg-light text-dark border mb-1"><?= e($fas['kategori']) ?></span>
                <div class="fw-bold small"><?= e($fas['nama']) ?></div>
                <div class="text-success fw-bold small"><?= format_rupiah($fas['harga_sewa']) ?> <span class="text-muted fw-normal">/ <?= e($fas['satuan']) ?></span></div>
                <small class="text-muted">Stok: <?= (int)$fas['stok'] ?></small>
              </div>
              <div style="width: 90px;">
                <input type="number"
                       name="fasilitas[<?= (int)$fas['id'] ?>]"
                       class="form-control text-center js-fas-qty"
                       min="0"
                       max="<?= (int)$fas['stok'] ?>"
                       value="0"
                       data-name="<?= e($fas['nama']) ?>"
                       data-price="<?= (int)$fas['harga_sewa'] ?>">
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="d-flex justify-content-between">
          <button type="button" class="btn btn-outline-secondary js-prev-step" data-prev="2"><i class="bi bi-arrow-left"></i> Kembali</button>
          <button type="button" class="btn btn-primary js-next-step" data-next="4">Lanjut: Konfirmasi <i class="bi bi-arrow-right"></i></button>
        </div>
      </div>

      <!-- STEP 4 -->
      <div class="sc-card p-4 mb-3 wizard-step d-none" data-step="4">
        <h5 class="fw-bold mb-3">4. Catatan &amp; Konfirmasi Pemesanan</h5>

        <div class="mb-3">
          <label class="form-label">Catatan Tambahan (Opsional)</label>
          <textarea name="catatan" class="form-control" rows="3" placeholder="Misal: Minta raket dengan senar kencang atau sepatu ukuran 42..."></textarea>
        </div>

        <?php if (!is_member() && can('pembayaran.create')): ?>
        <div class="p-3 rounded-3 border bg-light mb-4">
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="payCashNow" name="bayar_tunai_langsung" value="1">
            <label class="form-check-label fw-bold text-success" for="payCashNow">
              Terima Pembayaran Tunai Langsung (Status otomatis Dikonfirmasi &amp; Lunas)
            </label>
          </div>
          <small class="text-muted d-block mt-1">Aktifkan opsi ini jika tamu walk-in langsung membayar tunai di kasir sekarang.</small>
        </div>
        <?php else: ?>
        <div class="alert alert-info small rounded-3 mb-4">
          <i class="bi bi-info-circle-fill me-1"></i>
          Setelah booking dibuat, Anda akan diarahkan ke halaman detail untuk mengunggah bukti pembayaran (batas waktu 2 jam).
        </div>
        <?php endif; ?>

        <div class="d-flex justify-content-between">
          <button type="button" class="btn btn-outline-secondary js-prev-step" data-prev="3"><i class="bi bi-arrow-left"></i> Kembali</button>
          <button type="submit" class="btn btn-primary btn-lg">
            <i class="bi bi-check2-circle"></i> Konfirmasi &amp; Buat Booking
          </button>
        </div>
      </div>
    </div>

    <!-- Kanan: Sticky Summary Card -->
    <div class="col-lg-4">
      <div class="sc-card p-4 position-sticky" style="top: 90px;">
        <h6 class="fw-bold text-uppercase text-muted small mb-3" style="letter-spacing: 0.06em;">Ringkasan Pesanan</h6>

        <div class="mb-3 pb-3 border-bottom">
          <div class="small text-muted">Lapangan</div>
          <div class="fw-bold" id="sumLapangan">-</div>
          <div class="small text-muted mt-2">Tanggal &amp; Jam</div>
          <div class="fw-bold" id="sumJadwal">-</div>
        </div>

        <div class="mb-3 pb-3 border-bottom">
          <div class="d-flex justify-content-between small mb-1">
            <span class="text-muted">Sewa Lapangan</span>
            <strong id="sumHargaLapangan">Rp 0</strong>
          </div>
          <div id="sumFasList" class="small text-muted mb-1"></div>
          <div class="d-flex justify-content-between small">
            <span class="text-muted">Sewa Alat / Fasilitas</span>
            <strong id="sumHargaFasilitas">Rp 0</strong>
          </div>
        </div>

        <div class="d-flex justify-content-between align-items-center">
          <span class="fw-bold">Total Pembayaran</span>
          <span class="fs-4 fw-extrabold text-success" id="sumTotalHarga">Rp 0</span>
        </div>
      </div>
    </div>
  </div>
</form>

<style>
  .btn-check:checked + .court-radio-card {
    border-color: var(--sc-primary) !important;
    background: rgba(15, 157, 116, 0.05);
    box-shadow: 0 0 0 3px var(--sc-primary-soft);
  }
</style>

<?php
$apiSlotsUrl = json_encode(url('modules/booking/api_slots.php'));
$preJamJson = json_encode($preJam);
$extraScripts = <<<HTML
<script>
document.addEventListener('DOMContentLoaded', () => {
  const apiUrl = {$apiSlotsUrl};
  let currentSlots = [];
  let selectedJam = {$preJamJson};

  const tanggalEl = document.getElementById('bkTanggal');
  const durasiEl = document.getElementById('bkDurasi');
  const jamHiddenEl = document.getElementById('bkJamMulai');
  const slotsGrid = document.getElementById('slotsGrid');
  const slotsLoading = document.getElementById('slotsLoading');
  const userSelect = document.getElementById('bkUserSelect');

  if (userSelect) {
    userSelect.addEventListener('change', () => {
      const opt = userSelect.options[userSelect.selectedIndex];
      if (opt) {
        document.getElementById('bkNamaPemesan').value = opt.dataset.name || '';
        document.getElementById('bkPhonePemesan').value = opt.dataset.phone || '';
      }
    });
  }

  function getSelectedLapangan() {
    const r = document.querySelector('.js-lapangan-radio:checked');
    return r ? { id: r.value, nama: r.dataset.nama } : { id: 0, nama: '-' };
  }

  function showStep(stepNum) {
    document.querySelectorAll('.wizard-step').forEach(el => {
      el.classList.toggle('d-none', Number(el.dataset.step) !== stepNum);
    });
    document.querySelectorAll('[data-step-ind]').forEach(el => {
      const n = Number(el.dataset.stepInd);
      el.classList.remove('active', 'completed');
      if (n === stepNum) el.classList.add('active');
      else if (n < stepNum) el.classList.add('completed');
    });
    if (stepNum === 2) {
      loadSlots();
    }
    updateSummary();
  }

  document.querySelectorAll('.js-next-step').forEach(btn => {
    btn.addEventListener('click', () => {
      const next = Number(btn.dataset.next);
      if (next === 3 && !jamHiddenEl.value) {
        window.scToast('warning', 'Pilih jam mulai bermain terlebih dahulu.');
        return;
      }
      showStep(next);
    });
  });

  document.querySelectorAll('.js-prev-step').forEach(btn => {
    btn.addEventListener('click', () => showStep(Number(btn.dataset.prev)));
  });

  async function loadSlots() {
    const lap = getSelectedLapangan();
    if (!lap.id || !tanggalEl.value) return;

    slotsLoading.classList.remove('d-none');
    slotsGrid.innerHTML = '';

    try {
      const res = await fetch(apiUrl + '?lapangan_id=' + lap.id + '&tanggal=' + encodeURIComponent(tanggalEl.value));
      const data = await res.json();
      currentSlots = data.slots || [];
      renderSlots();
    } catch (e) {
      slotsGrid.innerHTML = '<div class="col-12 text-danger small">Gagal memuat slot jadwal.</div>';
    } finally {
      slotsLoading.classList.add('d-none');
    }
  }

  function canStartAt(startHour, durasi) {
    if (startHour + durasi > 22) return false;
    for (let i = 0; i < durasi; i++) {
      const s = currentSlots.find(x => x.hour === startHour + i);
      if (!s || !s.available) return false;
    }
    return true;
  }

  function computeCourtPrice(startHour, durasi) {
    let total = 0;
    for (let i = 0; i < durasi; i++) {
      const s = currentSlots.find(x => x.hour === startHour + i);
      if (s) total += Number(s.harga || 0);
    }
    return total;
  }

  function renderSlots() {
    const durasi = Number(durasiEl.value || 1);
    slotsGrid.innerHTML = '';

    if (selectedJam) {
      const sh = Number(selectedJam.substring(0, 2));
      if (!canStartAt(sh, durasi)) {
        selectedJam = '';
        jamHiddenEl.value = '';
      }
    }

    currentSlots.forEach(s => {
      const ok = canStartAt(s.hour, durasi);
      const isSelected = selectedJam === s.jam_mulai;
      const col = document.createElement('div');
      col.className = 'col-6 col-md-4 col-xl-3';

      const btn = document.createElement('button');
      btn.type = 'button';
      btn.disabled = !ok;
      btn.className = 'sc-slot-btn w-100 ' + (s.occupied ? 'sc-slot-occupied' : (s.past ? 'sc-slot-past' : (isSelected ? 'sc-slot-selected' : (ok ? 'sc-slot-available' : 'sc-slot-past'))));
      btn.innerHTML = '<span>' + s.jam_mulai + '</span><small>' + (s.occupied ? 'Terisi' : (s.past ? 'Lewat' : (ok ? window.formatRupiah(s.harga) : 'Tdk cukup durasi'))) + '</small>';

      if (ok) {
        btn.addEventListener('click', () => {
          selectedJam = s.jam_mulai;
          jamHiddenEl.value = s.jam_mulai;
          renderSlots();
          updateSummary();
        });
      }
      col.appendChild(btn);
      slotsGrid.appendChild(col);
    });
    updateSummary();
  }

  function updateSummary() {
    const lap = getSelectedLapangan();
    const durasi = Number(durasiEl.value || 1);
    document.getElementById('sumLapangan').textContent = lap.nama;

    let courtTotal = 0;
    if (jamHiddenEl.value && currentSlots.length > 0) {
      const sh = Number(jamHiddenEl.value.substring(0, 2));
      const endStr = String(sh + durasi).padStart(2, '0') + ':00';
      document.getElementById('sumJadwal').textContent = tanggalEl.value + ' • ' + jamHiddenEl.value + ' - ' + endStr + ' (' + durasi + ' jam)';
      courtTotal = computeCourtPrice(sh, durasi);
    } else {
      document.getElementById('sumJadwal').textContent = tanggalEl.value + ' (Pilih jam di Langkah 2)';
    }

    let fasTotal = 0;
    const fasHtml = [];
    document.querySelectorAll('.js-fas-qty').forEach(inp => {
      const qty = Math.max(0, Number(inp.value || 0));
      if (qty > 0) {
        const sub = qty * Number(inp.dataset.price || 0);
        fasTotal += sub;
        fasHtml.push('<div>• ' + inp.dataset.name + ' x' + qty + '</div>');
      }
    });

    document.getElementById('sumFasList').innerHTML = fasHtml.join('');
    document.getElementById('sumHargaLapangan').textContent = window.formatRupiah(courtTotal);
    document.getElementById('sumHargaFasilitas').textContent = window.formatRupiah(fasTotal);
    document.getElementById('sumTotalHarga').textContent = window.formatRupiah(courtTotal + fasTotal);
  }

  document.querySelectorAll('.js-lapangan-radio').forEach(r => r.addEventListener('change', () => {
    loadSlots();
    updateSummary();
  }));
  tanggalEl.addEventListener('change', () => {
    loadSlots();
    updateSummary();
  });
  durasiEl.addEventListener('change', () => {
    renderSlots();
    updateSummary();
  });
  document.querySelectorAll('.js-fas-qty').forEach(inp => inp.addEventListener('input', updateSummary));

  loadSlots();
  updateSummary();
});
</script>
HTML;
require ROOT_PATH . '/includes/footer.php';
?>

