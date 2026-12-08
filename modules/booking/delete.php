<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_permission('booking.delete');

if (is_member()) {
    http_response_code(403);
    require ROOT_PATH . '/errors/403.php';
    exit;
}

if (!is_post()) {
    redirect('modules/booking/index.php');
}
verify_csrf();

$id = (int)($_POST['id'] ?? 0);
$del = $pdo->prepare("DELETE FROM booking WHERE id = ?");
$del->execute([$id]);

set_flash('success', 'Data booking berhasil dihapus.');
redirect('modules/booking/index.php');

