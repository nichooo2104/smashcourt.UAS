<?php
if (!defined('BASE_URL')) {
    require_once dirname(__DIR__) . '/config/app.php';
}
http_response_code(404);
$pageTitle = '404 Halaman Tidak Ditemukan';
$useAppShell = false;
require ROOT_PATH . '/includes/header.php';
?>
<div class="min-vh-100 d-flex align-items-center justify-content-center p-4" style="background: #F8FAFC;">
  <div class="sc-card p-5 text-center" style="max-width: 520px; width: 100%;">
    <div class="mb-4">
      <svg width="160" height="120" viewBox="0 0 160 120" fill="none" xmlns="http://www.w3.org/2000/svg">
        <rect x="18" y="18" width="124" height="84" rx="14" fill="#ECFDF5" stroke="#A7F3D0" stroke-width="2"/>
        <text x="80" y="68" text-anchor="middle" fill="#0F9D74" font-size="34" font-weight="800" font-family="sans-serif">404</text>
        <rect x="42" y="82" width="76" height="7" rx="3.5" fill="#A7F3D0"/>
      </svg>
    </div>
    <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill fw-bold mb-3">ERROR 404 • TIDAK DITEMUKAN</span>
    <h1 class="fw-bold mb-2" style="font-size: 26px; color: #0F172A;">Halaman Tidak Ditemukan</h1>
    <p class="text-muted mb-4">Tautan yang Anda tuju mungkin sudah dipindahkan, dihapus, atau alamat URL keliru.</p>
    <div class="d-flex justify-content-center gap-2">
      <a href="<?= e(is_logged_in() ? url('modules/dashboard/index.php') : url('index.php')) ?>" class="btn btn-primary">
        <i class="bi bi-house-door"></i> Kembali ke Beranda
      </a>
    </div>
  </div>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>

