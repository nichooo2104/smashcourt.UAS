<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_permission('pembayaran.update');

if (is_member() || !is_post()) {
    http_response_code(403);
    require ROOT_PATH . '/errors/403.php';
    exit;
}
verify_csrf();

$user = current_user();
$id = (int)($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';

if (!in_array($action, ['lunas', 'ditolak'], true)) {
    set_flash('error', 'Aksi verifikasi tidak valid.');
    redirect('modules/pembayaran/index.php');
}

$stmt = $pdo->prepare("SELECT * FROM pembayaran WHERE id = ?");
$stmt->execute([$id]);
$payment = $stmt->fetch();

if (!$payment) {
    set_flash('error', 'Data pembayaran tidak ditemukan.');
    redirect('modules/pembayaran/index.php');
}

$pdo->beginTransaction();
try {
    $updPay = $pdo->prepare("UPDATE pembayaran SET status = ?, verified_by = ?, verified_at = NOW() WHERE id = ?");
    $updPay->execute([$action, $user['id'], $id]);

    if ($action === 'lunas') {
        $updBk = $pdo->prepare("UPDATE booking SET status = 'dikonfirmasi', expired_at = NULL WHERE id = ? AND status = 'pending'");
        $updBk->execute([$payment['booking_id']]);
    }
    $pdo->commit();
    set_flash('success', $action === 'lunas' ? 'Pembayaran diverifikasi LUNAS dan booking dikonfirmasi.' : 'Pembayaran ditandai DITOLAK.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('error', 'Gagal memverifikasi pembayaran.');
}

redirect('modules/pembayaran/index.php');

