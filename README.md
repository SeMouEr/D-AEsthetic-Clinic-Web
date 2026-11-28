# D'AEsthetic Clinic by dr. Eny
### Sistem Informasi Manajemen Klinik & Portal Pelanggan Terintegrasi

[![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3.4-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![Alpine.js](https://img.shields.io/badge/Alpine.js-3.x-8BC0D0?style=for-the-badge&logo=alpine.js&logoColor=white)](https://alpinejs.dev)
[![Vite](https://img.shields.io/badge/Vite-6.x-646CFF?style=for-the-badge&logo=vite&logoColor=white)](https://vitejs.dev)
[![Status](https://img.shields.io/badge/Status-Complete_Prototype-102A43?style=for-the-badge)](./Implementation%20Plan/README.md)

---

## 📌 Tentang Proyek

**D'AEsthetic Clinic by dr. Eny** adalah platform web terpadu yang dirancang untuk mengelola operasional klinik estetika kecantikan medis secara modern, elegan, dan efisien. Sistem ini mencakup *end-to-end customer journey* mulai dari eksplorasi layanan kecantikan, reservasi jadwal *multi-step appointment*, keanggotaan loyalitas (*loyalty tiers & points*), hingga konsol operasional klinik untuk staf resepsionis/admin dan analitik eksekutif untuk dokter/owner.

Proyek ini dibangun menggunakan **Laravel 12**, **Tailwind CSS**, dan **Alpine.js** dengan pendekatan komponen modular (Laravel Blade Components) serta mematuhi panduan estetika medis-premium (*luxury aesthetic medical care*).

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

## 📁 Struktur Direktori Dokumen & Sumber Daya

```
Project/
├── Implementation Plan/                 # 📂 Dokumentasi Lengkap & Rencana Implementasi
│   ├── README.md                        # Master Index Roadmap Fase 1 s/d Fase 9
│   ├── Fase-01-Frontend-Design-System.md# Spesifikasi Design System & Token UI
│   ├── Fase-02-Public-Website.md        # Spesifikasi Halaman Publik & Katalog
│   ├── Fase-03-Booking-Flow.md          # Spesifikasi Alur Reservasi Multi-Step
│   ├── Fase-04-Authentication.md        # Spesifikasi Login, Register, & Forgot Password
│   ├── Fase-05-Customer-Dashboard.md    # Spesifikasi Portal Akun Pelanggan
│   ├── Fase-06-07-Membership-Rewards.md # Spesifikasi Sistem Tier & Reward Loyalty
│   ├── Fase-08-09-Appointments-Admin-Console.md # Spesifikasi Janji Temu & Konsol Admin
│   └── Rancangan Sistem D'AEsthetic.pdf # Dokumen Acuan Awal Sistem
├── app/
│   ├── Http/Controllers/                # Controllers (Home, Treatments, Admin, Customer)
│   └── Support/                         # Data Mock Terpusat (DummyData, AdminDemoData, CustomerDemoData)
├── resources/
│   ├── css/                             # Konfigurasi Tailwind & CSS kustom
│   ├── js/                              # Logika Frontend (Alpine.js & Wizard Booking)
│   └── views/
│       ├── components/                  # Blade Components (ui, public, customer, admin)
│       ├── layouts/                     # Master Layouts (public, auth, customer, admin)
│       └── pages/                       # Halaman Tampilan Lengkap
└── routes/
    └── web.php                          # Pendaftaran Seluruh Rute Aplikasi
```

---

## ⚡ Panduan Instalasi & Menjalankan Aplikasi

### Kebutuhan Sistem
- **PHP** >= 8.2
- **Composer** >= 2.x
- **Node.js** >= 18.x & **NPM**

### Langkah Menjalankan Aplikasi

1. **Clone repositori & buka direktori proyek:**
   ```bash
   cd /path/to/project
   ```

2. **Install dependensi PHP & Node.js:**
   ```bash
   composer install
   npm install
   ```

3. **Salin file environment & generate App Key:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Konfigurasi Database (Gunakan SQLite untuk demo cepat):**
   ```bash
   # Pastikan file database/database.sqlite tersedia
   php artisan migrate
   ```

5. **Kompilasi asset frontend menggunakan Vite:**
   ```bash
   npm run build
   # atau untuk mode live reload:
   npm run dev
   ```

6. **Jalankan local server Laravel:**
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
