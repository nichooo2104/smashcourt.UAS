# SmashCourt — Sistem Manajemen & Booking Lapangan Badminton

**SmashCourt** adalah aplikasi web manajemen GOR & pemesanan lapangan badminton berbasis **PHP Native 8.x (PDO)** dan **MySQL/MariaDB** dengan desain UI/UX modern bergaya SaaS komersial, kontrol akses dinamis berbasis **RBAC (Role-Based Access Control)** di database, serta proteksi anti double-booking.

---

## Fitur Utama

1. **Landing Page Publik (`index.php`)**:
   - Navbar responsif transparan-ke-solid saat scroll, hero section, statistik singkat, keunggulan, daftar lapangan dengan SVG placeholder estetik, tabel tarif, cara booking 4 langkah, fasilitas, testimoni, dan FAQ.
2. **Autentikasi & Registrasi**:
   - Split-screen login & registrasi member, show/hide password, "Ingat Saya", serta kotak **Akun Demo** klik-untuk-isi otomatis.
   - Keamanan: `password_hash`/`password_verify` (bcrypt), `session_regenerate_id`, CSRF token pada seluruh form POST & AJAX, PDO prepared statements, `htmlspecialchars` pada output, dan validasi upload (MIME, ekstensi, maks 2MB, rename acak).
3. **Dashboard Khusus per Role**:
   - **Super Admin & Admin GOR**: 4 KPI stat card, grafik tren pendapatan 14 hari (Chart.js), donat status booking, bar okupansi per lapangan, booking terbaru, dan antrean verifikasi pembayaran.
   - **Kasir**: Jadwal lapangan hari ini, tombol cepat **Booking Walk-in**, dan ringkasan kas tunai vs non-tunai harian.
   - **Member**: Kartu **Booking Aktif Saya**, pengumuman GOR, dan riwayat singkat.
4. **Cek Ketersediaan Real-Time (`modules/booking/ketersediaan.php`)**:
   - Grid jam `08:00 - 22:00` vs lapangan aktif, navigasi hari sebelum/berikutnya, date picker Flatpickr, legenda warna (hijau = kosong, merah = terisi, biru = dipilih, abu = terlewat), serta klik slot langsung mengisi form booking.
5. **Booking Stepper 4 Langkah (`modules/booking/create.php`)**:
   - Step 1: Tanggal, pemesan, & lapangan; Step 2: Jam mulai & durasi (1-4 jam) via API slot live; Step 3: Sewa alat/fasilitas; Step 4: Konfirmasi & ringkasan harga sticky live-update.
   - Aturan bisnis: Anti double-booking dengan transaksi & row lock (`FOR UPDATE`), blokir tanggal/jam lampau, kode unik `BK-YYYYMMDD-XXXX`, auto-expired pending >2 jam, dan kalkulasi tarif otomatis (Weekday/Weekend & Prime Time).
6. **Pembayaran & Cetak Struk (`modules/pembayaran/`, `modules/booking/struk.php`)**:
   - Metode Tunai (langsung lunas di kasir), Transfer Bank, dan QRIS dengan upload bukti bayar serta verifikasi Admin/Kasir.
   - Struk/invoice print-friendly lengkap dengan logo SVG, rincian lapangan + fasilitas, dan stempel **LUNAS**.
7. **CRUD Lengkap & Laporan**:
   - Lapangan (termasuk upload foto), Jadwal & Harga, Fasilitas/Sewa Alat, User, Role & Permission, serta Laporan Keuangan & Okupansi dengan export CSV.
8. **RBAC Dinamis (`modules/roles/index.php`)**:
   - Matriks role vs permission (baris = modul, kolom = `view`, `create`, `update`, `delete`) dengan toggle switch modern yang disimpan via AJAX + SweetAlert2 toast. Role Super Admin dilindungi agar tidak dapat dicabut aksesnya.

---

## Langkah Instalasi (XAMPP)

1. Pastikan folder proyek berada di `C:\xampp\htdocs\smashcourt`.
2. Jalankan layanan **Apache** dan **MySQL** dari XAMPP Control Panel.
3. Import database `database/smashcourt.sql`:
   - Via terminal:
     ```powershell
     C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\smashcourt\database\smashcourt.sql
     ```
   - Atau via **phpMyAdmin** (`http://localhost/phpmyadmin`) → tab **Import** → pilih `database/smashcourt.sql`.
4. Sesuaikan kredensial database di `config/database.php` jika port/user/password MySQL Anda berbeda (default: `127.0.0.1:3306`, user `root`, password kosong).
5. Buka aplikasi melalui browser:
   - Halaman Publik: `http://localhost/smashcourt/`
   - Halaman Login: `http://localhost/smashcourt/modules/auth/login.php`

---

## Akun Demo

Semua akun demo menggunakan kata sandi: **`password123`**

| Role | Email | Deskripsi Akses |
| :--- | :--- | :--- |
| **Super Admin** | `superadmin@smashcourt.test` | Akses penuh seluruh sistem, user, dan RBAC |
| **Admin GOR** | `admin@smashcourt.test` | Kelola lapangan, jadwal, fasilitas, verifikasi bayar, laporan |
| **Kasir** | `kasir@smashcourt.test` | Input booking walk-in, terima pembayaran tunai, cetak struk |
| **Member** | `member@smashcourt.test` | Cek slot, booking online, upload bukti bayar, batalkan pending |

---

## Matriks Role & Permission

| Modul | Super Admin | Admin GOR | Kasir | Member |
| :--- | :---: | :---: | :---: | :---: |
| **Dashboard** (`dashboard.view`) | V | V | V | V |
| **Lapangan** (`view / create / update / delete`) | V / V / V / V | V / V / V / V | V / - / - / - | V / - / - / - |
| **Jadwal & Harga** (`view / create / update / delete`) | V / V / V / V | V / V / V / V | V / - / - / - | V / - / - / - |
| **Booking** (`view / create / update / delete`) | V / V / V / V | V / V / V / V | V / V / V / - | V* / V / V* / - |
| **Pembayaran** (`view / create / update / delete`) | V / V / V / V | V / V / V / V | V / V / V / - | V* / V* / - / - |
| **Fasilitas** (`view / create / update / delete`) | V / V / V / V | V / V / V / V | V / - / - / - | V / - / - / - |
| **Laporan** (`laporan.view`) | V | V | - | - |
| **Manajemen User** (`view / create / update / delete`) | V / V / V / V | - | - | - |
| **Role & Permission** (`view / create / update / delete`) | V / V / V / V | - | - | - |

> `*` Untuk role **Member**, akses `booking.view`, `booking.update` (pembatalan saat pending), `pembayaran.view`, dan `pembayaran.create` dibatasi khusus pada data miliknya sendiri di sisi server.

