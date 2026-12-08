<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
$user = require_login();

$errors = [];
if (is_post()) {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $oldPass = $_POST['current_password'] ?? '';
    $newPass = $_POST['new_password'] ?? '';

    if (mb_strlen($name) < 3) {
        $errors[] = 'Nama lengkap minimal 3 karakter.';
    }

    if ($newPass !== '') {
        if (strlen($newPass) < 6) {
            $errors[] = 'Kata sandi baru minimal 6 karakter.';
        } else {
            $uStmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $uStmt->execute([$user['id']]);
            $hash = $uStmt->fetchColumn();
            if (!password_verify($oldPass, $hash)) {
                $errors[] = 'Kata sandi saat ini tidak cocok.';
            }
        }
    }

    if (empty($errors)) {
        if ($newPass !== '') {
            $upd = $pdo->prepare("UPDATE users SET name = ?, phone = ?, password = ? WHERE id = ?");
            $upd->execute([$name, $phone, password_hash($newPass, PASSWORD_BCRYPT), $user['id']]);
        } else {
            $upd = $pdo->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?");
            $upd->execute([$name, $phone, $user['id']]);
        }
        set_flash('success', 'Profil Anda berhasil diperbarui.');
        redirect('modules/profile/index.php');
    }
}

$pageTitle = 'Profil Saya';
$activeMenu = '';
require ROOT_PATH . '/includes/header.php';
?>

<div class="sc-page-header">
  <div>
    <div class="sc-breadcrumb">
      <a href="<?= e(url('modules/dashboard/index.php')) ?>">Dashboard</a>
      <i class="bi bi-chevron-right"></i>
      <span class="text-dark fw-semibold">Profil Saya</span>
    </div>
    <h1 class="sc-page-title">Pengaturan Profil</h1>
    <p class="sc-page-subtitle">Perbarui informasi kontak dan kata sandi akun Anda.</p>
  </div>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger rounded-4 mb-4">
  <ul class="mb-0 small">
    <?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="sc-card p-4 text-center">
      <div class="sc-avatar mx-auto mb-3" style="width: 72px; height: 72px; font-size: 24px; border-radius: 18px; background: <?= e($user['avatar_color']) ?>;">
        <?= e(user_initials($user['name'])) ?>
      </div>
      <h5 class="fw-bold mb-1"><?= e($user['name']) ?></h5>
      <div class="text-muted small mb-2"><?= e($user['email']) ?></div>
      <span class="badge bg-success-subtle text-success px-3 py-2"><?= e($user['role_name']) ?></span>
    </div>
  </div>
  <div class="col-lg-8">
    <form method="POST" class="sc-card p-4 js-submit-loading">
      <?= csrf_field() ?>
      <h6 class="fw-bold mb-3">Informasi Pribadi</h6>
      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <label class="form-label">Nama Lengkap</label>
          <input type="text" name="name" class="form-control" value="<?= e($user['name']) ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">No. HP / WhatsApp</label>
          <input type="text" name="phone" class="form-control" value="<?= e($user['phone'] ?? '') ?>">
        </div>
      </div>

      <h6 class="fw-bold mb-3 pt-3 border-top">Ubah Kata Sandi (Opsional)</h6>
      <div class="row g-3 mb-4">
        <div class="col-md-6">
          <label class="form-label">Kata Sandi Saat Ini</label>
          <input type="password" name="current_password" class="form-control" placeholder="Kosongkan jika tidak diubah">
        </div>
        <div class="col-md-6">
          <label class="form-label">Kata Sandi Baru</label>
          <input type="password" name="new_password" class="form-control" placeholder="Minimal 6 karakter">
        </div>
      </div>

      <div class="d-flex justify-content-end">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle"></i> Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<?php require ROOT_PATH . '/includes/footer.php'; ?>

