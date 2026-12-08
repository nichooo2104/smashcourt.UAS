<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_permission('fasilitas.view');

$fasilitasList = $pdo->query("SELECT * FROM fasilitas ORDER BY kategori ASC, nama ASC")->fetchAll();

$pageTitle = 'Fasilitas & Sewa Alat';
$activeMenu = 'fasilitas';
require ROOT_PATH . '/includes/header.php';
?>

<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <a href="<?= e(url('modules/dashboard/index.php')) ?>">Dashboard</a>
      <i class="bi bi-chevron-right"></i>
      <span class="text-dark fw-semibold">Fasilitas &amp; Sewa Alat</span>
    </div>
    <h1 class="sc-page-title">Fasilitas &amp; Penyewaan Alat</h1>
    <p class="sc-page-subtitle">Kelola inventaris raket, shuttlecock, sepatu, dan perlengkapan pendukung lainnya.</p>
  </div>
  <?php if (can('fasilitas.create')): ?>
  <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#fasilitasModal" onclick="openFasilitasModal()">
    <i class="bi bi-plus-lg"></i> Tambah Fasilitas
  </button>
  <?php endif; ?>
</div>

<div class="sc-card">
  <div class="sc-table-wrap p-3">
    <table class="table table-hover table-striped js-datatable w-100">
      <thead>
        <tr>
          <th>Nama Perlengkapan</th>
          <th>Kategori</th>
          <th>Harga Sewa</th>
          <th>Satuan</th>
          <th>Stok</th>
          <th>Status</th>
          <?php if (can('fasilitas.update') || can('fasilitas.delete')): ?>
          <th class="text-end">Aksi</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($fasilitasList as $f): ?>
        <tr>
          <td>
            <div class="fw-bold"><?= e($f['nama']) ?></div>
            <small class="text-muted"><?= e($f['deskripsi']) ?></small>
          </td>
          <td><span class="badge bg-light text-dark border"><?= e($f['kategori']) ?></span></td>
          <td class="fw-bold text-success"><?= format_rupiah($f['harga_sewa']) ?></td>
          <td><?= e($f['satuan']) ?></td>
          <td><?= (int)$f['stok'] ?></td>
          <td><?= status_badge($f['status']) ?></td>
          <?php if (can('fasilitas.update') || can('fasilitas.delete')): ?>
          <td class="text-end text-nowrap">
            <?php if (can('fasilitas.update')): ?>
            <button type="button" class="btn btn-sm btn-outline-secondary btn-icon" data-bs-toggle="tooltip" title="Edit" onclick='editFasilitas(<?= json_encode($f) ?>)'>
              <i class="bi bi-pencil"></i>
            </button>
            <?php endif; ?>
            <?php if (can('fasilitas.delete')): ?>
            <form method="POST" action="<?= e(url('modules/fasilitas/delete.php')) ?>" class="js-confirm-delete d-inline" data-title="Hapus Fasilitas?" data-text="<?= e($f['nama']) ?> akan dihapus.">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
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

<?php if (can('fasilitas.create') || can('fasilitas.update')): ?>
<div class="modal fade" id="fasilitasModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" action="<?= e(url('modules/fasilitas/save.php')) ?>" class="modal-content">
      <?= csrf_field() ?>
      <input type="hidden" name="id" id="fId" value="0">
      <div class="modal-header">
        <h5 class="modal-title fw-bold" id="fasilitasModalTitle">Tambah Fasilitas / Alat</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Nama Perlengkapan</label>
          <input type="text" name="nama" id="fNama" class="form-control" required>
        </div>
        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label">Kategori</label>
            <select name="kategori" id="fKategori" class="form-select">
              <?php foreach (['Raket', 'Shuttlecock', 'Sepatu', 'Minuman', 'Lainnya'] as $kat): ?>
                <option value="<?= e($kat) ?>"><?= e($kat) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-6">
            <label class="form-label">Satuan</label>
            <input type="text" name="satuan" id="fSatuan" class="form-control" placeholder="per booking / per slop" required>
          </div>
        </div>
        <div class="row g-2 mb-3">
          <div class="col-5">
            <label class="form-label">Harga Sewa (Rp)</label>
            <input type="number" name="harga_sewa" id="fHarga" class="form-control" min="0" step="1000" required>
          </div>
          <div class="col-3">
            <label class="form-label">Stok</label>
            <input type="number" name="stok" id="fStok" class="form-control" min="0" required>
          </div>
          <div class="col-4">
            <label class="form-label">Status</label>
            <select name="status" id="fStatus" class="form-select">
              <option value="tersedia">Tersedia</option>
              <option value="habis">Habis</option>
            </select>
          </div>
        </div>
        <div>
          <label class="form-label">Deskripsi</label>
          <textarea name="deskripsi" id="fDesk" class="form-control" rows="2"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
function openFasilitasModal() {
  document.getElementById('fasilitasModalTitle').textContent = 'Tambah Fasilitas / Alat';
  document.getElementById('fId').value = '0';
  document.getElementById('fNama').value = '';
  document.getElementById('fKategori').value = 'Raket';
  document.getElementById('fSatuan').value = 'per booking';
  document.getElementById('fHarga').value = '25000';
  document.getElementById('fStok').value = '10';
  document.getElementById('fStatus').value = 'tersedia';
  document.getElementById('fDesk').value = '';
}
function editFasilitas(row) {
  document.getElementById('fasilitasModalTitle').textContent = 'Edit Fasilitas / Alat';
  document.getElementById('fId').value = row.id;
  document.getElementById('fNama').value = row.nama;
  document.getElementById('fKategori').value = row.kategori;
  document.getElementById('fSatuan').value = row.satuan;
  document.getElementById('fHarga').value = row.harga_sewa;
  document.getElementById('fStok').value = row.stok;
  document.getElementById('fStatus').value = row.status;
  document.getElementById('fDesk').value = row.deskripsi || '';
  new bootstrap.Modal(document.getElementById('fasilitasModal')).show();
}
</script>
HTML;
endif;
require ROOT_PATH . '/includes/footer.php';
?>

