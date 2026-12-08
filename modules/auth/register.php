<?php
require_once dirname(__DIR__, 2) . '/config/app.php';

if (is_logged_in()) {
    redirect('modules/dashboard/index.php');
}

$errors = [];
$old = ['name' => '', 'email' => '', 'phone' => ''];

if (is_post()) {
    verify_csrf();
    $old['name'] = trim($_POST['name'] ?? '');
    $old['email'] = trim(strtolower($_POST['email'] ?? ''));
    $old['phone'] = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['password_confirm'] ?? '';

    if (mb_strlen($old['name']) < 3) {
        $errors['name'] = 'Nama lengkap minimal 3 karakter.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Format alamat email tidak valid.';
    } else {
        $chk = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $chk->execute([$old['email']]);
        if ($chk->fetch()) {
            $errors['email'] = 'Email ini sudah terdaftar. Silakan login.';
        }
    }
    if (strlen($old['phone']) < 9) {
        $errors['phone'] = 'Nomor HP/WhatsApp minimal 9 digit.';
    }
    if (strlen($password) < 6) {
        $errors['password'] = 'Kata sandi minimal 6 karakter.';
    }
    if ($password !== $confirm) {
        $errors['password_confirm'] = 'Konfirmasi kata sandi tidak cocok.';
    }

    if (empty($errors)) {
        $roleStmt = $pdo->prepare("SELECT id FROM roles WHERE slug = 'member' LIMIT 1");
        $roleStmt->execute();
        $memberRoleId = (int)$roleStmt->fetchColumn();
        if ($memberRoleId <= 0) {
            $memberRoleId = 4;
        }

        $colors = ['#0F9D74', '#2563EB', '#7C3AED', '#0EA5E9', '#D97706'];
        $avatarColor = $colors[array_rand($colors)];

        $ins = $pdo->prepare("INSERT INTO users (role_id, name, email, phone, password, avatar_color, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
        $ins->execute([
            $memberRoleId,
            $old['name'],
            $old['email'],
            $old['phone'],
            password_hash($password, PASSWORD_BCRYPT),
            $avatarColor,
        ]);

        attempt_login($pdo, $old['email'], $password, false);
        set_flash('success', 'Pendaftaran berhasil! Selamat datang di SmashCourt.');
        redirect('modules/dashboard/index.php');
    }
}

$pageTitle = 'Daftar Akun Member';
$useAppShell = false;
require ROOT_PATH . '/includes/header.php';
?>

<div class="sc-auth-wrap">
  <div class="sc-auth-hero">
    <div>
      <a href="<?= e(url('index.php')) ?>" class="d-inline-flex align-items-center gap-3 text-white text-decoration-none">
        <span class="sc-brand-icon" style="width: 44px; height: 44px;">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M12 2L8 10h8L12 2z"/>
            <path d="M9.5 10l-1.5 6h8l-1.5-6"/>
            <circle cx="12" cy="19" r="3"/>
          </svg>
        </span>
        <div>
          <div class="fw-extrabold fs-4 lh-1">SmashCourt</div>
          <small class="text-white-50">Registrasi Member Online</small>
        </div>
      </a>
    </div>

    <div class="my-auto py-4">
      <h2 class="fw-bold mb-3" style="font-size: 32px; letter-spacing: -0.02em;">Pesan Lapangan Favorit Anda Dalam Hitungan Detik.</h2>
      <p class="text-white-50 mb-4">Daftar sekali untuk menikmati kemudahan cek jadwal real-time, pilih lapangan BWF-grade, tambah sewa raket/shuttlecock, dan pantau riwayat booking.</p>

      <div class="row g-3">
        <div class="col-6">
          <div class="p-3 rounded-4" style="background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.12);">
            <div class="fs-4 fw-extrabold">08:00 - 22:00</div>
            <div class="small text-white-50">Jam Operasional Setiap Hari</div>
          </div>
        </div>
        <div class="col-6">
          <div class="p-3 rounded-4" style="background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.12);">
            <div class="fs-4 fw-extrabold">Instan</div>
            <div class="small text-white-50">Struk Digital &amp; QRIS</div>
          </div>
        </div>
      </div>
    </div>

    <div class="small text-white-50">&copy; <?= date('Y') ?> SmashCourt Arena Management</div>
  </div>

  <div class="sc-auth-form-panel">
    <div class="sc-auth-box">
      <div class="mb-4">
        <a href="<?= e(url('index.php')) ?>" class="text-muted small d-inline-flex align-items-center gap-1 mb-3">
          <i class="bi bi-arrow-left"></i> Kembali ke Beranda
        </a>
        <h1 class="fw-bold mb-1" style="font-size: 26px; color: #0F172A;">Buat Akun Member</h1>
        <p class="text-muted mb-0">Lengkapi data diri Anda untuk mulai memesan lapangan.</p>
      </div>

      <form method="POST" class="js-submit-loading" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label for="name" class="form-label">Nama Lengkap</label>
          <input type="text" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" id="name" name="name" value="<?= e($old['name']) ?>" placeholder="Contoh: Budi Santoso" required>
          <?php if (isset($errors['name'])): ?>
          <div class="invalid-feedback"><i class="bi bi-exclamation-circle"></i> <?= e($errors['name']) ?></div>
          <?php endif; ?>
        </div>

        <div class="mb-3">
          <label for="email" class="form-label">Alamat Email</label>
          <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" id="email" name="email" value="<?= e($old['email']) ?>" placeholder="nama@email.com" required>
          <?php if (isset($errors['email'])): ?>
          <div class="invalid-feedback"><i class="bi bi-exclamation-circle"></i> <?= e($errors['email']) ?></div>
          <?php endif; ?>
        </div>

        <div class="mb-3">
          <label for="phone" class="form-label">No. HP / WhatsApp</label>
          <input type="text" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>" id="phone" name="phone" value="<?= e($old['phone']) ?>" placeholder="0812xxxxxxxx" required>
          <?php if (isset($errors['phone'])): ?>
          <div class="invalid-feedback"><i class="bi bi-exclamation-circle"></i> <?= e($errors['phone']) ?></div>
          <?php endif; ?>
        </div>

        <div class="row g-3 mb-4">
          <div class="col-md-6">
            <label for="password" class="form-label">Kata Sandi</label>
            <input type="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" id="password" name="password" placeholder="Min. 6 karakter" required>
            <?php if (isset($errors['password'])): ?>
            <div class="invalid-feedback"><i class="bi bi-exclamation-circle"></i> <?= e($errors['password']) ?></div>
            <?php endif; ?>
          </div>
          <div class="col-md-6">
            <label for="password_confirm" class="form-label">Konfirmasi Sandi</label>
            <input type="password" class="form-control <?= isset($errors['password_confirm']) ? 'is-invalid' : '' ?>" id="password_confirm" name="password_confirm" placeholder="Ulangi sandi" required>
            <?php if (isset($errors['password_confirm'])): ?>
            <div class="invalid-feedback"><i class="bi bi-exclamation-circle"></i> <?= e($errors['password_confirm']) ?></div>
            <?php endif; ?>
          </div>
        </div>

        <button type="submit" class="btn btn-primary w-100 btn-lg mb-3">
          <i class="bi bi-person-plus"></i> Daftar &amp; Mulai Booking
        </button>
      </form>

      <p class="text-center text-muted small mb-0">
        Sudah punya akun?
        <a href="<?= e(url('modules/auth/login.php')) ?>" class="fw-semibold">Masuk di sini</a>
      </p>
    </div>
  </div>
</div>

<?php require ROOT_PATH . '/includes/footer.php'; ?>

