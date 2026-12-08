<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_permission('jadwal.view');

$filterLapangan = (int)($_GET['lapangan_id'] ?? 0);
$lapanganList = $pdo->query("SELECT id, kode, nama FROM lapangan ORDER BY kode ASC")->fetchAll();

$sql = "SELECT j.*, l.kode AS kode_lapangan, l.nama AS nama_lapangan
        FROM jadwal_harga j
        JOIN lapangan l ON l.id = j.lapangan_id";
$params = [];
if ($filterLapangan > 0) {
    $sql .= " WHERE j.lapangan_id = ?";
    $params[] = $filterLapangan;
}
$sql .= " ORDER BY l.kode ASC, j.hari ASC, j.jam_mulai ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$jadwalList = $stmt->fetchAll();

$pageTitle = 'Jadwal & Tarif Harga';
$activeMenu = 'jadwal';
require ROOT_PATH . '/includes/header.php';
?>

<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <a href="<?= e(url('modules/dashboard/index.php')) ?>">Dashboard</a>
      <i class="bi bi-chevron-right"></i>
      <span class="text-dark fw-semibold">Jadwal &amp; Harga</span>
    </div>
    <h1 class="sc-page-title">Jadwal Operasional &amp; Tarif Harga</h1>
    <p class="sc-page-subtitle">Atur jam buka-tutup dan tarif per jam (Weekday, Weekend, dan Prime Time) per lapangan.</p>
  </div>
  <?php if (can('jadwal.create')): ?>
  <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#jadwalModal" onclick="openJadwalModal()">
    <i class="bi bi-plus-lg"></i> Tambah Jadwal &amp; Tarif
  </button>
  <?php endif; ?>
</div>

<div class="sc-card mb-3 p-3">
  <form method="GET" class="row g-2 align-items-center">
    <div class="col-md-4">
      <select name="lapangan_id" class="form-select" onchange="this.form.submit()">
        <option value="0">Semua Lapangan</option>
        <?php foreach ($lapanganList as $lp): ?>
          <option value="<?= (int)$lp['id'] ?>" <?= $filterLapangan === (int)$lp['id'] ? 'selected' : '' ?>>
            <?= e($lp['kode']) ?> — <?= e($lp['nama']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php if ($filterLapangan > 0): ?>
    <div class="col-auto">
      <a href="<?= e(url('modules/jadwal/index.php')) ?>" class="btn btn-outline-secondary">Reset Filter</a>
    </div>
    <?php endif; ?>
  </form>
</div>

<div class="sc-card">
  <div class="sc-table-wrap p-3">
    <table class="table table-hover table-striped js-datatable w-100">
      <thead>
        <tr>
          <th>Lapangan</th>
          <th>Hari / Kategori</th>
          <th>Jam Berlaku</th>
          <th>Sesi</th>
          <th>Harga / Jam</th>
          <th>Status</th>
          <?php if (can('jadwal.update') || can('jadwal.delete')): ?>
          <th class="text-end">Aksi</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($jadwalList as $row): ?>
        <tr>
          <td>
            <span class="badge bg-light text-dark border me-1"><?= e($row['kode_lapangan']) ?></span>
            <span class="fw-semibold"><?= e($row['nama_lapangan']) ?></span>
          </td>
          <td><?= e($row['hari']) ?></td>
          <td><?= format_jam($row['jam_mulai']) ?> - <?= format_jam($row['jam_selesai']) ?></td>
          <td>
            <?php if ((int)$row['is_prime_time'] === 1): ?>
              <span class="badge bg-warning-subtle text-warning"><i class="bi bi-fire me-1"></i>Prime Time</span>
            <?php else: ?>
              <span class="badge bg-info-subtle text-info">Reguler</span>
            <?php endif; ?>
          </td>
          <td class="fw-bold text-success"><?= format_rupiah($row['harga_per_jam']) ?></td>
          <td><?= status_badge($row['status']) ?></td>
          <?php if (can('jadwal.update') || can('jadwal.delete')): ?>
          <td class="text-end text-nowrap">
            <?php if (can('jadwal.update')): ?>
            <button type="button" class="btn btn-sm btn-outline-secondary btn-icon"
                    data-bs-toggle="tooltip" title="Edit"
                    onclick='editJadwal(<?= json_encode($row) ?>)'>
              <i class="bi bi-pencil"></i>
            </button>
            <?php endif; ?>
            <?php if (can('jadwal.delete')): ?>
            <form method="POST" action="<?= e(url('modules/jadwal/delete.php')) ?>" class="js-confirm-delete d-inline" data-title="Hapus Tarif Jadwal?" data-text="Aturan jadwal ini akan dihapus permanen.">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
              <button type="submit" class="btn btn-sm btn-outline-danger btn-icon" data-bs-toggle="tooltip" title="Hapus">
                <i class="bi bi-trash"></i>
              </button>
            </form>
            <?php endif; ?>
          </td>
          <?php endif; ?>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if (can('jadwal.create') || can('jadwal.update')): ?>
<!-- Modal Tambah/Edit Jadwal -->
<div class="modal fade" id="jadwalModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" action="<?= e(url('modules/jadwal/save.php')) ?>" class="modal-content">
      <?= csrf_field() ?>
      <input type="hidden" name="id" id="jId" value="0">
      <div class="modal-header">
        <h5 class="modal-title fw-bold" id="jadwalModalTitle">Tambah Jadwal &amp; Tarif</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Lapangan</label>
          <select name="lapangan_id" id="jLapangan" class="form-select" required>
            <?php foreach ($lapanganList as $lp): ?>
              <option value="<?= (int)$lp['id'] ?>"><?= e($lp['kode']) ?> — <?= e($lp['nama']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Hari / Kategori</label>
          <select name="hari" id="jHari" class="form-select" required>
            <?php foreach (['Weekday', 'Weekend', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $h): ?>
              <option value="<?= e($h) ?>"><?= e($h) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label">Jam Mulai</label>
            <select name="jam_mulai" id="jJamMulai" class="form-select" required>
              <?php for ($h = 8; $h <= 21; $h++): $val = sprintf('%02d:00:00', $h); ?>
                <option value="<?= $val ?>"><?= sprintf('%02d:00', $h) ?></option>
              <?php endfor; ?>
            </select>
          </div>
          <div class="col-6">
            <label class="form-label">Jam Selesai</label>
            <select name="jam_selesai" id="jJamSelesai" class="form-select" required>
              <?php for ($h = 9; $h <= 22; $h++): $val = sprintf('%02d:00:00', $h); ?>
                <option value="<?= $val ?>"><?= sprintf('%02d:00', $h) ?></option>
              <?php endfor; ?>
            </select>
          </div>
        </div>
        <div class="row g-2 mb-3">
          <div class="col-7">
            <label class="form-label">Harga per Jam (Rp)</label>
            <input type="number" name="harga_per_jam" id="jHarga" class="form-control" min="10000" step="1000" required>
          </div>
          <div class="col-5">
            <label class="form-label">Status</label>
            <select name="status" id="jStatus" class="form-select">
              <option value="aktif">Aktif</option>
              <option value="nonaktif">Nonaktif</option>
            </select>
          </div>
        </div>
        <div class="form-check form-switch mb-3">
          <input class="form-check-input" type="checkbox" id="jPrime" name="is_prime_time" value="1">
          <label class="form-check-label fw-semibold" for="jPrime">Tandai sebagai Jam Prime Time</label>
        </div>
        <div>
          <label class="form-label">Keterangan</label>
          <input type="text" name="keterangan" id="jKet" class="form-control" placeholder="Contoh: Tarif Prime Time Weekend">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Jadwal</button>
      </div>
    </form>
  </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
function openJadwalModal() {
  document.getElementById('jadwalModalTitle').textContent = 'Tambah Jadwal & Tarif';
  document.getElementById('jId').value = '0';
  document.getElementById('jHari').value = 'Weekday';
  document.getElementById('jJamMulai').value = '08:00:00';
  document.getElementById('jJamSelesai').value = '17:00:00';
  document.getElementById('jHarga').value = '75000';
  document.getElementById('jStatus').value = 'aktif';
  document.getElementById('jPrime').checked = false;
  document.getElementById('jKet').value = '';
}
function editJadwal(row) {
  document.getElementById('jadwalModalTitle').textContent = 'Edit Jadwal & Tarif';
  document.getElementById('jId').value = row.id;
  document.getElementById('jLapangan').value = row.lapangan_id;
  document.getElementById('jHari').value = row.hari;
  document.getElementById('jJamMulai').value = row.jam_mulai;
  document.getElementById('jJamSelesai').value = row.jam_selesai;
  document.getElementById('jHarga').value = row.harga_per_jam;
  document.getElementById('jStatus').value = row.status;
  document.getElementById('jPrime').checked = Number(row.is_prime_time) === 1;
  document.getElementById('jKet').value = row.keterangan || '';
  new bootstrap.Modal(document.getElementById('jadwalModal')).show();
}
</script>
HTML;
endif;
require ROOT_PATH . '/includes/footer.php';
?>

