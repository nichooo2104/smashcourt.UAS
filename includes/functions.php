<?php
/**
 * Helper Umum, Format Indonesia, Keamanan, & Aturan Bisnis SmashCourt
 */

function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    if ($path === '') {
        return BASE_URL !== '' ? BASE_URL : '/';
    }
    return BASE_URL . '/' . $path;
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void
{
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . url($path));
    }
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token = null): void
{
    $submitted = $token ?? ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], (string)$submitted)) {
        if (is_ajax_request()) {
            json_response(['success' => false, 'message' => 'Token keamanan tidak valid. Muat ulang halaman.'], 419);
        }
        set_flash('error', 'Sesi formulir tidak valid atau kedaluwarsa. Silakan coba lagi.');
        $ref = $_SERVER['HTTP_REFERER'] ?? url('modules/dashboard/index.php');
        header('Location: ' . $ref);
        exit;
    }
}

function is_ajax_request(): bool
{
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type, // success, error, warning, info
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function format_rupiah(float|int|string $amount): string
{
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

function get_hari_id(string $date): string
{
    $days = [
        'Sunday'    => 'Minggu',
        'Monday'    => 'Senin',
        'Tuesday'   => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday'  => 'Kamis',
        'Friday'    => 'Jumat',
        'Saturday'  => 'Sabtu',
    ];
    $en = date('l', strtotime($date));
    return $days[$en] ?? 'Senin';
}

function get_kategori_hari(string $date): string
{
    $dow = (int)date('N', strtotime($date)); // 1 (Mon) .. 7 (Sun)
    return $dow >= 6 ? 'Weekend' : 'Weekday';
}

function format_tanggal_id(?string $date, bool $withDay = true): string
{
    if (empty($date)) {
        return '-';
    }
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $ts = strtotime($date);
    if ($ts === false) {
        return $date;
    }
    $dayNum = (int)date('j', $ts);
    $month = $months[(int)date('n', $ts)] ?? '';
    $year = date('Y', $ts);
    $formatted = "{$dayNum} {$month} {$year}";
    if ($withDay) {
        return get_hari_id($date) . ', ' . $formatted;
    }
    return $formatted;
}

function format_datetime_id(?string $datetime): string
{
    if (empty($datetime)) {
        return '-';
    }
    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }
    return format_tanggal_id(date('Y-m-d', $ts), false) . ' ' . date('H:i', $ts);
}

function format_jam(string $time): string
{
    return substr($time, 0, 5);
}

function user_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    if (count($parts) >= 2) {
        return strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1));
    }
    return strtoupper(mb_substr($name, 0, 2));
}

function status_badge(string $status): string
{
    $map = [
        'pending'      => ['label' => 'Pending', 'class' => 'badge-warning'],
        'dikonfirmasi' => ['label' => 'Dikonfirmasi', 'class' => 'badge-info'],
        'selesai'      => ['label' => 'Selesai', 'class' => 'badge-success'],
        'dibatalkan'   => ['label' => 'Dibatalkan', 'class' => 'badge-danger'],
        'menunggu'     => ['label' => 'Menunggu', 'class' => 'badge-secondary'],
        'lunas'        => ['label' => 'Lunas', 'class' => 'badge-success'],
        'ditolak'      => ['label' => 'Ditolak', 'class' => 'badge-danger'],
        'aktif'        => ['label' => 'Aktif', 'class' => 'badge-success'],
        'nonaktif'     => ['label' => 'Nonaktif', 'class' => 'badge-secondary'],
        'maintenance'  => ['label' => 'Maintenance', 'class' => 'badge-warning'],
        'tersedia'     => ['label' => 'Tersedia', 'class' => 'badge-success'],
        'habis'        => ['label' => 'Habis', 'class' => 'badge-danger'],
    ];
    $key = strtolower($status);
    $item = $map[$key] ?? ['label' => ucfirst($status), 'class' => 'badge-secondary'];
    return '<span class="status-pill ' . $item['class'] . '"><span class="status-dot"></span>' . e($item['label']) . '</span>';
}

/**
 * Otomatis membatalkan booking berstatus 'pending' yang melewati batas waktu 2 jam
 * dan belum memiliki pembayaran berstatus 'menunggu' atau 'lunas'.
 */
function expire_pending_bookings(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    try {
        $sql = "UPDATE booking b
                SET b.status = 'dibatalkan',
                    b.catatan = TRIM(CONCAT(COALESCE(b.catatan, ''), ' [Otomatis dibatalkan: batas waktu pembayaran 2 jam terlewati]'))
                WHERE b.status = 'pending'
                  AND b.expired_at IS NOT NULL
                  AND b.expired_at < NOW()
                  AND NOT EXISTS (
                      SELECT 1 FROM pembayaran p
                      WHERE p.booking_id = b.id
                        AND p.status IN ('menunggu', 'lunas')
                  )";
        $pdo->exec($sql);
    } catch (Throwable $e) {
        // Silent fail to avoid breaking page loads
    }
}

/**
 * Hitung harga sewa lapangan per jam berdasarkan jadwal_harga aktif.
 */
function calculate_court_price(PDO $pdo, int $lapanganId, string $tanggal, string $jamMulai, int $durasi): array
{
    if ($durasi < 1 || $durasi > 4) {
        return ['ok' => false, 'total' => 0, 'breakdown' => [], 'error' => 'Durasi bermain harus antara 1 sampai 4 jam.'];
    }

    $startHour = (int)substr($jamMulai, 0, 2);
    if ($startHour < 8 || ($startHour + $durasi) > 22) {
        return ['ok' => false, 'total' => 0, 'breakdown' => [], 'error' => 'Jam operasional lapangan adalah 08:00 - 22:00.'];
    }

    $hariSpesifik = get_hari_id($tanggal);
    $kategoriHari = get_kategori_hari($tanggal);

    $stmt = $pdo->prepare("SELECT * FROM jadwal_harga
                           WHERE lapangan_id = ? AND status = 'aktif' AND hari IN (?, ?)
                           ORDER BY CASE WHEN hari = ? THEN 0 ELSE 1 END, jam_mulai ASC");
    $stmt->execute([$lapanganId, $hariSpesifik, $kategoriHari, $hariSpesifik]);
    $rules = $stmt->fetchAll();

    $total = 0;
    $breakdown = [];

    for ($i = 0; $i < $durasi; $i++) {
        $hStart = sprintf('%02d:00:00', $startHour + $i);
        $hEnd = sprintf('%02d:00:00', $startHour + $i + 1);
        $matched = null;

        // Prioritaskan aturan hari spesifik dahulu, lalu Weekday/Weekend
        foreach ($rules as $rule) {
            if ($rule['jam_mulai'] <= $hStart && $rule['jam_selesai'] >= $hEnd) {
                $matched = $rule;
                break;
            }
        }

        if (!$matched) {
            return [
                'ok'        => false,
                'total'     => 0,
                'breakdown' => [],
                'error'     => sprintf('Jadwal/tarif tidak tersedia untuk jam %s - %s pada %s.', substr($hStart, 0, 5), substr($hEnd, 0, 5), $hariSpesifik),
            ];
        }

        $harga = (int)$matched['harga_per_jam'];
        $total += $harga;
        $breakdown[] = [
            'slot'          => substr($hStart, 0, 5) . ' - ' . substr($hEnd, 0, 5),
            'harga'         => $harga,
            'is_prime_time' => (int)$matched['is_prime_time'] === 1,
            'keterangan'    => $matched['keterangan'] ?: ($matched['is_prime_time'] ? 'Prime Time' : 'Reguler'),
        ];
    }

    return [
        'ok'        => true,
        'total'     => $total,
        'breakdown' => $breakdown,
        'error'     => '',
    ];
}

/**
 * Validasi overlap jadwal booking di server.
 */
function has_booking_overlap(PDO $pdo, int $lapanganId, string $tanggal, string $jamMulai, string $jamSelesai, ?int $excludeId = null): bool
{
    $sql = "SELECT COUNT(*) FROM booking
            WHERE lapangan_id = ?
              AND tanggal = ?
              AND status IN ('pending', 'dikonfirmasi', 'selesai')
              AND jam_mulai < ?
              AND jam_selesai > ?";
    $params = [$lapanganId, $tanggal, $jamSelesai, $jamMulai];

    if ($excludeId !== null) {
        $sql .= " AND id != ?";
        $params[] = $excludeId;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn() > 0;
}

function generate_booking_code(PDO $pdo): string
{
    $datePrefix = date('Ymd');
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM booking WHERE kode_booking LIKE ?");
    $stmt->execute(["BK-{$datePrefix}-%"]);
    $seq = (int)$stmt->fetchColumn() + 1;

    for ($attempt = 0; $attempt < 50; $attempt++) {
        $code = sprintf('BK-%s-%04d', $datePrefix, $seq + $attempt);
        $chk = $pdo->prepare("SELECT id FROM booking WHERE kode_booking = ?");
        $chk->execute([$code]);
        if (!$chk->fetch()) {
            return $code;
        }
    }
    return 'BK-' . $datePrefix . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
}

function generate_payment_code(PDO $pdo): string
{
    $datePrefix = date('Ymd');
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM pembayaran WHERE kode_pembayaran LIKE ?");
    $stmt->execute(["PAY-{$datePrefix}-%"]);
    $seq = (int)$stmt->fetchColumn() + 1;

    for ($attempt = 0; $attempt < 50; $attempt++) {
        $code = sprintf('PAY-%s-%04d', $datePrefix, $seq + $attempt);
        $chk = $pdo->prepare("SELECT id FROM pembayaran WHERE kode_pembayaran = ?");
        $chk->execute([$code]);
        if (!$chk->fetch()) {
            return $code;
        }
    }
    return 'PAY-' . $datePrefix . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
}

/**
 * Upload gambar aman (validasi ukuran maks 2MB, MIME type asli, & rename acak).
 */
function upload_image(array $file, string $subdir): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'filename' => null, 'error' => ''];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'filename' => null, 'error' => 'Gagal mengunggah file (kode error: ' . $file['error'] . ').'];
    }

    if ($file['size'] > MAX_UPLOAD_SIZE) {
        return ['ok' => false, 'filename' => null, 'error' => 'Ukuran file maksimal adalah 2 MB.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowedMimes[$mime])) {
        return ['ok' => false, 'filename' => null, 'error' => 'Format file harus JPG, PNG, atau WEBP.'];
    }

    $targetDir = UPLOAD_PATH . '/' . trim($subdir, '/');
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $filename = date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.' . $allowedMimes[$mime];
    $destination = $targetDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Tidak dapat menyimpan file ke server.'];
    }

    return ['ok' => true, 'filename' => $subdir . '/' . $filename, 'error' => ''];
}

function delete_uploaded_file(?string $relativePath): void
{
    if (empty($relativePath)) {
        return;
    }
    $fullPath = UPLOAD_PATH . '/' . ltrim($relativePath, '/');
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

function court_image_url(?string $foto, string $kode = 'LP', string $nama = 'Court', string $tipe = 'Karpet Vinyl'): string
{
    if (!empty($foto) && is_file(UPLOAD_PATH . '/' . ltrim($foto, '/'))) {
        return asset('uploads/' . ltrim($foto, '/'));
    }

    // SVG gradient estetik sebagai placeholder jika foto kosong
    $palettes = [
        'Karpet Vinyl' => ['#0F9D74', '#0B7A5A'],
        'Kayu Parket'  => ['#B45309', '#78350F'],
        'Semen'        => ['#2563EB', '#1E3A8A'],
    ];
    [$c1, $c2] = $palettes[$tipe] ?? ['#0F9D74', '#0F172A'];
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 480">'
        . '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">'
        . '<stop offset="0%" stop-color="' . $c1 . '"/><stop offset="100%" stop-color="' . $c2 . '"/>'
        . '</linearGradient></defs>'
        . '<rect width="800" height="480" fill="url(#g)"/>'
        . '<g stroke="rgba(255,255,255,0.28)" stroke-width="4" fill="none">'
        . '<rect x="110" y="70" width="580" height="340" rx="6"/>'
        . '<line x1="110" y1="110" x2="690" y2="110"/><line x1="110" y1="370" x2="690" y2="370"/>'
        . '<line x1="155" y1="70" x2="155" y2="410"/><line x1="645" y1="70" x2="645" y2="410"/>'
        . '<line x1="400" y1="70" x2="400" y2="410" stroke-dasharray="10 8" stroke-width="5"/>'
        . '<line x1="305" y1="70" x2="305" y2="410"/><line x1="495" y1="70" x2="495" y2="410"/>'
        . '</g>'
        . '<text x="400" y="232" text-anchor="middle" fill="rgba(255,255,255,0.92)" font-family="sans-serif" font-size="38" font-weight="700">' . htmlspecialchars($kode, ENT_QUOTES, 'UTF-8') . '</text>'
        . '<text x="400" y="272" text-anchor="middle" fill="rgba(255,255,255,0.75)" font-family="sans-serif" font-size="20">' . htmlspecialchars($tipe, ENT_QUOTES, 'UTF-8') . '</text>'
        . '</svg>';
    return 'data:image/svg+xml;charset=UTF-8,' . rawurlencode($svg);
}

