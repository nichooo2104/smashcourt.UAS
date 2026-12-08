<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
if (!is_post()) {
    redirect('modules/users/index.php');
}
verify_csrf();

$id = (int)($_POST['id'] ?? 0);
require_permission($id > 0 ? 'users.update' : 'users.create');

$me = current_user();
$name = trim($_POST['name'] ?? '');
$email = trim(strtolower($_POST['email'] ?? ''));
$phone = trim($_POST['phone'] ?? '');
$roleId = (int)($_POST['role_id'] ?? 4);
$isActive = (int)($_POST['is_active'] ?? 1) === 1 ? 1 : 0;
$password = $_POST['password'] ?? '';

if (mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    set_flash('error', 'Nama dan format email harus valid.');
    redirect('modules/users/index.php');
}

// Cek duplikat email
$chk = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
$chk->execute([$email, $id]);
if ($chk->fetch()) {
    set_flash('error', 'Email sudah digunakan oleh akun lain.');
    redirect('modules/users/index.php');
}

if ($id > 0) {
    // Lindungi akun Super Admin agar tidak mencabut akses/menonaktifkan dirinya sendiri
    if ($id === (int)$me['id']) {
        $roleId = (int)$me['role_id'];
        $isActive = 1;
    }

    if ($password !== '') {
        if (strlen($password) < 6) {
            set_flash('error', 'Kata sandi baru minimal 6 karakter.');
            redirect('modules/users/index.php');
        }
        $stmt = $pdo->prepare("UPDATE users SET role_id=?, name=?, email=?, phone=?, password=?, is_active=? WHERE id=?");
        $stmt->execute([$roleId, $name, $email, $phone, password_hash($password, PASSWORD_BCRYPT), $isActive, $id]);
    } else {
        $stmt = $pdo->prepare("UPDATE users SET role_id=?, name=?, email=?, phone=?, is_active=? WHERE id=?");
        $stmt->execute([$roleId, $name, $email, $phone, $isActive, $id]);
    }
    set_flash('success', 'Data pengguna berhasil diperbarui.');
} else {
    if (strlen($password) < 6) {
        set_flash('error', 'Kata sandi wajib diisi minimal 6 karakter.');
        redirect('modules/users/index.php');
    }
    $colors = ['#0F9D74', '#2563EB', '#7C3AED', '#0EA5E9', '#D97706'];
    $stmt = $pdo->prepare("INSERT INTO users (role_id, name, email, phone, password, avatar_color, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$roleId, $name, $email, $phone, password_hash($password, PASSWORD_BCRYPT), $colors[array_rand($colors)], $isActive]);
    set_flash('success', 'Pengguna baru berhasil ditambahkan.');
}

redirect('modules/users/index.php');

