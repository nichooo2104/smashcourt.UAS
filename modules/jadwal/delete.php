<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_permission('jadwal.delete');

if (!is_post()) {
    redirect('modules/jadwal/index.php');
}
verify_csrf();

$id = (int)($_POST['id'] ?? 0);
$stmt = $pdo->prepare("DELETE FROM jadwal_harga WHERE id = ?");
$stmt->execute([$id]);

set_flash('success', 'Aturan jadwal & tarif berhasil dihapus.');
redirect('modules/jadwal/index.php');

