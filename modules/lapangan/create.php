<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_permission('lapangan.create');

$errors = [];
$old = [
    'kode' => '',
    'nama' => '',
    'tipe_lantai' => 'Karpet Vinyl',
    'deskripsi' => '',
    'status' => 'aktif',
];

if (is_post()) {
    verify_csrf();
    $old['kode'] = strtoupper(trim($_POST['kode'] ?? ''));
    $old['nama'] = trim($_POST['nama'] ?? '');
    $old['tipe_lantai'] = $_POST['tipe_lantai'] ?? 'Karpet Vinyl';
    $old['deskripsi'] = trim($_POST['deskripsi'] ?? '');
    $old['status'] = $_POST['status'] ?? 'aktif';

    if ($old['kode'] === '') {
        $errors['kode'] = 'Kode lapangan wajib diisi (misal: LP-05).';
    } else {
        $chk = $pdo->prepare("SELECT id FROM lapangan WHERE kode = ?");
        $chk->execute([$old['kode']]);
        if ($chk->fetch()) {
            $errors['kode'] = 'Kode lapangan sudah digunakan.';
        }
    }
    if (mb_strlen($old['nama']) < 3) {
        $errors['nama'] = 'Nama lapangan minimal 3 karakter.';
    }
    if (!in_array($old['tipe_lantai'], ['Karpet Vinyl', 'Kayu Parket', 'Semen'], true)) {
        $errors['tipe_lantai'] = 'Tipe lantai tidak valid.';
    }
    if (!in_array($old['status'], ['aktif', 'maintenance'], true)) {
        $errors['status'] = 'Status tidak valid.';
    }

    $uploadedFoto = null;
    if (empty($errors) && !empty($_FILES['foto']['name'])) {
        $up = upload_image($_FILES['foto'], 'lapangan');
        if (!$up['ok']) {
            $errors['foto'] = $up['error'];
        } else {
            $uploadedFoto = $up['filename'];
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO lapangan (kode, nama, tipe_lantai, deskripsi, foto, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$old['kode'], $old['nama'], $old['tipe_lantai'], $old['deskripsi'], $uploadedFoto, $old['status']]);
        set_flash('success', 'Lapangan baru berhasil ditambahkan.');
        redirect('modules/lapangan/index.php');
    }
}

$pageTitle = 'Tambah Lapangan';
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
      <span class="text-dark fw-semibold">Tambah</span>
    </div>
    <h1 class="sc-page-title">Tambah Lapangan Baru</h1>
    <p class="sc-page-subtitle">Lengkapi informasi identitas lapangan, jenis lantai, dan foto.</p>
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
          <input type="text" name="kode" class="form-control <?= isset($errors['kode']) ? 'is-invalid' : '' ?>" value="<?= e($old['kode']) ?>" placeholder="LP-05" required>
          <?php if (isset($errors['kode'])): ?><div class="invalid-feedback"><?= e($errors['kode']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-8">
          <label class="form-label">Nama Lapangan</label>
          <input type="text" name="nama" class="form-control <?= isset($errors['nama']) ? 'is-invalid' : '' ?>" value="<?= e($old['nama']) ?>" placeholder="Contoh: Court E - Pro Arena" required>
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
          <label class="form-label">Status Operasional</label>
          <select name="status" class="form-select">
            <option value="aktif" <?= $old['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
            <option value="maintenance" <?= $old['status'] === 'maintenance' ? 'selected' : '' ?>>Maintenance</option>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label">Deskripsi</label>
          <textarea name="deskripsi" class="form-control" rows="3" placeholder="Jelaskan fasilitas pencahayaan, bantalan lantai, dan keunggulan lapangan..."><?= e($old['deskripsi']) ?></textarea>
        </div>
        <div class="col-12">
          <label class="form-label">Foto Lapangan (Opsional, Maks 2MB: JPG/PNG/WEBP)</label>
          <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="form-control <?= isset($errors['foto']) ? 'is-invalid' : '' ?>">
          <?php if (isset($errors['foto'])): ?><div class="invalid-feedback"><?= e($errors['foto']) ?></div><?php endif; ?>
        </div>
        <div class="col-12 pt-2 d-flex justify-content-end gap-2">
          <a href="<?= e(url('modules/lapangan/index.php')) ?>" class="btn btn-outline-secondary">Batal</a>
          <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle"></i> Simpan Lapangan</button>
        </div>
      </div>
    </form>
  </div>
</div>

<?php require ROOT_PATH . '/includes/footer.php'; ?>

