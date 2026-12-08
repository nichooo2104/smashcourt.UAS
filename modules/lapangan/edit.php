<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_permission('lapangan.update');

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM lapangan WHERE id = ?");
$stmt->execute([$id]);
$lapangan = $stmt->fetch();

if (!$lapangan) {
    set_flash('error', 'Data lapangan tidak ditemukan.');
    redirect('modules/lapangan/index.php');
}

$errors = [];
$old = $lapangan;

if (is_post()) {
    verify_csrf();
    $old['kode'] = strtoupper(trim($_POST['kode'] ?? ''));
    $old['nama'] = trim($_POST['nama'] ?? '');
    $old['tipe_lantai'] = $_POST['tipe_lantai'] ?? 'Karpet Vinyl';
    $old['deskripsi'] = trim($_POST['deskripsi'] ?? '');
    $old['status'] = $_POST['status'] ?? 'aktif';

    if ($old['kode'] === '') {
        $errors['kode'] = 'Kode lapangan wajib diisi.';
    } else {
        $chk = $pdo->prepare("SELECT id FROM lapangan WHERE kode = ? AND id != ?");
        $chk->execute([$old['kode'], $id]);
        if ($chk->fetch()) {
            $errors['kode'] = 'Kode lapangan sudah digunakan oleh lapangan lain.';
        }
    }
    if (mb_strlen($old['nama']) < 3) {
        $errors['nama'] = 'Nama lapangan minimal 3 karakter.';
    }

    $fotoPath = $lapangan['foto'];
    if (empty($errors) && !empty($_FILES['foto']['name'])) {
        $up = upload_image($_FILES['foto'], 'lapangan');
        if (!$up['ok']) {
            $errors['foto'] = $up['error'];
        } else {
            delete_uploaded_file($lapangan['foto']);
            $fotoPath = $up['filename'];
        }
    }

    if (empty($errors)) {
        $upd = $pdo->prepare("UPDATE lapangan SET kode = ?, nama = ?, tipe_lantai = ?, deskripsi = ?, foto = ?, status = ? WHERE id = ?");
        $upd->execute([$old['kode'], $old['nama'], $old['tipe_lantai'], $old['deskripsi'], $fotoPath, $old['status'], $id]);
        set_flash('success', 'Data lapangan berhasil diperbarui.');
        redirect('modules/lapangan/index.php');
    }
}

$pageTitle = 'Edit Lapangan';
$activeMenu = 'lapangan';
require ROOT_PATH . '/includes/header.php';
?>

<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <a href="<?= e(url('modules/dashboard/index.php')) ?>">Dashboard</a>
      <i class="bi bi-chevron-right"></i>
      <a href="<?= e(url('modules/lapangan/index.php')) ?>">Lapangan</a>
      <i class="bi bi-chevron-right"></i>
      <span class="text-dark fw-semibold">Edit</span>
    </div>
    <h1 class="sc-page-title">Edit Lapangan: <?= e($lapangan['nama']) ?></h1>
    <p class="sc-page-subtitle">Perbarui informasi lapangan, foto, atau ubah status menjadi maintenance.</p>
  </div>
  <a href="<?= e(url('modules/lapangan/index.php')) ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
</div>

<div class="row">
  <div class="col-lg-8">
    <form method="POST" enctype="multipart/form-data" class="sc-card p-4 js-submit-loading">
      <?= csrf_field() ?>
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Kode Lapangan</label>
          <input type="text" name="kode" class="form-control <?= isset($errors['kode']) ? 'is-invalid' : '' ?>" value="<?= e($old['kode']) ?>" required>
          <?php if (isset($errors['kode'])): ?><div class="invalid-feedback"><?= e($errors['kode']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-8">
          <label class="form-label">Nama Lapangan</label>
          <input type="text" name="nama" class="form-control <?= isset($errors['nama']) ? 'is-invalid' : '' ?>" value="<?= e($old['nama']) ?>" required>
          <?php if (isset($errors['nama'])): ?><div class="invalid-feedback"><?= e($errors['nama']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-6">
          <label class="form-label">Tipe Lantai</label>
          <select name="tipe_lantai" class="form-select">
            <?php foreach (['Karpet Vinyl', 'Kayu Parket', 'Semen'] as $tl): ?>
              <option value="<?= e($tl) ?>" <?= $old['tipe_lantai'] === $tl ? 'selected' : '' ?>><?= e($tl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Status</label>
          <select name="status" class="form-select">
            <option value="aktif" <?= $old['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
            <option value="maintenance" <?= $old['status'] === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label">Deskripsi</label>
          <textarea name="deskripsi" class="form-control" rows="3"><?= e($old['deskripsi']) ?></textarea>
        </div>
        <div class="col-12">
          <label class="form-label">Ganti Foto Lapangan (Opsional, Maks 2MB)</label>
          <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="form-control <?= isset($errors['foto']) ? 'is-invalid' : '' ?>">
          <?php if (isset($errors['foto'])): ?><div class="invalid-feedback"><?= e($errors['foto']) ?></div><?php endif; ?>
        </div>
        <div class="col-12 pt-2 d-flex justify-content-end gap-2">
          <a href="<?= e(url('modules/lapangan/index.php')) ?>" class="btn btn-outline-secondary">Batal</a>
          <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle"></i> Simpan Perubahan</button>
        </div>
      </div>
    </form>
  </div>
  <div class="col-lg-4">
    <div class="sc-card p-3">
      <div class="small fw-bold text-muted mb-2 text-uppercase">Pratinjau Saat Ini</div>
      <img src="<?= e(court_image_url($lapangan['foto'], $lapangan['kode'], $lapangan['nama'], $lapangan['tipe_lantai'])) ?>" class="w-100 rounded-3" alt="Preview">
    </div>
  </div>
</div>

<?php require ROOT_PATH . '/includes/footer.php'; ?>

