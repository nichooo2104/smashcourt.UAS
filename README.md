# SmashCourt — Sistem Manajemen & Booking Lapangan Badminton

**SmashCourt** adalah aplikasi web manajemen GOR & pemesanan lapangan badminton berbasis **PHP Native 8.x (PDO)** dan **MySQL/MariaDB** dengan desain UI/UX modern bergaya SaaS, kontrol akses dinamis berbasis **RBAC (Role-Based Access Control)** di database, serta proteksi anti double-booking.

---

## Tech Stack

- **Backend**: PHP 8.x Native (PDO + Prepared Statements, tanpa framework)
- **Database**: MySQL / MariaDB (InnoDB, Foreign Keys, Indexes)
- **Frontend**: Bootstrap 5.3 + Custom Design System (`assets/css/theme.css`), Bootstrap Icons, Google Fonts *Plus Jakarta Sans*
- **Library JS (CDN)**: Vanilla JavaScript, Chart.js, DataTables, Flatpickr, SweetAlert2

---

## Struktur Folder

```text
smashcourt/
├── config/
│   ├── app.php             # Konfigurasi aplikasi, session, timezone, auto-expire
│   └── database.php        # Koneksi PDO MySQL/MariaDB
├── database/
│   └── smashcourt.sql      # Skema 10 tabel InnoDB + seed data lengkap
├── includes/               # Auth, RBAC dinamis, helper, layout shell
├── assets/
│   ├── css/theme.css       # Custom SaaS UI theme
│   ├── js/app.js           # Interaksi UI, DataTables, Flatpickr, Toast
│   └── uploads/            # Folder upload foto lapangan & bukti pembayaran
├── modules/
│   ├── auth/               # Login, Register Member, Logout
│   ├── dashboard/          # Dashboard khusus per role (Admin, Kasir, Member)
│   ├── lapangan/           # CRUD Lapangan + upload foto
│   ├── jadwal/             # CRUD Jadwal & Tarif (Weekday/Weekend/Prime Time)
│   ├── booking/            # Cek Ketersediaan, Stepper 4 Langkah, Struk Print
│   ├── pembayaran/         # Pembayaran Tunai/Transfer/QRIS & Verifikasi
│   ├── fasilitas/          # CRUD Fasilitas & Sewa Alat
│   ├── laporan/            # Laporan Keuangan, Okupansi, Export CSV
│   ├── users/              # Manajemen User (Super Admin)
│   ├── roles/              # Matriks RBAC Dinamis via AJAX (Super Admin)
│   └── profile/            # Pengaturan Profil & Ganti Kata Sandi
├── errors/                 # Halaman error 403 & 404
└── index.php               # Landing page publik
```

---

## Fitur Utama & Aturan Bisnis

1. **Landing Page Publik (`index.php`)**: Navbar transparan-ke-solid saat scroll, hero section, statistik ringkas, keunggulan, daftar lapangan, tabel tarif, alur booking 4 langkah, fasilitas, testimoni, dan FAQ.
2. **Autentikasi & Registrasi**: Split-screen login & registrasi member, show/hide password, *Ingat Saya*, dan kotak **Akun Demo** klik-untuk-isi otomatis.
3. **Dashboard Khusus per Role**:
   - **Super Admin & Admin GOR**: 4 kartu KPI, grafik tren pendapatan 14 hari (Chart.js), donat status booking, bar okupansi lapangan, booking terbaru, dan antrean verifikasi pembayaran.
   - **Kasir**: Jadwal lapangan hari ini, tombol cepat **Booking Walk-in**, dan ringkasan kas tunai vs non-tunai harian.
   - **Member**: Kartu **Booking Aktif Saya**, pengumuman GOR, dan riwayat singkat.
4. **Cek Ketersediaan Real-Time (`modules/booking/ketersediaan.php`)**: Grid jam `08:00 - 22:00` vs lapangan, navigasi tanggal, legenda warna, dan klik slot kosong langsung mengisi form booking.
5. **Booking Stepper 4 Langkah (`modules/booking/create.php`)**:
   - Proteksi **anti double-booking** di server menggunakan transaksi database (`FOR UPDATE`).
   - Blokir tanggal dan jam yang sudah terlewat.
   - Booking `pending` tanpa pembayaran otomatis dibatalkan (`expired`) setelah **2 jam**.
   - Kode booking unik `BK-YYYYMMDD-XXXX` dan kalkulasi tarif otomatis (Weekday/Weekend + Prime Time + sewa alat).
6. **Pembayaran & Struk Cetak (`modules/pembayaran/`, `modules/booking/struk.php`)**: Mendukung Tunai, Transfer Bank, dan QRIS beserta upload bukti bayar (maks. 2MB) serta cetak struk berstempel **LUNAS**.
7. **RBAC Dinamis (`modules/roles/index.php`)**: Matriks `modul × (view, create, update, delete)` berbasis database dengan toggle switch yang disimpan melalui AJAX. Role Super Admin dilindungi agar tidak dapat dicabut aksesnya.
8. **Keamanan**: `password_hash`/`password_verify` (bcrypt), PDO prepared statements, `htmlspecialchars`, CSRF token pada semua POST/AJAX, `session_regenerate_id`, dan validasi MIME upload file.

---

## Langkah Instalasi (XAMPP)

1. Clone repository ini ke folder `htdocs` XAMPP:
   ```powershell
   cd C:\xampp\htdocs
   git clone https://github.com/nichooo2104/smashcourt.UAS.git smashcourt
   ```
2. Jalankan layanan **Apache** dan **MySQL** dari **XAMPP Control Panel**.
3. Import database `database/smashcourt.sql` (membuat database `smashcourt` beserta seluruh tabel dan data contoh):
   - Via terminal:
     ```powershell
     C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\smashcourt\database\smashcourt.sql
     ```
   - Atau via **phpMyAdmin** (`http://localhost/phpmyadmin`) → tab **Import** → pilih `database/smashcourt.sql`.
4. Sesuaikan kredensial di `config/database.php` jika port/user/password MySQL berbeda (default: `127.0.0.1:3306`, user `root`, password kosong).
5. Buka aplikasi di browser:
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

## Skema Database (`smashcourt`)

Terdiri dari **10 tabel InnoDB**:
- `roles`, `permissions`, `role_permissions`, `users`
- `lapangan`, `jadwal_harga`, `fasilitas`
- `booking`, `booking_fasilitas`, `pembayaran`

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
