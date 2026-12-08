<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_permission('laporan.view');

$startDate = $_GET['start'] ?? date('Y-m-d', strtotime('-30 days'));
$endDate = $_GET['end'] ?? date('Y-m-d');

$stmt = $pdo->prepare("
    SELECT p.kode_pembayaran, b.kode_booking, b.tanggal, b.jam_mulai, b.jam_selesai,
           l.kode AS kode_lapangan, b.nama_pemesan, p.metode, p.jumlah, p.status
    FROM pembayaran p
    JOIN booking b ON b.id = p.booking_id
    JOIN lapangan l ON l.id = b.lapangan_id
    WHERE b.tanggal BETWEEN ? AND ? AND p.status = 'lunas'
    ORDER BY b.tanggal DESC
");
$stmt->execute([$startDate, $endDate]);
$rows = $stmt->fetchAll();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="laporan-smashcourt-' . $startDate . '-sd-' . $endDate . '.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Kode Pembayaran', 'Kode Booking', 'Tanggal', 'Jam Mulai', 'Jam Selesai', 'Lapangan', 'Pemesan', 'Metode', 'Jumlah (Rp)', 'Status']);
foreach ($rows as $r) {
    fputcsv($out, [
        $r['kode_pembayaran'],
        $r['kode_booking'],
        $r['tanggal'],
        $r['jam_mulai'],
        $r['jam_selesai'],
        $r['kode_lapangan'],
        $r['nama_pemesan'],
        strtoupper($r['metode']),
        $r['jumlah'],
        strtoupper($r['status']),
    ]);
}
fclose($out);
exit;

