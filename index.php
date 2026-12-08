<?php
require_once __DIR__ . '/config/app.php';

$user = current_user();

// Ambil data lapangan + harga terendah
$lapanganList = $pdo->query("
    SELECT l.*,
           (SELECT MIN(j.harga_per_jam) FROM jadwal_harga j WHERE j.lapangan_id = l.id AND j.status = 'aktif') AS harga_mulai
    FROM lapangan l
    ORDER BY l.kode ASC
")->fetchAll();

// Ambil ringkasan harga per lapangan
$hargaRows = $pdo->query("
    SELECT j.*, l.nama AS nama_lapangan, l.kode AS kode_lapangan
    FROM jadwal_harga j
    JOIN lapangan l ON l.id = j.lapangan_id
    WHERE j.status = 'aktif'
    ORDER BY l.kode ASC, j.hari ASC, j.jam_mulai ASC
")->fetchAll();

// Ambil fasilitas tersedia
$fasilitasList = $pdo->query("SELECT * FROM fasilitas WHERE status = 'tersedia' ORDER BY kategori ASC, nama ASC")->fetchAll();

// Statistik singkat
$totalLapangan = (int)$pdo->query("SELECT COUNT(*) FROM lapangan WHERE status = 'aktif'")->fetchColumn();
$totalMember = (int)$pdo->query("SELECT COUNT(*) FROM users u JOIN roles r ON r.id = u.role_id WHERE r.slug = 'member'")->fetchColumn();
$totalBookingSukses = (int)$pdo->query("SELECT COUNT(*) FROM booking WHERE status IN ('dikonfirmasi','selesai')")->fetchColumn();

$pageTitle = 'Booking Lapangan Badminton Modern';
$useAppShell = false;
require ROOT_PATH . '/includes/header.php';
?>

<style>
  .sc-landing-nav {
    position: fixed;
    top: 0; left: 0; right: 0;
    z-index: 1030;
    padding: 16px 0;
    transition: all 0.25s ease;
    background: transparent;
  }
  .sc-landing-nav.scrolled {
    background: rgba(15, 23, 42, 0.94);
    backdrop-filter: blur(12px);
    padding: 12px 0;
    box-shadow: 0 4px 20px rgba(15, 23, 42, 0.18);
  }
  .sc-landing-nav .nav-link {
    color: rgba(255, 255, 255, 0.85);
    font-weight: 500;
    font-size: 14px;
    padding: 8px 14px;
  }
  .sc-landing-nav .nav-link:hover {
    color: #FFFFFF;
  }
  .sc-hero {
    background: radial-gradient(circle at 80% 20%, rgba(37, 99, 235, 0.28), transparent 45%),
                radial-gradient(circle at 20% 80%, rgba(15, 157, 116, 0.35), transparent 50%),
                #0F172A;
    color: #FFFFFF;
    padding: 130px 0 88px;
    position: relative;
    overflow: hidden;
  }
  .sc-section {
    padding: 84px 0;
  }
  .sc-reveal {
    opacity: 0;
    transform: translateY(22px);
    transition: opacity 0.55s ease, transform 0.55s ease;
  }
  .sc-reveal.visible {
    opacity: 1;
    transform: translateY(0);
  }
  .sc-court-img {
    height: 205px;
    width: 100%;
    object-fit: cover;
    border-radius: 12px 12px 0 0;
  }
  @media (max-width: 991.98px) {
    .sc-landing-nav {
      background: rgba(15, 23, 42, 0.96);
      backdrop-filter: blur(12px);
      padding: 12px 0;
      border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }
    .sc-landing-nav .navbar-collapse {
      margin-top: 12px;
      padding: 12px 0 6px;
      border-top: 1px solid rgba(255, 255, 255, 0.1);
    }
    .sc-landing-nav .nav-link {
      padding: 10px 4px;
    }
    .sc-hero {
      padding: 108px 0 64px;
    }
  }
</style>

<!-- Navbar Publik -->
<nav class="navbar navbar-expand-lg sc-landing-nav" id="scLandingNav">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2 text-white fw-extrabold fs-4" href="<?= e(url('index.php')) ?>">
      <span class="sc-brand-icon" style="width: 38px; height: 38px;">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M12 2L8 10h8L12 2z"/><path d="M9.5 10l-1.5 6h8l-1.5-6"/><circle cx="12" cy="19" r="3"/>
        </svg>
      </span>
      <span>SmashCourt</span>
    </a>

    <button class="navbar-toggler border-0 text-white" type="button" data-bs-toggle="collapse" data-bs-target="#landingNavMenu">
      <i class="bi bi-list fs-2"></i>
    </button>

    <div class="collapse navbar-collapse" id="landingNavMenu">
      <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link" href="#keunggulan">Keunggulan</a></li>
        <li class="nav-item"><a class="nav-link" href="#lapangan">Lapangan</a></li>
        <li class="nav-item"><a class="nav-link" href="#harga">Daftar Harga</a></li>
        <li class="nav-item"><a class="nav-link" href="#cara-booking">Cara Booking</a></li>
        <li class="nav-item"><a class="nav-link" href="#fasilitas">Fasilitas</a></li>
        <li class="nav-item"><a class="nav-link" href="#faq">FAQ</a></li>
      </ul>
      <div class="d-flex align-items-center gap-2 mt-2 mt-lg-0">
        <?php if ($user): ?>
          <a href="<?= e(url('modules/dashboard/index.php')) ?>" class="btn btn-primary w-100 w-lg-auto">
            <i class="bi bi-grid-1x2-fill"></i> Ke Dashboard
          </a>
        <?php else: ?>
          <a href="<?= e(url('modules/auth/login.php')) ?>" class="btn btn-outline-light border-opacity-25 flex-fill flex-lg-grow-0">Masuk</a>
          <a href="<?= e(url('modules/auth/register.php')) ?>" class="btn btn-primary flex-fill flex-lg-grow-0">Daftar Member</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>

<!-- Hero -->
<section class="sc-hero">
  <div class="container">
    <div class="row align-items-center g-5">
      <div class="col-lg-6">
        <span class="badge rounded-pill px-3 py-2 mb-3 fw-semibold" style="background: rgba(15, 157, 116, 0.2); color: #34D399; border: 1px solid rgba(52, 211, 153, 0.3);">
          <i class="bi bi-lightning-charge-fill me-1"></i> Arena Badminton Standar BWF • Buka 08:00 - 22:00
        </span>
        <h1 class="fw-extrabold mb-3" style="font-size: clamp(34px, 4.4vw, 52px); line-height: 1.12; letter-spacing: -0.03em;">
          Booking Lapangan Badminton <span style="color: #34D399;">Tanpa Ribet</span> &amp; Real-Time.
        </h1>
        <p class="lead text-white-50 mb-4" style="font-size: 17px;">
          Cek ketersediaan slot secara langsung, pilih lapangan karpet vinyl atau kayu parket favorit, tambah sewa alat, dan dapatkan struk digital instan.
        </p>
        <div class="d-flex flex-wrap gap-3 mb-5">
          <a href="<?= e($user ? url('modules/booking/ketersediaan.php') : url('modules/auth/login.php')) ?>" class="btn btn-primary btn-lg">
            <i class="bi bi-calendar2-check"></i> Booking Sekarang
          </a>
          <a href="#lapangan" class="btn btn-outline-light btn-lg">
            <i class="bi bi-eye"></i> Lihat Lapangan
          </a>
        </div>

        <div class="row g-3 pt-2 border-top border-white border-opacity-10">
          <div class="col-4">
            <div class="fs-3 fw-extrabold text-white"><?= $totalLapangan ?></div>
            <div class="small text-white-50">Lapangan Aktif</div>
          </div>
          <div class="col-4">
            <div class="fs-3 fw-extrabold text-white"><?= $totalMember ?>+</div>
            <div class="small text-white-50">Member Terdaftar</div>
          </div>
          <div class="col-4">
            <div class="fs-3 fw-extrabold text-white"><?= $totalBookingSukses ?>+</div>
            <div class="small text-white-50">Sesi Terlaksana</div>
          </div>
        </div>
      </div>

      <div class="col-lg-6">
        <div class="p-4 rounded-4" style="background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.12); box-shadow: 0 24px 60px rgba(0,0,0,0.35);">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="d-flex align-items-center gap-2">
              <span class="rounded-circle bg-success" style="width:10px;height:10px;"></span>
              <span class="small fw-semibold text-white-50">Live Slot Preview • Hari Ini</span>
            </div>
            <span class="badge bg-success-subtle text-success">Anti Double-Booking</span>
          </div>
          <svg viewBox="0 0 520 260" class="w-100 rounded-3 mb-3" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect width="520" height="260" rx="14" fill="#0B7A5A"/>
            <rect x="24" y="20" width="472" height="220" rx="8" fill="#0F9D74" stroke="#ECFDF5" stroke-width="3"/>
            <line x1="24" y1="44" x2="496" y2="44" stroke="#ECFDF5" stroke-width="2"/>
            <line x1="24" y1="216" x2="496" y2="216" stroke="#ECFDF5" stroke-width="2"/>
            <line x1="60" y1="20" x2="60" y2="240" stroke="#ECFDF5" stroke-width="2"/>
            <line x1="460" y1="20" x2="460" y2="240" stroke="#ECFDF5" stroke-width="2"/>
            <line x1="185" y1="20" x2="185" y2="240" stroke="#ECFDF5" stroke-width="2"/>
            <line x1="335" y1="20" x2="335" y2="240" stroke="#ECFDF5" stroke-width="2"/>
            <line x1="260" y1="14" x2="260" y2="246" stroke="#FFFFFF" stroke-width="4" stroke-dasharray="8 6"/>
            <line x1="24" y1="130" x2="185" y2="130" stroke="#ECFDF5" stroke-width="2"/>
            <line x1="335" y1="130" x2="496" y2="130" stroke="#ECFDF5" stroke-width="2"/>
            <circle cx="120" cy="88" r="14" fill="#FDE047"/>
            <circle cx="395" cy="172" r="14" fill="#60A5FA"/>
          </svg>
          <div class="row g-2 text-center">
            <div class="col-4">
              <div class="p-2 rounded-3" style="background: rgba(255,255,255,0.08);">
                <div class="small text-white-50">Mulai Dari</div>
                <div class="fw-bold text-white">Rp 50.000/jam</div>
              </div>
            </div>
            <div class="col-4">
              <div class="p-2 rounded-3" style="background: rgba(255,255,255,0.08);">
                <div class="small text-white-50">Lantai</div>
                <div class="fw-bold text-white">Vinyl &amp; Parket</div>
              </div>
            </div>
            <div class="col-4">
              <div class="p-2 rounded-3" style="background: rgba(255,255,255,0.08);">
                <div class="small text-white-50">Pembayaran</div>
                <div class="fw-bold text-white">QRIS / Transfer</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Keunggulan -->
<section class="sc-section bg-white" id="keunggulan">
  <div class="container">
    <div class="text-center max-w-600 mx-auto mb-5 sc-reveal">
      <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill fw-bold mb-2">KENAPA SMASHCOURT</span>
      <h2 class="fw-extrabold mb-2" style="font-size: 32px; color: #0F172A;">Pengalaman Bermain &amp; Booking Kelas Profesional</h2>
      <p class="text-muted">Dirancang untuk kenyamanan atlet, komunitas, maupun pemain kasual setiap hari.</p>
    </div>

    <div class="row g-4">
      <?php
      $features = [
        ['bi-award', '#0F9D74', 'Karpet Vinyl & Parket BWF', 'Permukaan lapangan anti-slip dengan peredam benturan dan pencahayaan LED 1000 lux bebas silau.'],
        ['bi-calendar2-check', '#2563EB', 'Jadwal Real-Time Anti Bentrok', 'Cek slot kosong 08:00 - 22:00 per lapangan secara langsung dengan proteksi anti double-booking.'],
        ['bi-credit-card', '#7C3AED', 'Pembayaran Fleksibel & Cepat', 'Bayar via Transfer Bank, QRIS, atau tunai di kasir lengkap dengan struk digital resmi.'],
        ['bi-bag-check', '#D97706', 'Sewa Raket & Shuttlecock Lengkap', 'Lupa bawa perlengkapan? Tambahkan sewa raket, sepatu non-marking, atau shuttlecock saat booking.'],
      ];
      foreach ($features as $f): ?>
      <div class="col-md-6 col-lg-3 sc-reveal">
        <div class="sc-card sc-card-hover p-4 h-100">
          <div class="sc-stat-icon mb-3" style="background: <?= $f[1] ?>18; color: <?= $f[1] ?>;">
            <i class="bi <?= $f[0] ?>"></i>
          </div>
          <h5 class="fw-bold mb-2"><?= e($f[2]) ?></h5>
          <p class="text-muted small mb-0"><?= e($f[3]) ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Daftar Lapangan -->
<section class="sc-section" id="lapangan">
  <div class="container">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-5 sc-reveal">
      <div>
        <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill fw-bold mb-2">PILIHAN ARENA</span>
        <h2 class="fw-extrabold mb-1" style="font-size: 32px; color: #0F172A;">Daftar Lapangan SmashCourt</h2>
        <p class="text-muted mb-0">Pilih tipe lantai yang paling sesuai dengan gaya permainan Anda.</p>
      </div>
      <a href="<?= e($user ? url('modules/booking/ketersediaan.php') : url('modules/auth/login.php')) ?>" class="btn btn-primary">
        <i class="bi bi-calendar-week"></i> Cek Slot Kosong
      </a>
    </div>

    <div class="row g-4">
      <?php foreach ($lapanganList as $lap): ?>
      <div class="col-md-6 col-lg-3 sc-reveal">
        <div class="sc-card sc-card-hover h-100 d-flex flex-column overflow-hidden">
          <img src="<?= e(court_image_url($lap['foto'], $lap['kode'], $lap['nama'], $lap['tipe_lantai'])) ?>"
               alt="<?= e($lap['nama']) ?>" class="sc-court-img">
          <div class="p-4 flex-grow-1 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="badge bg-light text-dark border"><?= e($lap['kode']) ?> • <?= e($lap['tipe_lantai']) ?></span>
              <?= status_badge($lap['status']) ?>
            </div>
            <h5 class="fw-bold mb-2" style="color: #0F172A;"><?= e($lap['nama']) ?></h5>
            <p class="text-muted small flex-grow-1"><?= e($lap['deskripsi']) ?></p>
            <div class="pt-3 border-top d-flex align-items-center justify-content-between">
              <div>
                <div class="text-muted" style="font-size: 11px;">Mulai dari</div>
                <div class="fw-extrabold text-success fs-6"><?= format_rupiah($lap['harga_mulai'] ?? 50000) ?><span class="fw-normal text-muted small">/jam</span></div>
              </div>
              <a href="<?= e($user ? url('modules/booking/create.php?lapangan_id=' . $lap['id']) : url('modules/auth/login.php')) ?>"
                 class="btn btn-sm btn-primary <?= $lap['status'] !== 'aktif' ? 'disabled' : '' ?>">
                Pesan
              </a>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Daftar Harga -->
<section class="sc-section bg-white" id="harga">
  <div class="container">
    <div class="text-center mb-5 sc-reveal">
      <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill fw-bold mb-2">TRANSPARAN &amp; TERJANGKAU</span>
      <h2 class="fw-extrabold mb-2" style="font-size: 32px; color: #0F172A;">Tarif Sewa Lapangan per Jam</h2>
      <p class="text-muted">Harga otomatis menyesuaikan hari (Weekday / Weekend) dan jam Prime Time (17:00 - 22:00).</p>
    </div>

    <div class="sc-card overflow-hidden sc-reveal">
      <div class="sc-table-wrap">
        <table class="table table-hover table-striped">
          <thead>
            <tr>
              <th>Lapangan</th>
              <th>Kategori Hari</th>
              <th>Jam Berlaku</th>
              <th>Sesi</th>
              <th class="text-end">Tarif / Jam</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($hargaRows as $hr): ?>
            <tr>
              <td class="fw-semibold"><?= e($hr['kode_lapangan']) ?> — <?= e($hr['nama_lapangan']) ?></td>
              <td><?= e($hr['hari']) ?></td>
              <td><?= format_jam($hr['jam_mulai']) ?> - <?= format_jam($hr['jam_selesai']) ?></td>
              <td>
                <?php if ((int)$hr['is_prime_time'] === 1): ?>
                  <span class="badge bg-warning-subtle text-warning"><i class="bi bi-fire me-1"></i>Prime Time</span>
                <?php else: ?>
                  <span class="badge bg-success-subtle text-success">Reguler</span>
                <?php endif; ?>
              </td>
              <td class="text-end fw-bold text-dark"><?= format_rupiah($hr['harga_per_jam']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<!-- Cara Booking (4 Langkah) -->
<section class="sc-section" id="cara-booking">
  <div class="container">
    <div class="text-center mb-5 sc-reveal">
      <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill fw-bold mb-2">MUDAH &amp; CEPAT</span>
      <h2 class="fw-extrabold mb-2" style="font-size: 32px; color: #0F172A;">4 Langkah Booking di SmashCourt</h2>
    </div>
    <div class="row g-4">
      <?php
      $steps = [
        ['01', 'Pilih Tanggal & Lapangan', 'Buka menu Cek Ketersediaan untuk melihat slot hijau yang tersedia sesuai hari pilihan Anda.'],
        ['02', 'Tentukan Jam & Durasi', 'Pilih jam mulai dan durasi bermain 1 sampai 4 jam. Sistem menghitung tarif otomatis.'],
        ['03', 'Tambah Fasilitas (Opsional)', 'Tambahkan sewa raket, sepatu, atau shuttlecock langsung dalam satu pesanan.'],
        ['04', 'Bayar & Cetak Struk', 'Unggah bukti transfer/QRIS atau bayar di kasir, lalu dapatkan struk berstempel LUNAS.'],
      ];
      foreach ($steps as $st): ?>
      <div class="col-md-6 col-lg-3 sc-reveal">
        <div class="sc-card p-4 h-100">
          <div class="fw-extrabold fs-2 mb-2" style="color: #0F9D74; opacity: 0.9;"><?= $st[0] ?></div>
          <h5 class="fw-bold mb-2"><?= e($st[1]) ?></h5>
          <p class="text-muted small mb-0"><?= e($st[2]) ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Fasilitas -->
<section class="sc-section bg-white" id="fasilitas">
  <div class="container">
    <div class="text-center mb-5 sc-reveal">
      <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill fw-bold mb-2">PERLENGKAPAN &amp; LAYANAN</span>
      <h2 class="fw-extrabold mb-2" style="font-size: 32px; color: #0F172A;">Fasilitas &amp; Sewa Alat Tersedia</h2>
    </div>
    <div class="row g-3">
      <?php foreach ($fasilitasList as $fas): ?>
      <div class="col-md-6 col-lg-4 sc-reveal">
        <div class="sc-card p-4 h-100 d-flex justify-content-between align-items-start gap-3">
          <div>
            <span class="badge bg-light text-dark border mb-2"><?= e($fas['kategori']) ?></span>
            <h6 class="fw-bold mb-1"><?= e($fas['nama']) ?></h6>
            <p class="text-muted small mb-2"><?= e($fas['deskripsi']) ?></p>
            <div class="small text-muted">Stok tersedia: <strong><?= (int)$fas['stok'] ?></strong></div>
          </div>
          <div class="text-end flex-shrink-0">
            <div class="fw-extrabold text-success"><?= format_rupiah($fas['harga_sewa']) ?></div>
            <div class="text-muted" style="font-size: 11px;"><?= e($fas['satuan']) ?></div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Testimoni & FAQ -->
<section class="sc-section" id="faq">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-5 sc-reveal">
        <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill fw-bold mb-2">TESTIMONI PEMAIN</span>
        <h2 class="fw-extrabold mb-4" style="font-size: 30px; color: #0F172A;">Dipercaya Komunitas Badminton</h2>

        <div class="sc-card p-4 mb-3">
          <div class="text-warning mb-2"><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i></div>
          <p class="small text-muted mb-3">"Lapangan vinyl-nya sangat empuk dan lampunya terang tanpa silau. Booking online juga gampang banget, langsung kelihatan jam mana yang kosong."</p>
          <div class="fw-bold small">Andi Saputra — PB Nusantara</div>
        </div>
        <div class="sc-card p-4">
          <div class="text-warning mb-2"><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i><i class="bi bi-star-fill"></i></div>
          <p class="small text-muted mb-3">"Sistem sewa alatnya membantu banget kalau teman kantor datang dadakan tanpa bawa raket. Pembayaran QRIS cepat dikonfirmasi."</p>
          <div class="fw-bold small">Sinta Maharani — Komunitas Badminton Kantor</div>
        </div>
      </div>

      <div class="col-lg-7 sc-reveal">
        <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill fw-bold mb-2">FAQ</span>
        <h2 class="fw-extrabold mb-4" style="font-size: 30px; color: #0F172A;">Pertanyaan yang Sering Diajukan</h2>
        <div class="accordion" id="faqAccordion">
          <?php
          $faqs = [
            ['Berapa lama batas waktu pembayaran setelah booking?', 'Setelah membuat booking online, Anda memiliki waktu 2 jam untuk mengunggah bukti pembayaran atau membayar di kasir. Jika melewati 2 jam tanpa pembayaran, slot akan dilepas otomatis.'],
            ['Apakah bisa membatalkan booking yang sudah dibuat?', 'Ya, member dapat membatalkan booking secara mandiri selama statusnya masih Pending.'],
            ['Berapa durasi maksimal sekali booking?', 'Anda dapat memesan durasi antara 1 hingga 4 jam berturut-turut dalam satu transaksi booking.'],
            ['Apakah tersedia penyewaan raket dan shuttlecock di lokasi?', 'Tersedia. Anda dapat memilih perlengkapan tambahan seperti raket Yonex/Li-Ning, sepatu non-marking, dan shuttlecock langsung pada formulir booking.'],
          ];
          foreach ($faqs as $idx => $fq): ?>
          <div class="accordion-item border mb-2 rounded-3 overflow-hidden">
            <h2 class="accordion-header">
              <button class="accordion-button <?= $idx > 0 ? 'collapsed' : '' ?> fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#faqItem<?= $idx ?>">
                <?= e($fq[0]) ?>
              </button>
            </h2>
            <div id="faqItem<?= $idx ?>" class="accordion-collapse collapse <?= $idx === 0 ? 'show' : '' ?>" data-bs-parent="#faqAccordion">
              <div class="accordion-body text-muted small"><?= e($fq[1]) ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- CTA Akhir -->
<section class="py-5" style="background: linear-gradient(135deg, #0F172A 0%, #0B7A5A 100%); color: #FFFFFF;">
  <div class="container py-4 text-center">
    <h2 class="fw-extrabold mb-2" style="font-size: 32px;">Siap Bertanding Hari Ini?</h2>
    <p class="text-white-50 mb-4">Amankan jadwal lapangan terbaik sebelum slot prime time penuh.</p>
    <div class="d-flex justify-content-center gap-3 flex-wrap">
      <a href="<?= e($user ? url('modules/booking/create.php') : url('modules/auth/register.php')) ?>" class="btn btn-primary btn-lg">
        <i class="bi bi-calendar-plus"></i> <?= $user ? 'Buat Booking Sekarang' : 'Daftar & Booking Sekarang' ?>
      </a>
      <a href="<?= e(url('modules/auth/login.php')) ?>" class="btn btn-outline-light btn-lg">Masuk ke Akun</a>
    </div>
  </div>
</section>

<!-- Footer -->
<footer class="py-5" style="background: #0F172A; color: #94A3B8; border-top: 1px solid rgba(255,255,255,0.08);">
  <div class="container">
    <div class="row g-4 align-items-center">
      <div class="col-md-6">
        <div class="fw-extrabold text-white fs-5 mb-1">SmashCourt</div>
        <div class="small">Sistem Booking &amp; Manajemen Lapangan Badminton Modern. Jl. Olahraga Raya No. 88, Jakarta.</div>
      </div>
      <div class="col-md-6 text-md-end small">
        <div>Jam Operasional: Setiap Hari 08:00 - 22:00 WIB</div>
        <div>&copy; <?= date('Y') ?> SmashCourt. Seluruh hak cipta dilindungi.</div>
      </div>
    </div>
  </div>
</footer>

<?php
$extraScripts = <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', () => {
  const nav = document.getElementById('scLandingNav');
  const onScroll = () => {
    if (window.scrollY > 40) nav.classList.add('scrolled');
    else nav.classList.remove('scrolled');
  };
  window.addEventListener('scroll', onScroll);
  onScroll();

  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.12 });
  document.querySelectorAll('.sc-reveal').forEach((el) => observer.observe(el));

  const navMenu = document.getElementById('landingNavMenu');
  if (navMenu) {
    navMenu.querySelectorAll('.nav-link').forEach((link) => {
      link.addEventListener('click', () => {
        const bsCollapse = bootstrap.Collapse.getInstance(navMenu);
        if (bsCollapse) bsCollapse.hide();
      });
    });
  }
});
</script>
HTML;
require ROOT_PATH . '/includes/footer.php';
?>

