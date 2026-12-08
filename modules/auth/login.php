<?php
require_once dirname(__DIR__, 2) . '/config/app.php';

if (is_logged_in()) {
    redirect('modules/dashboard/index.php');
}

$error = '';
$emailValue = '';

if (is_post()) {
    verify_csrf();
    $emailValue = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = !empty($_POST['remember']);

    if ($emailValue === '' || $password === '') {
        $error = 'Email dan kata sandi wajib diisi.';
    } else {
        $result = attempt_login($pdo, $emailValue, $password, $remember);
        if ($result['ok']) {
            set_flash('success', 'Selamat datang kembali, ' . $result['user']['name'] . '!');
            redirect('modules/dashboard/index.php');
        } else {
            $error = $result['error'];
        }
    }
}

$pageTitle = 'Masuk ke SmashCourt';
$useAppShell = false;
require ROOT_PATH . '/includes/header.php';
?>

<div class="sc-auth-wrap">
  <!-- Kiri: Hero -->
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
          <small class="text-white-50">Smart Badminton Arena Platform</small>
        </div>
      </a>
    </div>

    <div class="my-auto py-4">
      <div class="mb-4 p-3 rounded-4" style="background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.14);">
        <svg viewBox="0 0 420 210" class="w-100" fill="none" xmlns="http://www.w3.org/2000/svg">
          <rect x="10" y="10" width="400" height="190" rx="12" fill="rgba(15,157,116,0.35)" stroke="rgba(255,255,255,0.5)" stroke-width="2.5"/>
          <line x1="10" y1="32" x2="410" y2="32" stroke="rgba(255,255,255,0.45)" stroke-width="2"/>
          <line x1="10" y1="178" x2="410" y2="178" stroke="rgba(255,255,255,0.45)" stroke-width="2"/>
          <line x1="42" y1="10" x2="42" y2="200" stroke="rgba(255,255,255,0.45)" stroke-width="2"/>
          <line x1="378" y1="10" x2="378" y2="200" stroke="rgba(255,255,255,0.45)" stroke-width="2"/>
          <line x1="150" y1="10" x2="150" y2="200" stroke="rgba(255,255,255,0.45)" stroke-width="2"/>
          <line x1="270" y1="10" x2="270" y2="200" stroke="rgba(255,255,255,0.45)" stroke-width="2"/>
          <line x1="210" y1="6" x2="210" y2="204" stroke="#FFFFFF" stroke-width="3.5" stroke-dasharray="7 5"/>
          <line x1="10" y1="105" x2="150" y2="105" stroke="rgba(255,255,255,0.45)" stroke-width="2"/>
          <line x1="270" y1="105" x2="410" y2="105" stroke="rgba(255,255,255,0.45)" stroke-width="2"/>
          <circle cx="320" cy="70" r="14" fill="#34D399" fill-opacity="0.9"/>
          <circle cx="95" cy="140" r="14" fill="#60A5FA" fill-opacity="0.9"/>
        </svg>
      </div>
      <h2 class="fw-bold mb-3" style="font-size: 30px; letter-spacing: -0.02em;">Kelola &amp; Booking Lapangan Badminton Lebih Cepat, Tanpa Bentrok.</h2>
      <p class="text-white-50 mb-4">Satu platform terpadu untuk pengelola GOR, kasir front-desk, dan member dalam memantau slot, pembayaran, hingga laporan keuangan.</p>

      <div class="d-flex flex-column gap-3">
        <div class="d-flex align-items-center gap-3">
          <span class="rounded-3 d-inline-flex align-items-center justify-content-center bg-white bg-opacity-10" style="width: 36px; height: 36px;"><i class="bi bi-shield-check text-info"></i></span>
          <div><strong class="d-block">Anti Double-Booking Real-Time</strong><small class="text-white-50">Validasi jadwal otomatis di server hingga detik pemesanan.</small></div>
        </div>
        <div class="d-flex align-items-center gap-3">
          <span class="rounded-3 d-inline-flex align-items-center justify-content-center bg-white bg-opacity-10" style="width: 36px; height: 36px;"><i class="bi bi-lightning-charge text-warning"></i></span>
          <div><strong class="d-block">Kalkulasi Tarif Dinamis Otomatis</strong><small class="text-white-50">Hitung otomatis weekday, weekend, prime time, dan sewa alat.</small></div>
        </div>
        <div class="d-flex align-items-center gap-3">
          <span class="rounded-3 d-inline-flex align-items-center justify-content-center bg-white bg-opacity-10" style="width: 36px; height: 36px;"><i class="bi bi-graph-up-arrow text-success"></i></span>
          <div><strong class="d-block">Analitik &amp; Struk Digital Siap Cetak</strong><small class="text-white-50">Pantau okupansi lapangan dan pendapatan harian secara instan.</small></div>
        </div>
      </div>
    </div>

    <div class="small text-white-50">&copy; <?= date('Y') ?> SmashCourt Arena Management</div>
  </div>

  <!-- Kanan: Form Login -->
  <div class="sc-auth-form-panel">
    <div class="sc-auth-box">
      <div class="mb-4">
        <a href="<?= e(url('index.php')) ?>" class="text-muted small d-inline-flex align-items-center gap-1 mb-3">
          <i class="bi bi-arrow-left"></i> Kembali ke Beranda
        </a>
        <h1 class="fw-bold mb-1" style="font-size: 26px; color: #0F172A;">Selamat Datang Kembali</h1>
        <p class="text-muted mb-0">Masuk ke akun SmashCourt Anda untuk melanjutkan.</p>
      </div>

      <?php if ($error !== ''): ?>
      <div class="alert alert-danger d-flex align-items-center gap-2 rounded-3 py-2 px-3 small">
        <i class="bi bi-exclamation-circle-fill"></i>
        <span><?= e($error) ?></span>
      </div>
      <?php endif; ?>

      <form method="POST" class="js-submit-loading" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label for="email" class="form-label">Alamat Email</label>
          <input type="email" class="form-control" id="email" name="email" value="<?= e($emailValue) ?>" placeholder="nama@email.com" required autofocus>
        </div>

        <div class="mb-3">
          <div class="d-flex justify-content-between align-items-center">
            <label for="password" class="form-label">Kata Sandi</label>
          </div>
          <div class="input-group">
            <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan kata sandi" required>
            <button type="button" class="btn btn-outline-secondary" id="togglePassword" tabindex="-1" aria-label="Tampilkan sandi">
              <i class="bi bi-eye"></i>
            </button>
          </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1">
            <label class="form-check-label small text-muted" for="remember">Ingat saya selama 14 hari</label>
          </div>
        </div>

        <button type="submit" class="btn btn-primary w-100 btn-lg mb-3">
          <i class="bi bi-box-arrow-in-right"></i> Masuk Sekarang
        </button>
      </form>

      <p class="text-center text-muted small mb-4">
        Belum punya akun member?
        <a href="<?= e(url('modules/auth/register.php')) ?>" class="fw-semibold">Daftar Gratis</a>
      </p>

      <!-- Kotak Akun Demo -->
      <div class="p-3 rounded-4 border" style="background: #F8FAFC;">
        <div class="d-flex align-items-center justify-content-between mb-2">
          <span class="fw-bold small text-uppercase text-muted" style="letter-spacing: 0.05em;">
            <i class="bi bi-stars text-success me-1"></i>Akun Demo (Klik untuk Isi)
          </span>
          <span class="badge bg-light text-dark border">Pass: password123</span>
        </div>
        <div class="row g-2">
          <div class="col-6">
            <button type="button" class="btn btn-outline-secondary btn-sm w-100 justify-content-start js-demo-fill" data-email="superadmin@smashcourt.test">
              <i class="bi bi-shield-lock text-success"></i> Super Admin
            </button>
          </div>
          <div class="col-6">
            <button type="button" class="btn btn-outline-secondary btn-sm w-100 justify-content-start js-demo-fill" data-email="admin@smashcourt.test">
              <i class="bi bi-building-gear text-primary"></i> Admin GOR
            </button>
          </div>
          <div class="col-6">
            <button type="button" class="btn btn-outline-secondary btn-sm w-100 justify-content-start js-demo-fill" data-email="kasir@smashcourt.test">
              <i class="bi bi-cash-register text-warning"></i> Kasir
            </button>
          </div>
          <div class="col-6">
            <button type="button" class="btn btn-outline-secondary btn-sm w-100 justify-content-start js-demo-fill" data-email="member@smashcourt.test">
              <i class="bi bi-person-badge text-info"></i> Member
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', () => {
  const pwdInput = document.getElementById('password');
  const toggleBtn = document.getElementById('togglePassword');
  if (toggleBtn && pwdInput) {
    toggleBtn.addEventListener('click', () => {
      const isPwd = pwdInput.type === 'password';
      pwdInput.type = isPwd ? 'text' : 'password';
      toggleBtn.innerHTML = isPwd ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
    });
  }
  document.querySelectorAll('.js-demo-fill').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.getElementById('email').value = btn.dataset.email;
      document.getElementById('password').value = 'password123';
      window.scToast('info', 'Kredensial ' + btn.textContent.trim() + ' telah diisi.');
    });
  });
});
</script>
HTML;
require ROOT_PATH . '/includes/footer.php';
?>

