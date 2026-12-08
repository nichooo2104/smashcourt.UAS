<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
if (!is_post()) {
    redirect('modules/fasilitas/index.php');
}
verify_csrf();

$id = (int)($_POST['id'] ?? 0);
require_permission($id > 0 ? 'fasilitas.update' : 'fasilitas.create');

$nama = trim($_POST['nama'] ?? '');
$kategori = $_POST['kategori'] ?? 'Lainnya';
$satuan = trim($_POST['satuan'] ?? 'per item');
$harga = (int)($_POST['harga_sewa'] ?? 0);
$stok = (int)($_POST['stok'] ?? 0);
$status = ($_POST['status'] ?? 'tersedia') === 'habis' ? 'habis' : 'tersedia';
$deskripsi = trim($_POST['deskripsi'] ?? '');

if (mb_strlen($nama) < 2 || $harga < 0 || $stok < 0) {
    set_flash('error', 'Data fasilitas tidak valid.');
    redirect('modules/fasilitas/index.php');
}

if ($id > 0) {
    $stmt = $pdo->prepare("UPDATE fasilitas SET nama=?, kategori=?, harga_sewa=?, satuan=?, stok=?, deskripsi=?, status=? WHERE id=?");
    $stmt->execute([$nama, $kategori, $harga, $satuan, $stok, $deskripsi, $status, $id]);
    set_flash('success', 'Data fasilitas berhasil diperbarui.');
} else {
    $stmt = $pdo->prepare("INSERT INTO fasilitas (nama, kategori, harga_sewa, satuan, stok, deskripsi, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$nama, $kategori, $harga, $satuan, $stok, $deskripsi, $status]);
    set_flash('success', 'Fasilitas baru berhasil ditambahkan.');
}
redirect('modules/fasilitas/index.php');

