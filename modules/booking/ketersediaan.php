<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_permission('booking.view');

$tanggal = $_GET['tanggal'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
    $tanggal = date('Y-m-d');
}

$prevDate = date('Y-m-d', strtotime($tanggal . ' -1 day'));
$nextDate = date('Y-m-d', strtotime($tanggal . ' +1 day'));
$today = date('Y-m-d');
$currentHour = (int)date('H');

$lapanganList = $pdo->query("SELECT * FROM lapangan WHERE status = 'aktif' ORDER BY kode ASC")->fetchAll();

// Ambil semua booking aktif pada tanggal tersebut
$bStmt = $pdo->prepare("SELECT lapangan_id, jam_mulai, jam_selesai, status, nama_pemesan, kode_booking
                        FROM booking
                        WHERE tanggal = ? AND status IN ('pending', 'dikonfirmasi', 'selesai')");
$bStmt->execute([$tanggal]);
$bookings = $bStmt->fetchAll();

// Map occupied slots [lapangan_id][hour] => booking info
$occupied = [];
foreach ($bookings as $b) {
    $sH = (int)substr($b['jam_mulai'], 0, 2);
    $eH = (int)substr($b['jam_selesai'], 0, 2);
    for ($h = $sH; $h < $eH; $h++) {
        $occupied[(int)$b['lapangan_id']][$h] = $b;
    }
}

$pageTitle = 'Cek Ketersediaan Lapangan';
$activeMenu = 'ketersediaan';
require ROOT_PATH . '/includes/header.php';
?>

<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <a href="<?= e(url('modules/dashboard/index.php')) ?>">Dashboard</a>
      <i class="bi bi-chevron-right"></i>
      <span class="text-dark fw-semibold">Cek Ketersediaan</span>
    </div>
    <h1 class="sc-page-title">Jadwal &amp; Ketersediaan Lapangan</h1>
    <p class="sc-page-subtitle">Klik slot hijau yang tersedia (maks. 4 jam berurutan) untuk langsung memesan lapangan.</p>
  </div>
  <?php if (can('booking.create')): ?>
  <a href="<?= e(url('modules/booking/create.php?tanggal=' . $tanggal)) ?>" class="btn btn-primary">
    <i class="bi bi-plus-lg"></i> Form Booking
  </a>
  <?php endif; ?>
</div>

<!-- Filter Tanggal & Legenda -->
<div class="sc-card p-3 mb-4">
  <div class="row g-3 align-items-center justify-content-between">
    <div class="col-lg-6">
      <form method="GET" class="d-flex flex-wrap align-items-center gap-2">
        <a href="?tanggal=<?= e($prevDate) ?>" class="btn btn-outline-secondary" data-bs-toggle="tooltip" title="Hari Sebelumnya">
          <i class="bi bi-chevron-left"></i>
        </a>
        <div style="min-width: 230px;">
          <input type="text" name="tanggal" id="availDatePicker" class="form-control js-datepicker" value="<?= e($tanggal) ?>" onchange="this.form.submit()">
        </div>
        <a href="?tanggal=<?= e($nextDate) ?>" class="btn btn-outline-secondary" data-bs-toggle="tooltip" title="Hari Berikutnya">
          <i class="bi bi-chevron-right"></i>
        </a>
        <a href="?tanggal=<?= e($today) ?>" class="btn btn-outline-secondary">Hari Ini</a>
      </form>
    </div>
    <div class="col-lg-6 d-flex flex-wrap justify-content-lg-end gap-3 small fw-semibold">
      <span class="d-inline-flex align-items-center gap-1"><span class="rounded-2 d-inline-block" style="width:16px;height:16px;background:#ECFDF5;border:1.5px solid #0F9D74;"></span> Kosong</span>
      <span class="d-inline-flex align-items-center gap-1"><span class="rounded-2 d-inline-block" style="width:16px;height:16px;background:#FEF2F2;border:1.5px solid #DC2626;"></span> Terisi</span>
      <span class="d-inline-flex align-items-center gap-1"><span class="rounded-2 d-inline-block" style="width:16px;height:16px;background:#DBEAFE;border:1.5px solid #2563EB;"></span> Dipilih</span>
      <span class="d-inline-flex align-items-center gap-1"><span class="rounded-2 d-inline-block" style="width:16px;height:16px;background:#F1F5F9;border:1.5px solid #CBD5E1;"></span> Terlewat</span>
    </div>
  </div>
</div>

<!-- Bar Pilihan Slot -->
<div id="slotSelectionBar" class="alert alert-primary d-none align-items-center justify-content-between flex-wrap gap-2 rounded-4 shadow-sm mb-3">
  <div>
    <i class="bi bi-check-circle-fill me-2"></i>
    <strong id="selSummaryText">Slot dipilih</strong>
  </div>
  <div class="d-flex gap-2">
    <button type="button" class="btn btn-sm btn-outline-secondary" id="clearSelBtn">Reset</button>
    <?php if (can('booking.create')): ?>
    <a href="#" id="proceedBookingBtn" class="btn btn-sm btn-accent">Lanjut ke Booking <i class="bi bi-arrow-right"></i></a>
    <?php endif; ?>
  </div>
</div>

<!-- Grid Ketersediaan -->
<div class="sc-card overflow-hidden">
  <div class="sc-card-header">
    <div>
      <h5 class="sc-card-title"><?= format_tanggal_id($tanggal) ?></h5>
      <small class="text-muted">Kategori tarif: <strong><?= e(get_kategori_hari($tanggal)) ?></strong></small>
    </div>
  </div>
  <div class="sc-table-wrap">
    <table class="table sc-slot-grid-table mb-0">
      <thead>
        <tr>
          <th style="min-width: 115px;">Jam</th>
          <?php foreach ($lapanganList as $lap): ?>
          <th>
            <div class="fw-bold text-dark"><?= e($lap['kode']) ?></div>
            <div class="text-muted fw-normal text-capitalize" style="font-size: 11px;"><?= e($lap['tipe_lantai']) ?></div>
          </th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <?php for ($h = 8; $h < 22; $h++):
          $jamLabel = sprintf('%02d:00 - %02d:00', $h, $h + 1);
          $jamParam = sprintf('%02d:00', $h);
          $isPastSlot = ($tanggal < $today) || ($tanggal === $today && $h <= $currentHour);
        ?>
        <tr>
          <td class="fw-bold bg-light align-middle"><?= e($jamLabel) ?></td>
          <?php foreach ($lapanganList as $lap):
            $lid = (int)$lap['id'];
            $occ = $occupied[$lid][$h] ?? null;
            $priceCheck = calculate_court_price($pdo, $lid, $tanggal, $jamParam, 1);
          ?>
          <td>
            <?php if ($occ): ?>
              <div class="sc-slot-btn sc-slot-occupied" data-bs-toggle="tooltip" title="<?= e($occ['kode_booking']) ?> (<?= e(ucfirst($occ['status'])) ?>)">
                <span>Terisi</span>
                <small style="font-size: 10px; opacity: 0.85;"><?= e(is_member() ? 'Booked' : mb_strimwidth($occ['nama_pemesan'], 0, 14, '..')) ?></small>
              </div>
            <?php elseif ($isPastSlot || !$priceCheck['ok']): ?>
              <div class="sc-slot-btn sc-slot-past">
                <span><?= $isPastSlot ? 'Lewat' : 'Tutup' ?></span>
                <small style="font-size: 10px;">-</small>
              </div>
            <?php else: ?>
              <button type="button"
                      class="sc-slot-btn sc-slot-available js-avail-slot"
                      data-lapangan-id="<?= $lid ?>"
                      data-lapangan-name="<?= e($lap['kode'] . ' - ' . $lap['nama']) ?>"
                      data-hour="<?= $h ?>"
                      data-price="<?= (int)$priceCheck['total'] ?>">
                <span>Tersedia</span>
                <small style="font-size: 11px;"><?= format_rupiah($priceCheck['total']) ?></small>
              </button>
            <?php endif; ?>
          </td>
          <?php endforeach; ?>
        </tr>
        <?php endfor; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$tanggalJson = json_encode($tanggal);
$createBase = json_encode(url('modules/booking/create.php'));
$extraScripts = <<<HTML
<script>
document.addEventListener('DOMContentLoaded', () => {
  const tanggal = {$tanggalJson};
  const createBase = {$createBase};
  let selectedCourt = null;
  let selectedCourtName = '';
  let selectedHours = [];

  const bar = document.getElementById('slotSelectionBar');
  const summaryText = document.getElementById('selSummaryText');
  const proceedBtn = document.getElementById('proceedBookingBtn');
  const clearBtn = document.getElementById('clearSelBtn');

  function updateUI() {
    document.querySelectorAll('.js-avail-slot').forEach(btn => {
      const lid = btn.dataset.lapanganId;
      const hr = Number(btn.dataset.hour);
      if (lid === selectedCourt && selectedHours.includes(hr)) {
        btn.classList.add('sc-slot-selected');
      } else {
        btn.classList.remove('sc-slot-selected');
      }
    });

    if (selectedHours.length === 0) {
      bar.classList.add('d-none');
      bar.classList.remove('d-flex');
      return;
    }

    selectedHours.sort((a, b) => a - b);
    const startH = selectedHours[0];
    const durasi = selectedHours.length;
    const endH = startH + durasi;
    const pad = n => String(n).padStart(2, '0') + ':00';

    let totalPrice = 0;
    selectedHours.forEach(h => {
      const b = document.querySelector('.js-avail-slot[data-lapangan-id="' + selectedCourt + '"][data-hour="' + h + '"]');
      if (b) totalPrice += Number(b.dataset.price || 0);
    });

    summaryText.textContent = selectedCourtName + ' • ' + pad(startH) + ' - ' + pad(endH) + ' (' + durasi + ' jam) • Estimasi ' + window.formatRupiah(totalPrice);
    if (proceedBtn) {
      proceedBtn.href = createBase + '?lapangan_id=' + selectedCourt + '&tanggal=' + encodeURIComponent(tanggal) + '&jam_mulai=' + encodeURIComponent(pad(startH)) + '&durasi=' + durasi;
    }
    bar.classList.remove('d-none');
    bar.classList.add('d-flex');
  }

  document.querySelectorAll('.js-avail-slot').forEach(btn => {
    btn.addEventListener('click', () => {
      const lid = btn.dataset.lapanganId;
      const hr = Number(btn.dataset.hour);

      if (selectedCourt !== lid) {
        selectedCourt = lid;
        selectedCourtName = btn.dataset.lapanganName;
        selectedHours = [hr];
        updateUI();
        return;
      }

      if (selectedHours.includes(hr)) {
        // Hanya boleh deselect ujung agar tetap berurutan
        if (hr === Math.min(...selectedHours) || hr === Math.max(...selectedHours)) {
          selectedHours = selectedHours.filter(x => x !== hr);
          if (selectedHours.length === 0) selectedCourt = null;
        } else {
          selectedHours = [hr];
        }
        updateUI();
        return;
      }

      const minH = Math.min(...selectedHours);
      const maxH = Math.max(...selectedHours);
      if ((hr === minH - 1 || hr === maxH + 1) && selectedHours.length < 4) {
        selectedHours.push(hr);
      } else {
        if (selectedHours.length >= 4 && (hr === minH - 1 || hr === maxH + 1)) {
          window.scToast('warning', 'Maksimal durasi sekali booking adalah 4 jam.');
        }
        selectedHours = [hr];
      }
      updateUI();
    });
  });

  if (clearBtn) {
    clearBtn.addEventListener('click', () => {
      selectedCourt = null;
      selectedHours = [];
      updateUI();
    });
  }
});
</script>
HTML;
require ROOT_PATH . '/includes/footer.php';
?>

