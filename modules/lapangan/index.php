<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_permission('lapangan.view');

$pageTitle = 'Manajemen Lapangan';
$activeMenu = 'lapangan';

$lapanganList = $pdo->query("
    SELECT l.*,
           (SELECT MIN(j.harga_per_jam) FROM jadwal_harga j WHERE j.lapangan_id = l.id AND j.status = 'aktif') AS harga_min,
           (SELECT MAX(j.harga_per_jam) FROM jadwal_harga j WHERE j.lapangan_id = l.id AND j.status = 'aktif') AS harga_max
    FROM lapangan l
    ORDER BY l.kode ASC
")->fetchAll();

require ROOT_PATH . '/includes/header.php';
?>

<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <a href="<?= e(url('modules/dashboard/index.php')) ?>">Dashboard</a>
      <i class="bi bi-chevron-right"></i>
      <span class="text-dark fw-semibold">Lapangan</span>
    </div>
    <h1 class="sc-page-title">Daftar Lapangan Badminton</h1>
    <p class="sc-page-subtitle">Kelola data arena, spesifikasi lantai, foto, dan status ketersediaan lapangan.</p>
  </div>
  <?php if (can('lapangan.create')): ?>
  <a href="<?= e(url('modules/lapangan/create.php')) ?>" class="btn btn-primary">
    <i class="bi bi-plus-lg"></i> Tambah Lapangan
  </a>
  <?php endif; ?>
</div>

<?php if (empty($lapanganList)): ?>
<div class="sc-card">
  <div class="sc-empty-state">
    <i class="bi bi-columns-gap fs-1 text-muted d-block mb-2"></i>
    <h5 class="fw-bold">Belum Ada Data Lapangan</h5>
    <p class="text-muted small mb-3">Tambahkan lapangan pertama Anda untuk mulai menerima pemesanan.</p>
    <?php if (can('lapangan.create')): ?>
    <a href="<?= e(url('modules/lapangan/create.php')) ?>" class="btn btn-primary">Tambah Lapangan</a>
    <?php endif; ?>
  </div>
</div>
<?php else: ?>
<div class="row g-3 mb-4">
  <?php foreach ($lapanganList as $lap): ?>
  <div class="col-md-6 col-xl-3">
    <div class="sc-card sc-card-hover h-100 d-flex flex-column overflow-hidden">
      <img src="<?= e(court_image_url($lap['foto'], $lap['kode'], $lap['nama'], $lap['tipe_lantai'])) ?>"
           alt="<?= e($lap['nama']) ?>" style="height: 175px; width: 100%; object-fit: cover;">
      <div class="p-3 flex-grow-1 d-flex flex-column">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <span class="badge bg-light text-dark border"><?= e($lap['kode']) ?></span>
          <?= status_badge($lap['status']) ?>
        </div>
        <h6 class="fw-bold mb-1"><?= e($lap['nama']) ?></h6>
        <div class="small text-primary fw-semibold mb-2"><i class="bi bi-layers me-1"></i><?= e($lap['tipe_lantai']) ?></div>
        <p class="text-muted small flex-grow-1 mb-3"><?= e($lap['deskripsi'] ?: 'Tidak ada deskripsi.') ?></p>
        <div class="border-top pt-3 d-flex justify-content-between align-items-center">
          <div>
            <small class="text-muted d-block" style="font-size: 11px;">Tarif / Jam</small>
            <strong class="small text-success">
              <?= $lap['harga_min'] ? format_rupiah($lap['harga_min']) . ' - ' . format_rupiah($lap['harga_max']) : 'Belum diatur' ?>
            </strong>
          </div>
          <div class="d-flex gap-1">
            <?php if (can('lapangan.update')): ?>
            <a href="<?= e(url('modules/lapangan/edit.php?id=' . $lap['id'])) ?>" class="btn btn-sm btn-outline-secondary btn-icon" data-bs-toggle="tooltip" title="Edit">
              <i class="bi bi-pencil"></i>
            </a>
            <?php endif; ?>
            <?php if (can('lapangan.delete')): ?>
            <form method="POST" action="<?= e(url('modules/lapangan/delete.php')) ?>" class="js-confirm-delete d-inline" data-title="Hapus Lapangan?" data-text="Lapangan <?= e($lap['nama']) ?> akan dihapus permanen.">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int)$lap['id'] ?>">
              <button type="submit" class="btn btn-sm btn-outline-danger btn-icon" data-bs-toggle="tooltip" title="Hapus">
                <i class="bi bi-trash"></i>
              </button>
            </form>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require ROOT_PATH . '/includes/footer.php'; ?>

