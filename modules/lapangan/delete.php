<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_permission('lapangan.delete');

if (!is_post()) {
    redirect('modules/lapangan/index.php');
}
verify_csrf();

$id = (int)($_POST['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM lapangan WHERE id = ?");
$stmt->execute([$id]);
$lapangan = $stmt->fetch();

if (!$lapangan) {
    set_flash('error', 'Data lapangan tidak ditemukan.');
    redirect('modules/lapangan/index.php');
}

$chk = $pdo->prepare("SELECT COUNT(*) FROM booking WHERE lapangan_id = ?");
$chk->execute([$id]);
if ((int)$chk->fetchColumn() > 0) {
    set_flash('error', 'Lapangan tidak dapat dihapus karena sudah memiliki riwayat booking. Ubah status menjadi Maintenance.');
    redirect('modules/lapangan/index.php');
}

delete_uploaded_file($lapangan['foto']);
$del = $pdo->prepare("DELETE FROM lapangan WHERE id = ?");
$del->execute([$id]);

set_flash('success', 'Lapangan berhasil dihapus.');
redirect('modules/lapangan/index.php');

