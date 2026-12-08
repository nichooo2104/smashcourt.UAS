<?php
$pageTitle = $pageTitle ?? 'Dashboard';
$activeMenu = $activeMenu ?? '';
$useAppShell = $useAppShell ?? true;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> — <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://cdn.datatables.net/2.0.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
  <link href="<?= e(asset('css/theme.css')) ?>" rel="stylesheet">
  <script>window.SC_BASE_URL = <?= json_encode(BASE_URL) ?>;</script>
</head>
<body>
<?php if ($useAppShell): ?>
<div class="sc-app">
  <?php require ROOT_PATH . '/includes/sidebar.php'; ?>
  <div class="sc-sidebar-backdrop" id="scSidebarBackdrop"></div>
  <div class="sc-main-wrap">
    <?php require ROOT_PATH . '/includes/topbar.php'; ?>
    <main class="sc-content">
<?php endif; ?>

