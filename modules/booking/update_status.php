<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_permission('booking.update');

if (!is_post()) {
    redirect('modules/booking/index.php');
}
verify_csrf();

$user = current_user();
$id = (int)($_POST['id'] ?? 0);
$newStatus = $_POST['status'] ?? '';

if (!in_array($newStatus, ['pending', 'dikonfirmasi', 'selesai', 'dibatalkan'], true)) {
    set_flash('error', 'Status booking tidak valid.');
    redirect('modules/booking/index.php');
}

$stmt = $pdo->prepare("SELECT * FROM booking WHERE id = ?");
$stmt->execute([$id]);
$booking = $stmt->fetch();

if (!$booking) {
    set_flash('error', 'Booking tidak ditemukan.');
    redirect('modules/booking/index.php');
}

// Member hanya boleh membatalkan booking miliknya yang berstatus pending
if (is_member()) {
    if ((int)$booking['user_id'] !== (int)$user['id'] || $newStatus !== 'dibatalkan' || $booking['status'] !== 'pending') {
        http_response_code(403);
        require ROOT_PATH . '/errors/403.php';
        exit;
    }
}

$upd = $pdo->prepare("UPDATE booking SET status = ? WHERE id = ?");
$upd->execute([$newStatus, $id]);

set_flash('success', 'Status booking ' . $booking['kode_booking'] . ' berhasil diperbarui menjadi ' . ucfirst($newStatus) . '.');
redirect('modules/booking/detail.php?id=' . $id);

