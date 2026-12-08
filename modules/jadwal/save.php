<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
if (!is_post()) {
    redirect('modules/jadwal/index.php');
}
verify_csrf();

$id = (int)($_POST['id'] ?? 0);
require_permission($id > 0 ? 'jadwal.update' : 'jadwal.create');

$lapanganId = (int)($_POST['lapangan_id'] ?? 0);
$hari = $_POST['hari'] ?? 'Weekday';
$jamMulai = $_POST['jam_mulai'] ?? '08:00:00';
$jamSelesai = $_POST['jam_selesai'] ?? '17:00:00';
$harga = (int)($_POST['harga_per_jam'] ?? 0);
$isPrime = !empty($_POST['is_prime_time']) ? 1 : 0;
$status = ($_POST['status'] ?? 'aktif') === 'nonaktif' ? 'nonaktif' : 'aktif';
$ket = trim($_POST['keterangan'] ?? '');

if ($lapanganId <= 0 || $jamMulai >= $jamSelesai || $harga < 1000) {
    set_flash('error', 'Data jadwal tidak valid. Pastikan jam selesai lebih besar dari jam mulai dan harga valid.');
    redirect('modules/jadwal/index.php');
}

if ($id > 0) {
    $stmt = $pdo->prepare("UPDATE jadwal_harga SET lapangan_id=?, hari=?, jam_mulai=?, jam_selesai=?, harga_per_jam=?, is_prime_time=?, status=?, keterangan=? WHERE id=?");
    $stmt->execute([$lapanganId, $hari, $jamMulai, $jamSelesai, $harga, $isPrime, $status, $ket, $id]);
    set_flash('success', 'Jadwal & tarif berhasil diperbarui.');
} else {
    $stmt = $pdo->prepare("INSERT INTO jadwal_harga (lapangan_id, hari, jam_mulai, jam_selesai, harga_per_jam, is_prime_time, status, keterangan) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$lapanganId, $hari, $jamMulai, $jamSelesai, $harga, $isPrime, $status, $ket]);
    set_flash('success', 'Jadwal & tarif baru berhasil ditambahkan.');
}

redirect('modules/jadwal/index.php');

