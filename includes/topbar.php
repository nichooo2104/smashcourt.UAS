<?php
$user = current_user();
$pdo = get_pdo();

// Hitung notifikasi sesuai role
$notifItems = [];
$notifCount = 0;

if ($user) {
    if (is_member()) {
        $stmtP = $pdo->prepare("SELECT COUNT(*) FROM booking WHERE user_id = ? AND status = 'pending'");
        $stmtP->execute([$user['id']]);
        $pendingBooking = (int)$stmtP->fetchColumn();
        if ($pendingBooking > 0) {
            $notifCount += $pendingBooking;
            $notifItems[] = [
                'icon' => 'bi-hourglass-split text-warning',
                'text' => "{$pendingBooking} booking menunggu pembayaran Anda",
                'url'  => url('modules/booking/index.php?status=pending'),
            ];
        }
    } else {
        $pendingBooking = (int)$pdo->query("SELECT COUNT(*) FROM booking WHERE status = 'pending'")->fetchColumn();
        $waitingPay = (int)$pdo->query("SELECT COUNT(*) FROM pembayaran WHERE status = 'menunggu'")->fetchColumn();
        $notifCount = $pendingBooking + $waitingPay;
        if ($pendingBooking > 0) {
            $notifItems[] = [
                'icon' => 'bi-calendar-event text-warning',
                'text' => "{$pendingBooking} booking berstatus pending",
                'url'  => url('modules/booking/index.php?status=pending'),
            ];
        }
        if ($waitingPay > 0) {
            $notifItems[] = [
                'icon' => 'bi-receipt-cutoff text-primary',
                'text' => "{$waitingPay} pembayaran menunggu verifikasi",
                'url'  => url('modules/pembayaran/index.php?status=menunggu'),
            ];
        }
    }
}
?>
<header class="sc-topbar no-print">
  <div class="sc-topbar-left">
    <button type="button" class="sc-sidebar-toggle" id="scSidebarToggle" aria-label="Toggle Sidebar">
      <i class="bi bi-layout-sidebar-inset"></i>
    </button>
    <div class="sc-search-box d-none d-sm-block">
      <i class="bi bi-search"></i>
      <input type="search" id="scGlobalSearch" placeholder="Cari kode booking atau nama pemesan... (Enter)" value="<?= e($_GET['q'] ?? '') ?>">
    </div>
  </div>

  <div class="sc-topbar-right">
    <?php if (can('booking.create')): ?>
    <a href="<?= e(url('modules/booking/create.php')) ?>" class="btn btn-primary btn-sm d-none d-md-inline-flex">
      <i class="bi bi-plus-lg"></i>
      <span>Booking Baru</span>
    </a>
    <?php endif; ?>

    <!-- Notifikasi -->
    <div class="dropdown">
      <button type="button" class="sc-icon-btn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifikasi">
        <i class="bi bi-bell"></i>
        <?php if ($notifCount > 0): ?>
          <span class="sc-notif-badge"><?= $notifCount > 99 ? '99+' : $notifCount ?></span>
        <?php endif; ?>
      </button>
      <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 p-2" style="width: 310px; border-radius: 14px;">
        <div class="px-3 py-2 d-flex justify-content-between align-items-center border-bottom mb-1">
          <span class="fw-bold small text-uppercase text-muted">Notifikasi</span>
          <span class="badge bg-light text-dark"><?= $notifCount ?></span>
        </div>
        <?php if (empty($notifItems)): ?>
          <div class="px-3 py-4 text-center text-muted small">
            <i class="bi bi-check2-circle fs-4 d-block mb-1 text-success"></i>
            Semua tugas sudah tertangani.
          </div>
        <?php else: ?>
          <?php foreach ($notifItems as $item): ?>
          <a href="<?= e($item['url']) ?>" class="dropdown-item rounded-3 py-2 px-3 d-flex align-items-center gap-2">
            <i class="bi <?= e($item['icon']) ?> fs-5"></i>
            <span class="small text-wrap"><?= e($item['text']) ?></span>
          </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- Profil User -->
    <?php if ($user): ?>
    <div class="dropdown">
      <button type="button" class="sc-profile-btn" data-bs-toggle="dropdown" aria-expanded="false">
        <span class="sc-avatar" style="background: <?= e($user['avatar_color'] ?: '#0F9D74') ?>;">
          <?= e(user_initials($user['name'])) ?>
        </span>
        <span class="text-start d-none d-md-block">
          <span class="d-block fw-semibold lh-1" style="font-size: 13px; color: #0F172A;"><?= e($user['name']) ?></span>
          <span class="d-block text-muted mt-1" style="font-size: 11px;"><?= e($user['role_name']) ?></span>
        </span>
        <i class="bi bi-chevron-down small text-muted ms-1"></i>
      </button>
      <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 p-2" style="min-width: 220px; border-radius: 14px;">
        <li class="px-3 py-2 border-bottom mb-1">
          <div class="fw-bold small"><?= e($user['name']) ?></div>
          <div class="text-muted" style="font-size: 12px;"><?= e($user['email']) ?></div>
          <span class="badge bg-success-subtle text-success mt-1"><?= e($user['role_name']) ?></span>
        </li>
        <li>
          <a class="dropdown-item rounded-3 py-2" href="<?= e(url('modules/profile/index.php')) ?>">
            <i class="bi bi-person-circle me-2"></i>Profil Saya
          </a>
        </li>
        <li>
          <a class="dropdown-item rounded-3 py-2" href="<?= e(url('index.php')) ?>">
            <i class="bi bi-house-door me-2"></i>Halaman Publik
          </a>
        </li>
        <li><hr class="dropdown-divider my-1"></li>
        <li>
          <a class="dropdown-item rounded-3 py-2 text-danger" href="<?= e(url('modules/auth/logout.php')) ?>">
            <i class="bi bi-box-arrow-right me-2"></i>Keluar
          </a>
        </li>
      </ul>
    </div>
    <?php endif; ?>
  </div>
</header>

