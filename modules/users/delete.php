<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_permission('users.delete');

if (!is_post()) {
    redirect('modules/users/index.php');
}
verify_csrf();

$me = current_user();
$id = (int)($_POST['id'] ?? 0);

if ($id === (int)$me['id']) {
    set_flash('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
    redirect('modules/users/index.php');
}

$uStmt = $pdo->prepare("SELECT u.*, r.slug AS role_slug FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?");
$uStmt->execute([$id]);
$target = $uStmt->fetch();

if (!$target) {
    set_flash('error', 'Pengguna tidak ditemukan.');
    redirect('modules/users/index.php');
}
if ($target['role_slug'] === 'super_admin') {
    set_flash('error', 'Akun Super Admin dilindungi dan tidak dapat dihapus.');
    redirect('modules/users/index.php');
}

$bChk = $pdo->prepare("SELECT COUNT(*) FROM booking WHERE user_id = ? OR created_by = ?");
$bChk->execute([$id, $id]);
if ((int)$bChk->fetchColumn() > 0) {
    set_flash('error', 'Pengguna memiliki riwayat transaksi booking. Nonaktifkan akun saja melalui menu Edit.');
    redirect('modules/users/index.php');
}

$del = $pdo->prepare("DELETE FROM users WHERE id = ?");
$del->execute([$id]);
set_flash('success', 'Pengguna berhasil dihapus.');
redirect('modules/users/index.php');

