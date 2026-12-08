<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_permission('fasilitas.delete');

if (!is_post()) {
    redirect('modules/fasilitas/index.php');
}
verify_csrf();

$id = (int)($_POST['id'] ?? 0);
$chk = $pdo->prepare("SELECT COUNT(*) FROM booking_fasilitas WHERE fasilitas_id = ?");
$chk->execute([$id]);
if ((int)$chk->fetchColumn() > 0) {
    set_flash('error', 'Fasilitas ini pernah digunakan pada transaksi booking. Ubah status menjadi Habis saja.');
    redirect('modules/fasilitas/index.php');
}

$del = $pdo->prepare("DELETE FROM fasilitas WHERE id = ?");
$del->execute([$id]);
set_flash('success', 'Fasilitas berhasil dihapus.');
redirect('modules/fasilitas/index.php');

