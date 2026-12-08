<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_permission('roles.create');

if (!is_post()) {
    redirect('modules/roles/index.php');
}
verify_csrf();

$name = trim($_POST['name'] ?? '');
$desc = trim($_POST['description'] ?? '');
$slug = preg_replace('/[^a-z0-9_]+/', '_', strtolower($name));
$slug = trim($slug, '_');

if (mb_strlen($name) < 2 || $slug === '') {
    set_flash('error', 'Nama role wajib diisi.');
    redirect('modules/roles/index.php');
}

$chk = $pdo->prepare("SELECT id FROM roles WHERE slug = ?");
$chk->execute([$slug]);
if ($chk->fetch()) {
    set_flash('error', 'Role dengan nama/slug tersebut sudah ada.');
    redirect('modules/roles/index.php');
}

$ins = $pdo->prepare("INSERT INTO roles (name, slug, description, is_system) VALUES (?, ?, ?, 0)");
$ins->execute([$name, $slug, $desc]);
$newId = (int)$pdo->lastInsertId();

// Beri izin dashboard.view default
$dashPerm = (int)$pdo->query("SELECT id FROM permissions WHERE name = 'dashboard.view' LIMIT 1")->fetchColumn();
if ($dashPerm > 0) {
    $pdo->prepare("INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)")->execute([$newId, $dashPerm]);
}

set_flash('success', 'Role baru "' . $name . '" berhasil dibuat.');
redirect('modules/roles/index.php?role_id=' . $newId);

