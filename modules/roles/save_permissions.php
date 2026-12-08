<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_permission('roles.update');

if (!is_post()) {
    json_response(['success' => false, 'message' => 'Metode tidak diizinkan.'], 405);
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);
if (!is_array($payload)) {
    json_response(['success' => false, 'message' => 'Payload JSON tidak valid.'], 400);
}

verify_csrf($payload['csrf_token'] ?? null);

$roleId = (int)($payload['role_id'] ?? 0);
$permIds = array_unique(array_map('intval', $payload['permission_ids'] ?? []));

$roleStmt = $pdo->prepare("SELECT * FROM roles WHERE id = ?");
$roleStmt->execute([$roleId]);
$role = $roleStmt->fetch();

if (!$role) {
    json_response(['success' => false, 'message' => 'Role tidak ditemukan.'], 404);
}
if ($role['slug'] === 'super_admin') {
    json_response(['success' => false, 'message' => 'Hak akses Super Admin tidak dapat diubah atau dicabut.'], 403);
}

$pdo->beginTransaction();
try {
    $del = $pdo->prepare("DELETE FROM role_permissions WHERE role_id = ?");
    $del->execute([$roleId]);

    if (!empty($permIds)) {
        $ins = $pdo->prepare("INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)");
        foreach ($permIds as $pid) {
            if ($pid > 0) {
                $ins->execute([$roleId, $pid]);
            }
        }
    }
    $pdo->commit();
    json_response(['success' => true, 'message' => 'Hak akses role ' . $role['name'] . ' berhasil disimpan!']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    json_response(['success' => false, 'message' => 'Gagal menyimpan hak akses.'], 500);
}

