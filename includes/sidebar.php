<?php
$user = current_user();
$activeMenu = $activeMenu ?? '';
?>
<aside class="sc-sidebar no-print" id="scSidebar">
  <a href="<?= e(url('modules/dashboard/index.php')) ?>" class="sc-sidebar-brand">
    <span class="sc-brand-icon">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M12 2L8 10h8L12 2z"/>
        <path d="M9.5 10l-1.5 6h8l-1.5-6"/>
        <circle cx="12" cy="19" r="3"/>
      </svg>
    </span>
    <span class="sc-brand-text">
      <span class="sc-brand-title">SmashCourt</span>
      <span class="sc-brand-sub">Badminton Arena SaaS</span>
    </span>
  </a>

  <nav class="sc-sidebar-nav">
    <?php if (can('dashboard.view')): ?>
    <div class="sc-nav-group">
      <div class="sc-nav-label">Utama</div>
      <a href="<?= e(url('modules/dashboard/index.php')) ?>" class="sc-nav-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
        <i class="bi bi-grid-1x2-fill"></i>
        <span class="sc-nav-text">Dashboard</span>
      </a>
      <?php if (can('booking.view')): ?>
      <a href="<?= e(url('modules/booking/ketersediaan.php')) ?>" class="sc-nav-link <?= $activeMenu === 'ketersediaan' ? 'active' : '' ?>">
        <i class="bi bi-calendar2-week"></i>
        <span class="sc-nav-text">Cek Ketersediaan</span>
      </a>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (can('booking.view') || can('lapangan.view') || can('jadwal.view') || can('fasilitas.view')): ?>
    <div class="sc-nav-group">
      <div class="sc-nav-label">Operasional</div>
      <?php if (can('booking.view')): ?>
      <a href="<?= e(url('modules/booking/index.php')) ?>" class="sc-nav-link <?= $activeMenu === 'booking' ? 'active' : '' ?>">
        <i class="bi bi-journal-check"></i>
        <span class="sc-nav-text">Data Booking</span>
      </a>
      <?php endif; ?>
      <?php if (can('booking.create')): ?>
      <a href="<?= e(url('modules/booking/create.php')) ?>" class="sc-nav-link <?= $activeMenu === 'booking_create' ? 'active' : '' ?>">
        <i class="bi bi-plus-circle"></i>
        <span class="sc-nav-text">Booking Baru</span>
      </a>
      <?php endif; ?>
      <?php if (can('lapangan.view')): ?>
      <a href="<?= e(url('modules/lapangan/index.php')) ?>" class="sc-nav-link <?= $activeMenu === 'lapangan' ? 'active' : '' ?>">
        <i class="bi bi-columns-gap"></i>
        <span class="sc-nav-text">Lapangan</span>
      </a>
      <?php endif; ?>
      <?php if (can('jadwal.view')): ?>
      <a href="<?= e(url('modules/jadwal/index.php')) ?>" class="sc-nav-link <?= $activeMenu === 'jadwal' ? 'active' : '' ?>">
        <i class="bi bi-clock-history"></i>
        <span class="sc-nav-text">Jadwal &amp; Harga</span>
      </a>
      <?php endif; ?>
      <?php if (can('fasilitas.view')): ?>
      <a href="<?= e(url('modules/fasilitas/index.php')) ?>" class="sc-nav-link <?= $activeMenu === 'fasilitas' ? 'active' : '' ?>">
        <i class="bi bi-bag-check"></i>
        <span class="sc-nav-text">Fasilitas &amp; Alat</span>
      </a>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (can('pembayaran.view') || can('laporan.view')): ?>
    <div class="sc-nav-group">
      <div class="sc-nav-label">Keuangan</div>
      <?php if (can('pembayaran.view')): ?>
      <a href="<?= e(url('modules/pembayaran/index.php')) ?>" class="sc-nav-link <?= $activeMenu === 'pembayaran' ? 'active' : '' ?>">
        <i class="bi bi-credit-card-2-front"></i>
        <span class="sc-nav-text">Pembayaran</span>
      </a>
      <?php endif; ?>
      <?php if (can('laporan.view')): ?>
      <a href="<?= e(url('modules/laporan/index.php')) ?>" class="sc-nav-link <?= $activeMenu === 'laporan' ? 'active' : '' ?>">
        <i class="bi bi-bar-chart-line"></i>
        <span class="sc-nav-text">Laporan &amp; Analitik</span>
      </a>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (can('users.view') || can('roles.view')): ?>
    <div class="sc-nav-group">
      <div class="sc-nav-label">Administrasi</div>
      <?php if (can('users.view')): ?>
      <a href="<?= e(url('modules/users/index.php')) ?>" class="sc-nav-link <?= $activeMenu === 'users' ? 'active' : '' ?>">
        <i class="bi bi-people"></i>
        <span class="sc-nav-text">Manajemen User</span>
      </a>
      <?php endif; ?>
      <?php if (can('roles.view')): ?>
      <a href="<?= e(url('modules/roles/index.php')) ?>" class="sc-nav-link <?= $activeMenu === 'roles' ? 'active' : '' ?>">
        <i class="bi bi-shield-lock"></i>
        <span class="sc-nav-text">Role &amp; Permission</span>
      </a>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </nav>

  <div class="sc-sidebar-footer">
    <a href="<?= e(url('index.php')) ?>" class="sc-nav-link">
      <i class="bi bi-globe2"></i>
      <span class="sc-nav-text sc-sidebar-footer-text">Halaman Publik</span>
    </a>
  </div>
</aside>

