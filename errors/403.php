<?php
if (!defined('BASE_URL')) {
    require_once dirname(__DIR__) . '/config/app.php';
}
http_response_code(403);
$pageTitle = '403 Akses Ditolak';
$useAppShell = false;
require ROOT_PATH . '/includes/header.php';
?>
<div class="min-vh-100 d-flex align-items-center justify-content-center p-4" style="background: #F8FAFC;">
  <div class="sc-card p-5 text-center" style="max-width: 520px; width: 100%;">
    <div class="mb-4">
      <svg width="160" height="120" viewBox="0 0 160 120" fill="none" xmlns="http://www.w3.org/2000/svg">
        <rect x="18" y="18" width="124" height="84" rx="14" fill="#FEF2F2" stroke="#FECACA" stroke-width="2"/>
        <circle cx="80" cy="54" r="22" fill="#FEE2E2"/>
        <path d="M80 42v12m0 8h.01" stroke="#DC2626" stroke-width="3.5" stroke-linecap="round"/>
        <rect x="48" y="84" width="64" height="8" rx="4" fill="#FECACA"/>
      </svg>
    </div>
    <span class="badge bg-danger-subtle text-danger px-3 py-2 rounded-pill fw-bold mb-3">ERROR 403 • AKSES DITOLAK</span>
    <h1 class="fw-bold mb-2" style="font-size: 26px; color: #0F172A;">Anda Tidak Memiliki Izin</h1>
    <p class="text-muted mb-4">Maaf, peran akun Anda tidak memiliki hak akses untuk membuka halaman atau menjalankan aksi ini. Hubungi Super Admin jika Anda membutuhkan izin tambahan.</p>
    <div class="d-flex justify-content-center gap-2 flex-wrap">
      <a href="<?= e(is_logged_in() ? url('modules/dashboard/index.php') : url('index.php')) ?>" class="btn btn-primary">
        <i class="bi bi-arrow-left"></i> Kembali ke Beranda
      </a>
      <?php if (!is_logged_in()): ?>
      <a href="<?= e(url('modules/auth/login.php')) ?>" class="btn btn-outline-secondary">Login Akun Lain</a>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>

