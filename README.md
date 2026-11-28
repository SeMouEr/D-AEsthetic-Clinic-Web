# D'AEsthetic Clinic by dr. Eny
### Sistem Informasi Manajemen Klinik & Portal Pelanggan Terintegrasi

[![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4.x-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![Alpine.js](https://img.shields.io/badge/Alpine.js-3.x-8BC0D0?style=for-the-badge&logo=alpine.js&logoColor=white)](https://alpinejs.dev)
[![Vite](https://img.shields.io/badge/Vite-8.x-646CFF?style=for-the-badge&logo=vite&logoColor=white)](https://vitejs.dev)
[![Status](https://img.shields.io/badge/Status-Production_Ready-102A43?style=for-the-badge)](#)

---

## 📌 Tentang Proyek

**D'AEsthetic Clinic by dr. Eny** adalah platform web terpadu yang dirancang untuk mengelola operasional klinik estetika kecantikan medis secara modern, elegan, dan efisien. Sistem ini mencakup *end-to-end customer journey* mulai dari eksplorasi layanan kecantikan, reservasi jadwal *multi-step booking*, keanggotaan loyalitas (*loyalty tiers & points*), hingga konsol operasional klinik, kasir POS, stok FEFO, dan modul KPI untuk staf/dokter/owner.

Proyek ini dibangun menggunakan **Laravel 13**, **Tailwind CSS v4**, dan **Alpine.js** dengan pendekatan komponen modular (Laravel Blade Components) serta mematuhi panduan estetika medis-klinis (*"Catatan Klinis yang Diterbitkan seperti Majalah Profesional"*).

---

## 🎨 Identitas Visual & Design System

Aplikasi ini menggunakan sistem desain yang konsisten dengan filosofi distribusi visual **60–30–10 Rule**:

| Token Warna | Kode Hex | Proporsi & Penggunaan | Karakter Visual |
|---|---|---|---|
| **Warm Ivory** | `#FDFBF7` / `#FAF6EE` | **60%** (Surface & Background) | Bersih, hangat, higienis, dan nyaman di mata |
| **Primary Navy** | `#102A43` / `#0B1B2B` | **30%** (Brand Identity & Typography) | Otoritas medis, profesionalisme, dan kestabilan |
| **Secondary Blue** | `#2563EB` / `#3B82F6` | Interaktif (Buttons & Highlights) | Modern, responsif, dan fokus tindakan |
| **Soft Periwinkle** | `#E0E7FF` / `#C7D2FE` | Aksen Halus (Pills, Badges, Hover) | Menenangkan (*soothing aesthetic*) |
| **Muted Olive / Taupe** | `#8C8273` / `#736A5C` | Aksen Elegan & Garis Pemisah | Nuansa kemewahan natural (*subtle luxury*) |
| **Peach Accent** | `#F97316` / `#FFEDD5` | **10%** (Promo Badges & Konversi Utama) | Enerjik, menarik perhatian, dan meningkatkan konversi |

- **Tipografi:** 
  - *Display / Headings*: **Plus Jakarta Sans** & aksen editorial **Cormorant Garamond**
  - *Body Text*: **Plus Jakarta Sans** dengan hierarki ukuran dan keterbacaan tinggi.
- **Showcase Interaktif:** Tersedia pada rute `/design-system` mencakup 20 kategori komponen UI siap pakai.

---

## 🚀 Fitur Utama & Modul Sistem

Sistem terbagi menjadi 4 pilar persona utama:

```
                          ┌───────────────────────────┐
                          │   D'AEsthetic Clinic Web  │
                          └─────────────┬─────────────┘
                                        │
        ┌───────────────────┬───────────┴───────────┬───────────────────┐
        ▼                   ▼                       ▼                   ▼
┌───────────────┐   ┌───────────────┐       ┌───────────────┐   ┌───────────────┐
│ Public Portal │   │ Multi-Step    │       │ Customer      │   │ Admin & Owner │
│ & Katalog     │   │ Reservasi     │       │ Beauty Portal │   │ Console       │
└───────────────┘   └───────────────┘       └───────────────┘   └───────────────┘
```

### 1. 🌐 Public Website & Treatment Catalog
- **Landing Page Eksklusif:** Hero banner, profil dr. Eny & tim dokter, keunggulan klinik, ulasan/testimoni pasien, dan galeri klinik.
- **Katalog Treatment Interaktif:** Filter kategori (*Facial, Laser, Acne, Anti-Aging*), pencarian cepat, kartu harga transparan, estimasi durasi, dan perolehan poin loyalty.
- **Halaman Detail Treatment:** Deskripsi manfaat medis, indikasi, prosedur langkah demi langkah, dan tombol reservasi langsung.
- **Showcase Produk Skincare:** Katalog produk resmi klinik terhubung langsung dengan pemesanan via WhatsApp.

### 2. 📅 Multi-Step Appointment Booking
- **Step 1 — Pemilihan Treatment:** Pilihan treatment lengkap dengan dukungan pre-selection melalui query URL.
- **Step 2 — Pemilihan Tanggal & Slot Waktu:** Kalender interaktif dan slot jam praktik dokter real-time.
- **Step 3 — Data Kontak Pasien:** Form identitas pasien dan catatan keluhan kulit sebelum tindakan.
- **Step 4 — Ringkasan & Konfirmasi:** Ringkasan biaya, dokter pendamping, dan rincian waktu.
- **Step 5 — Konfirmasi Pembayaran:** Pilihan pembayaran di kasir (*Cash, Transfer Bank, QRIS*).
- **Step 6 — Tiket & Kode Booking:** Halaman sukses dengan generate kode unik reservasi (`APT-YYYYMM-XXXX`) dan tombol langsung ke WhatsApp admin.

### 3. 👤 Customer Portal ("My Beauty Account")
- **Kartu Member Digital:** Tampilan kartu eksklusif dengan QR Code unik dan level keanggotaan (*Bronze, Silver, Gold*).
- **Manajemen Poin & Riwayat:** Tracking *Available Points* vs *Lifetime Points*, progres menuju tier berikutnya, dan mutasi poin.
- **Katalog Rewards & Voucher Saya:** Penukaran poin dengan reward treatment/produk serta dompet voucher diskon digital.
- **Jadwal Janji Temu Saya:** Daftar janji temu (*Upcoming, History, Cancelled*), rincian status, fitur **Ajukan Reschedule**, dan **Ajukan Pembatalan**.
- **Profil & Rekam Personalisasi:** Informasi data diri, kontak, preferensi kulit, dan notifikasi personal.

### 4. 🛠️ Admin & Owner Operational Console
- **Dashboard Operasional:** Metrik harian (antrean pasien, janji temu hari ini, pendapatan harian, permintaan reschedule/batal yang perlu ditinjau).
- **Manajemen Janji Temu:** Persetujuan booking, verifikasi pembayaran, penyesuaian jadwal, dan penyelesaian tindakan.
- **Manajemen Pelanggan (CRM):** Database pasien, riwayat kunjungan, catatan alergi & keluhan kulit internal klinik.
- **Katalog Layanan & Produk:** Pengelolaan daftar harga, promo aktif, dan stok produk skincare.
- **Pusat Loyalitas:** Monitoring penukaran reward, pencatatan manual mutasi poin, dan verifikasi voucher di kasir.
- **Manajemen Konten (CMS):** Pembaruan artikel edukasi kecantikan, testimoni pasien, galeri foto klinik, dan FAQ.
- **Fitur Khusus Owner (Eksekutif):**
  - *Laporan & Analitik Keuangan/Operasional*
  - *Audit Log Keamanan Sistem*
  - *Manajemen Akun Staf & Hak Akses*
  - *Pengaturan Profil Klinik & Jam Praktik Dokter*

---

## 📁 Struktur Direktori Sumber Daya Sistem

```text
Project/
├── app/
│   ├── Http/Controllers/   # Controllers (Public, Customer, Admin, POS, KPI)
│   ├── Models/             # Eloquent Models
│   └── Services/           # Business Logic Services (Order, Loyalty, FEFO, PDF, Excel, KPI)
├── database/
│   ├── migrations/         # Skema database lengkap
│   └── seeders/            # Seeder awal akun, katalog, membership, & KPI
├── public/
│   ├── build/              # Asset CSS, JS, & font terkompilasi siap deploy
│   └── images/             # Logo, favicon, hero default, & gambar placeholder
├── resources/
│   ├── css/                # Konfigurasi Tailwind v4 & CSS kustom
│   ├── js/                 # Logika Frontend (Alpine.js, ApexCharts, Wizard Booking)
│   └── views/
│       ├── components/     # Blade Components (ui, public, customer, admin, kpi)
│       ├── layouts/        # Master Layouts
│       └── pages/          # Halaman Tampilan Lengkap
└── routes/
    ├── web.php             # Rute utama (Publik, Customer, Admin & Owner)
    └── kpi.php             # Rute modul KPI
```

---

## ⚡ Panduan Instalasi & Deploy

### Kebutuhan Sistem
- **PHP** >= 8.3
- **Composer** >= 2.x
- **Node.js** >= 18.x & **NPM** *(opsional bila sudah menggunakan folder `public/build/` terkompilasi)*

### Langkah Menjalankan / Deploy Aplikasi

1. **Clone repositori & masuk ke direktori proyek:**
   ```bash
   git clone https://github.com/SeMouEr/D-AEsthetic-Clinic-Web.git
   cd D-AEsthetic-Clinic-Web
   ```

2. **Install dependensi PHP:**
   ```bash
   composer install --no-dev --optimize-autoloader
   ```
   *(Untuk pengembangan lokal: `composer install && npm install`)*

3. **Salin file environment & generate App Key:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Sesuaikan koneksi database di `.env` (SQLite atau MySQL). Bila memakai SQLite, buat file kosong terlebih dahulu:
   ```bash
   touch database/database.sqlite
   ```

4. **Jalankan migrasi & seeder awal (akun admin/owner & data master):**
   ```bash
   php artisan migrate --seed
   ```

5. **Buat symlink folder upload publik:**
   ```bash
   php artisan storage:link
   ```

6. **Kompilasi asset frontend *(opsional, karena `public/build/` sudah tersedia)*:**
   ```bash
   npm install && npm run build
   ```

7. **Jalankan server lokal (untuk pengujian lokal):**
   ```bash
   php artisan serve
   ```
   Aplikasi dapat diakses melalui browser pada `http://127.0.0.1:8000`.

---

## 🗺️ Panduan Rute & Akses Demo

Seluruh modul telah dilengkapi mock data interaktif untuk demonstrasi tanpa perlu pengaturan database kompleks:

| Modul | Rute URL | Keterangan |
|---|---|---|
| **Design System** | `/design-system` | Pratinjau 20 kategori token warna, tombol, kartu, badge, dan modal |
| **Beranda Publik** | `/` | Halaman utama D'AEsthetic Clinic |
| **Katalog Treatment** | `/treatments` | Daftar seluruh layanan & filter kategori |
| **Detail Treatment** | `/treatments/hydra-facial-deluxe` | Rincian lengkap manfaat & prosedur perawatan |
| **Reservasi Booking** | `/booking` | Wizard 6 langkah pemesanan janji temu |
| **Autentikasi** | `/login`, `/register`, `/forgot-password` | Formulir login, pendaftaran member baru, & bantuan |
| **Portal Pelanggan** | `/account` | Dashboard ringkasan akun kecantikan saya |
| **Janji Temu Saya** | `/account/appointments` | Riwayat janji temu, pengajuan ubah jadwal/batal |
| **Membership & Poin** | `/account/membership`, `/account/points` | Kartu loyalitas digital & riwayat perolehan poin |
| **Katalog Reward** | `/account/rewards`, `/account/rewards/vouchers` | Penukaran poin reward & tiket voucher diskon |
| **Profil Pelanggan** | `/account/profile` | Manajemen data diri & informasi kulit |
| **Konsol Admin** | `/admin` | Dashboard operasional staf & switcher peran Admin/Owner |
| **Admin Janji Temu** | `/admin/appointments` | Tabel operasional janji temu & verifikasi pasien |
| **Admin Pelanggan** | `/admin/customers` | Database riwayat rekam medis & profil pasien |
| **Admin Pembayaran** | `/admin/payments` | Rekapitulasi transaksi pembayaran kasir |
| **Admin Loyalitas** | `/admin/memberships`, `/admin/points` | Data member klinik & koreksi saldo poin |
| **Owner Analitik** | `/admin/analytics`, `/admin/reports` | Laporan performa & analitik pertumbuhan klinik |
| **Owner Pengaturan** | `/admin/settings`, `/admin/audit-logs` | Konfigurasi klinik & catatan log sistem |

---

## 📄 Lisensi & Hak Cipta

Dokumentasi dan sistem ini dikembangkan untuk kebutuhan operasional **D'AEsthetic Clinic by dr. Eny** dalam kerangka kegiatan Magang / Praktik Kerja Lapangan. Seluruh hak cipta merek, logo, dan konten klinik dimiliki oleh **D'AEsthetic Clinic**.
