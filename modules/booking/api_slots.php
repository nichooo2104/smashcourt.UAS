<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_permission('booking.view');

$lapanganId = (int)($_GET['lapangan_id'] ?? 0);
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');

if ($lapanganId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
    json_response(['ok' => false, 'slots' => [], 'message' => 'Parameter tidak valid']);
}

$today = date('Y-m-d');
$currentHour = (int)date('H');

$stmt = $pdo->prepare("SELECT jam_mulai, jam_selesai FROM booking
                       WHERE lapangan_id = ? AND tanggal = ? AND status IN ('pending', 'dikonfirmasi', 'selesai')");
$stmt->execute([$lapanganId, $tanggal]);
$occupied = [];
foreach ($stmt->fetchAll() as $b) {
    $sH = (int)substr($b['jam_mulai'], 0, 2);
    $eH = (int)substr($b['jam_selesai'], 0, 2);
    for ($h = $sH; $h < $eH; $h++) {
        $occupied[$h] = true;
    }
}

$slots = [];
for ($h = 8; $h < 22; $h++) {
    $jamStart = sprintf('%02d:00', $h);
    $isPast = ($tanggal < $today) || ($tanggal === $today && $h <= $currentHour);
    $isOcc = isset($occupied[$h]);
    $price = calculate_court_price($pdo, $lapanganId, $tanggal, $jamStart, 1);

    $slots[] = [
        'hour'          => $h,
        'jam_mulai'     => $jamStart,
        'label'         => sprintf('%02d:00 - %02d:00', $h, $h + 1),
        'available'     => !$isPast && !$isOcc && $price['ok'],
        'occupied'      => $isOcc,
        'past'          => $isPast,
        'harga'         => $price['ok'] ? $price['total'] : 0,
        'is_prime_time' => $price['ok'] && !empty($price['breakdown'][0]['is_prime_time']),
    ];
}

json_response(['ok' => true, 'slots' => $slots, 'kategori_hari' => get_kategori_hari($tanggal)]);

