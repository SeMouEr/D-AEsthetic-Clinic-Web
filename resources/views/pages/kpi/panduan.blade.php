@extends('layouts.kpi', ['title' => 'Panduan Lengkap Penggunaan KPI — D\'Aesthetic Clinic by dr. Eny'])

@section('content')
<div
    class="space-y-6 pb-10"
    x-data="{
        activeSection: '{{ $isOwner ? 'owner' : 'karyawan' }}',
        openFaq: 1,

        // Sandbox 1: Rupiah penuh
        demoRp: '82.500.000',
        formatDemoRp(e) {
            const digits = String(e.target.value || '').replace(/[^0-9]/g, '');
            this.demoRp = digits ? parseInt(digits, 10).toLocaleString('id-ID') : '';
            e.target.value = this.demoRp;
        },
        demoRpNum() {
            const digits = String(this.demoRp || '').replace(/[^0-9]/g, '');
            return digits ? parseInt(digits, 10) : 0;
        },
        demoRpRead() {
            const n = this.demoRpNum();
            if (!n) return '';
            if (n >= 1000000000) return 'Terbaca: ' + (n / 1000000000).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' Miliar Rupiah';
            if (n >= 1000000) return 'Terbaca: ' + (n / 1000000).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' Juta Rupiah';
            if (n >= 1000) return 'Terbaca: ' + (n / 1000).toLocaleString('id-ID', { maximumFractionDigits: 0 }) + ' Ribu Rupiah';
            return 'Terbaca: Rp ' + n.toLocaleString('id-ID');
        },
        demoRpPct() {
            const n = this.demoRpNum();
            if (!n) return null;
            return Math.min(120, Math.round((n / 80000000) * 1000) / 10);
        },

        // Sandbox 2: Persen & anti-desimal
        demoPctInput: '0,85',
        demoPctVal() {
            const raw = String(this.demoPctInput || '').trim().replace(/%/g, '').replace(',', '.');
            const n = parseFloat(raw);
            return isNaN(n) ? null : n;
        },
        demoPctIsDecimalTrap() {
            const n = this.demoPctVal();
            return n !== null && n > 0 && n < 1;
        },

        // Sandbox 3: Kalkulator Bantu Hitung
        calcAdded: '14',
        calcOffered: '40',
        calcResultPct() {
            const a = parseFloat(String(this.calcAdded || '').replace(',', '.'));
            const b = parseFloat(String(this.calcOffered || '').replace(',', '.'));
            if (isNaN(a) || isNaN(b) || b <= 0) return null;
            return Math.round((a / b) * 1000) / 10;
        },

        // Sandbox 4: Simulasi Predikat & Tunjangan
        simScore: '92',
        simPlafon: '1.000.000',
        simScoreNum() {
            const n = parseFloat(String(this.simScore || '').replace(',', '.'));
            return isNaN(n) ? 0 : Math.max(0, n);
        },
        simPlafonNum() {
            const digits = String(this.simPlafon || '').replace(/[^0-9]/g, '');
            return digits ? parseInt(digits, 10) : 0;
        },
        simPredicate() {
            const s = this.simScoreNum();
            if (s >= 100) return { label: 'Sangat Baik', factor: 1.0, badge: 'bg-success-subtle text-success border-success/30' };
            if (s >= 85) return { label: 'Baik', factor: 0.75, badge: 'bg-brand-primary/10 text-brand-primary border-brand-primary/30' };
            if (s >= 70) return { label: 'Cukup', factor: 0.5, badge: 'bg-warning-subtle text-warning border-warning/30' };
            return { label: 'Kurang', factor: 0, badge: 'bg-danger-subtle text-danger border-danger/30' };
        },
        simAllowanceFormatted() {
            const total = Math.round(this.simPlafonNum() * this.simPredicate().factor);
            return 'Rp ' + total.toLocaleString('id-ID');
        }
    }"
>
    <!-- Header Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-border-default">
        <div>
            <div class="flex flex-wrap items-center gap-2 mb-1">
                <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-semibold tracking-wide bg-brand-primary/10 text-brand-primary border border-brand-primary/20">
                    PANDUAN PENGGUNAAN KPI
                </span>
                <span class="text-xs text-text-muted">•</span>
                <span class="text-xs font-medium text-text-secondary">
                    {{ $isOwner ? 'Lengkap untuk Owner & Pembinaan Staf' : 'Bahasa Sederhana & Praktik Langsung' }}
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-sans font-bold text-text-primary tracking-tight">
                Panduan Lengkap Penggunaan KPI
            </h1>
            <p class="text-xs sm:text-sm text-text-secondary mt-0.5 max-w-2xl">
                @if($isOwner)
                    Pelajari langkah persiapan awal tahun, pemeriksaan angka staf, pengisian cepat indikator klinik, hingga penguncian bonus — lengkap dengan contoh layar dan tempat latihan aman.
                @else
                    Tidak perlu menghafal rumus Excel. Ikuti contoh gambar layar di bawah untuk mengisi omzet, memakai alat bantu hitung, dan membaca estimasi tunjangan Anda.
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @if($isOwner)
                <a
                    href="{{ route('kpi.dashboard') }}"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 min-h-[44px] rounded-md bg-brand-primary hover:bg-brand-primary-hover text-text-inverse text-xs font-bold transition-colors"
                >
                    <span>Buka Pusat Kendali KPI</span>
                </a>
            @else
                <a
                    href="{{ route('kpi.sheet') }}"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 min-h-[44px] rounded-md bg-brand-primary hover:bg-brand-primary-hover text-text-inverse text-xs font-bold transition-colors"
                >
                    <span>Mulai Isi KPI Triwulan</span>
                </a>
            @endif
        </div>
    </div>

    <!-- Bilah Tab Panduan -->
    <div class="rounded-lg border border-border-default bg-surface-raised p-1.5 grid grid-cols-2 {{ $isOwner ? 'lg:grid-cols-4' : 'lg:grid-cols-3' }} gap-1.5">
        @if($isOwner)
            <button
                type="button"
                @click="activeSection = 'owner'"
                :class="activeSection === 'owner' ? 'bg-brand-primary text-text-inverse font-bold' : 'bg-surface text-text-secondary hover:bg-surface-muted hover:text-text-primary font-semibold'"
                class="min-h-[44px] px-3 py-2 rounded-md text-xs sm:text-sm transition-colors cursor-pointer text-center"
            >
                1. Panduan Owner
            </button>
        @endif

        <button
            type="button"
            @click="activeSection = 'karyawan'"
            :class="activeSection === 'karyawan' ? 'bg-brand-primary text-text-inverse font-bold' : 'bg-surface text-text-secondary hover:bg-surface-muted hover:text-text-primary font-semibold'"
            class="min-h-[44px] px-3 py-2 rounded-md text-xs sm:text-sm transition-colors cursor-pointer text-center"
        >
            {{ $isOwner ? '2. Panduan Karyawan' : '1. Panduan Karyawan' }}
        </button>

        <button
            type="button"
            @click="activeSection = 'latihan'"
            :class="activeSection === 'latihan' ? 'bg-brand-primary text-text-inverse font-bold' : 'bg-surface text-text-secondary hover:bg-surface-muted hover:text-text-primary font-semibold'"
            class="min-h-[44px] px-3 py-2 rounded-md text-xs sm:text-sm transition-colors cursor-pointer text-center"
        >
            {{ $isOwner ? '3. Latihan Praktik Interaktif' : '2. Latihan Praktik Interaktif' }}
        </button>

        <button
            type="button"
            @click="activeSection = 'kamus'"
            :class="activeSection === 'kamus' ? 'bg-brand-primary text-text-inverse font-bold' : 'bg-surface text-text-secondary hover:bg-surface-muted hover:text-text-primary font-semibold'"
            class="min-h-[44px] px-3 py-2 rounded-md text-xs sm:text-sm transition-colors cursor-pointer text-center"
        >
            {{ $isOwner ? '4. Tanya Jawab & Kamus' : '3. Tanya Jawab & Kamus' }}
        </button>
    </div>

    {{-- ================================================================= --}}
    {{-- TAB A: PANDUAN KHUSUS OWNER                                       --}}
    {{-- ================================================================= --}}
    @if($isOwner)
        <div x-show="activeSection === 'owner'" class="space-y-6">
            <!-- Peta Siklus Kerja Owner -->
            <div class="rounded-lg border border-border-default bg-surface-raised p-4 sm:p-6 space-y-4">
                <div class="border-b border-border-subtle pb-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-brand-primary">Peta Kerja Pimpinan Klinik</span>
                    <h2 class="text-base sm:text-lg font-bold text-text-primary mt-0.5">
                        Kapan Owner Harus Membuka Menu yang Mana?
                    </h2>
                    <p class="text-xs sm:text-sm text-text-secondary mt-0.5">
                        Seluruh pekerjaan Owner dibagi menjadi dua waktu saja: <strong>1 kali di awal tahun</strong> untuk menyiapkan target, dan <strong>tiap akhir triwulan (3 bulan sekali)</strong> untuk menyetujui laporan serta mencairkan bonus. Selain itu, tersedia menu cepat <strong>Isi KPI Dokter (U1)</strong> dan <strong>Akun Karyawan KPI</strong> langsung di bilah menu kiri.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div class="rounded-md border border-brand-primary/25 bg-brand-primary/5 p-3.5 space-y-1">
                        <span class="font-bold text-brand-primary block">Menu Cepat: Isi KPI Dokter (U1)</span>
                        <p class="text-text-secondary">Gunakan menu <strong>Isi KPI Dokter (U1)</strong> di sidebar kiri atau kartu pertama di Pusat Kendali untuk langsung mengisi omzet dan capaian Layanan Medis Dokter (otomatis berstatus disetujui).</p>
                    </div>
                    <div class="rounded-md border border-brand-primary/25 bg-brand-primary/5 p-3.5 space-y-1">
                        <span class="font-bold text-brand-primary block">Menu Cepat: Akun Karyawan KPI</span>
                        <p class="text-text-secondary">Gunakan menu <strong>Akun Karyawan KPI</strong> di sidebar kiri untuk menambah akun staf baru, memindahkan unit kerja, mengatur kualifikasi Beautician, serta mengubah plafon &amp; poin jabatan.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <!-- Jalur 1: Awal Tahun -->
                    <div class="rounded-md border border-border-default bg-surface p-4 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2.5 py-0.5 rounded-sm bg-brand-primary/10 text-brand-primary text-xs font-bold">
                                A. PERSIAPAN AWAL TAHUN (1x SETAHUN)
                            </span>
                            <span class="text-xs text-text-muted">Menu: Pengaturan &amp; Target</span>
                        </div>
                        <div class="space-y-2 text-xs">
                            <div class="flex items-start gap-2.5 p-2.5 rounded-md bg-surface-raised border border-border-subtle">
                                <span class="h-5 w-5 rounded-sm bg-brand-primary text-text-inverse font-mono font-bold flex items-center justify-center shrink-0">1</span>
                                <div>
                                    <p class="font-bold text-text-primary">Tahun &amp; Target Utama</p>
                                    <p class="text-text-secondary">Buat tahun baru atau salin dari tahun lalu, isi target omzet dan kunjungan dalam Rupiah penuh.</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-2.5 p-2.5 rounded-md bg-surface-raised border border-border-subtle">
                                <span class="h-5 w-5 rounded-sm bg-brand-primary text-text-inverse font-mono font-bold flex items-center justify-center shrink-0">2</span>
                                <div>
                                    <p class="font-bold text-text-primary">Staf, Unit &amp; Plafon Jabatan</p>
                                    <p class="text-text-secondary">Daftarkan akun staf ke unit U1–U6, pilih kualifikasi Beautician, lalu atur plafon rupiah &amp; poin jabatan.</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-2.5 p-2.5 rounded-md bg-surface-raised border border-border-subtle">
                                <span class="h-5 w-5 rounded-sm bg-brand-primary text-text-inverse font-mono font-bold flex items-center justify-center shrink-0">3</span>
                                <div>
                                    <p class="font-bold text-text-primary">Indikator &amp; Porsi Target</p>
                                    <p class="text-text-secondary">Pastikan total bobot tiap lembar pas <strong>100%</strong> dan cek pembagian porsi unit klinik.</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-2.5 p-2.5 rounded-md bg-surface-raised border border-border-subtle">
                                <span class="h-5 w-5 rounded-sm bg-brand-primary text-text-inverse font-mono font-bold flex items-center justify-center shrink-0">4</span>
                                <div>
                                    <p class="font-bold text-text-primary">Aturan Nilai &amp; Dokumen PDF</p>
                                    <p class="text-text-secondary">Cek batas predikat (100% / 85% / 70%) dan nama penandatangan pada cetakan PDF resmi.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Jalur 2: Akhir Triwulan -->
                    <div class="rounded-md border border-border-default bg-surface p-4 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2.5 py-0.5 rounded-sm bg-brand-accent text-brand-primary text-xs font-bold">
                                B. EVALUASI AKHIR TRIWULAN (4x SETAHUN)
                            </span>
                            <span class="text-xs text-text-muted">Menu: Pusat Kendali → Evaluasi → Rapor</span>
                        </div>
                        <div class="space-y-2 text-xs">
                            <div class="flex items-start gap-2.5 p-2.5 rounded-md bg-surface-raised border border-border-subtle">
                                <span class="h-5 w-5 rounded-sm bg-brand-primary text-text-inverse font-mono font-bold flex items-center justify-center shrink-0">1</span>
                                <div>
                                    <p class="font-bold text-text-primary">Cek Pusat Kendali KPI</p>
                                    <p class="text-text-secondary">Lihat omzet klinik berjalan, berapa unit yang sudah setor, dan berapa antrean yang menunggu persetujuan.</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-2.5 p-2.5 rounded-md bg-surface-raised border border-border-subtle">
                                <span class="h-5 w-5 rounded-sm bg-brand-primary text-text-inverse font-mono font-bold flex items-center justify-center shrink-0">2</span>
                                <div>
                                    <p class="font-bold text-text-primary">Persetujuan Staf (Evaluasi Triwulan)</p>
                                    <p class="text-text-secondary">Periksa kiriman kepala unit &amp; Beautician. Klik <strong>Setujui</strong>, <strong>Ubah</strong> (koreksi langsung), atau <strong>Tolak</strong> (minta revisi).</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-2.5 p-2.5 rounded-md bg-surface-raised border border-border-subtle">
                                <span class="h-5 w-5 rounded-sm bg-brand-primary text-text-inverse font-mono font-bold flex items-center justify-center shrink-0">3</span>
                                <div>
                                    <p class="font-bold text-text-primary">Isi Cepat Indikator Klinik Owner</p>
                                    <p class="text-text-secondary">Isi indikator level Pimpinan dalam 1 halaman sekaligus (tanpa buka-tutup banyak popup), lalu klik <strong>Simpan Semua</strong>.</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-2.5 p-2.5 rounded-md bg-surface-raised border border-border-subtle">
                                <span class="h-5 w-5 rounded-sm bg-brand-primary text-text-inverse font-mono font-bold flex items-center justify-center shrink-0">4</span>
                                <div>
                                    <p class="font-bold text-text-primary">Rapor, Bonus Tim, &amp; Kunci Periode</p>
                                    <p class="text-text-secondary">Cek peringkat unit &amp; simulasi tunjangan/bonus, cetak PDF, lalu kunci periode jika nilai sudah final.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Gambaran Layar Owner: Persetujuan Staf & Isi Cepat Klinik -->
            <div class="rounded-lg border border-border-default bg-surface-raised p-4 sm:p-6 space-y-5">
                <div class="border-b border-border-subtle pb-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-brand-primary">Contoh Tampilan Layar Owner</span>
                    <h2 class="text-base sm:text-lg font-bold text-text-primary mt-0.5">
                        Cara Memeriksa Setoran Staf &amp; Mengisi Indikator Klinik
                    </h2>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    <!-- Mockup 1: Persetujuan Staf -->
                    <div class="rounded-md border border-border-default bg-surface p-4 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-sm font-bold text-text-primary">1. Arti Tombol di Persetujuan Staf</h3>
                            <span class="px-2 py-0.5 rounded-sm bg-warning-subtle text-warning border border-warning/30 text-xs font-semibold">Tab Persetujuan</span>
                        </div>
                        <p class="text-xs text-text-secondary">
                            Setiap angka yang dikirim staf akan masuk ke daftar antrean. Anda bisa menyetujui semua sekaligus per unit atau periksa satu baris per satu baris:
                        </p>

                        <!-- Visual Mock Row -->
                        <div class="rounded-md border border-border-default bg-surface-raised p-3 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border-subtle pb-2">
                                <div>
                                    <span class="text-xs font-bold text-text-primary">#3 Konversi Konsultasi ke Tindakan</span>
                                <div class="space-y-1">
                                    <span class="text-xs font-bold text-text-primary block">#3 Konversi Konsultasi ke Tindakan</span>
                                    <p class="text-xs text-text-muted">Target: 80% • Diajukan: <strong class="text-brand-primary font-mono">85%</strong> (Capaian 106,3%)</p>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-sm border border-brand-primary/30 bg-brand-primary/5 text-xs font-semibold text-brand-primary">
                                        Lihat Bukti &nearr;
                                    </span>
                                </div>
                                <span class="px-2 py-0.5 rounded-sm bg-brand-primary/10 text-brand-primary text-xs font-semibold">Unit U1</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md bg-success-subtle text-success border border-success/30 text-xs font-bold">
                                    Setujui
                                </span>
                                <span class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md bg-brand-primary/10 text-brand-primary border border-brand-primary/30 text-xs font-bold">
                                    Ubah
                                </span>
                                <span class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-md bg-danger-subtle text-danger border border-danger/30 text-xs font-bold">
                                    Tolak
                                </span>
                            </div>
                        </div>

                        <ul class="space-y-1.5 text-xs text-text-secondary">
                            <li><strong class="text-brand-primary">Lihat Bukti &nearr;:</strong> Buka link Google Drive / dokumen pendukung dari staf dalam 1 klik untuk mencocokkan angka.</li>
                            <li><strong class="text-success">Setujui:</strong> Angka sudah benar dan langsung masuk perhitungan skor resmi.</li>
                            <li><strong class="text-brand-primary">Ubah:</strong> Owner langsung mengganti angka yang keliru sambil memberi catatan, lalu otomatis terverifikasi.</li>
                            <li><strong class="text-brand-primary">Ubah:</strong> Owner langsung mengganti angka yang keliru sambil memberi catatan, lalu otomatis terverifikasi (link bukti staf tetap tersimpan).</li>
                            <li><strong class="text-danger">Tolak:</strong> Mengembalikan indikator ke staf dengan alasan perbaikan agar staf menginput ulang.</li>
                        </ul>
                    </div>

                    <!-- Mockup 2: Isi Cepat Indikator Klinik -->
                    <div class="rounded-md border border-border-default bg-surface p-4 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-sm font-bold text-text-primary">2. Isi Cepat Indikator Level Klinik</h3>
                            <span class="px-2 py-0.5 rounded-sm bg-success-subtle text-success border border-success/30 text-xs font-semibold">Mode Inline</span>
                        </div>
                        <p class="text-xs text-text-secondary">
                            Sebagian indikator klinik terjumlah otomatis dari laporan unit kerja. Sisanya diisi Owner sekaligus pada satu halaman ini:
                        </p>

                        <!-- Visual Mock Card -->
                        <div class="rounded-md border border-border-default bg-surface-raised p-3 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-text-primary">#12 Jumlah Kunjungan Pasien Klinik</span>
                                <span class="text-xs text-text-muted">Target: 1.500 Kunjungan</span>
                            </div>
                            <div class="rounded-md border border-border-control bg-surface px-3 py-2 flex items-center justify-between">
                                <span class="text-xs font-mono font-bold text-text-primary">1.560</span>
                                <span class="text-xs text-text-muted">Kunjungan</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2 py-1 rounded-md border border-brand-primary/30 bg-brand-primary/5 text-xs font-semibold text-brand-primary">
                                    Data Sistem: 1.560 Kunjungan
                                </span>
                                <span class="px-2 py-1 rounded-md border border-border-default bg-surface text-xs font-semibold text-text-secondary">
                                    Bantu Hitung
                                </span>
                            </div>
                        </div>

                        <p class="text-xs text-text-secondary">
                            Gunakan filter <strong class="text-text-primary">Belum Diisi Owner</strong> agar fokus pada baris yang masih kosong saja, lalu tekan <strong class="text-text-primary">Simpan Semua Indikator Klinik</strong> di bagian bawah layar.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Aturan Bonus Tim, Penyesuaian Khusus & Cetak PDF -->
            <div class="rounded-lg border border-border-default bg-surface-raised p-4 sm:p-6 space-y-4">
                <div class="border-b border-border-subtle pb-3">
                    <span class="text-xs font-bold uppercase tracking-wider text-brand-primary">Langkah Terakhir Triwulan</span>
                    <h2 class="text-base sm:text-lg font-bold text-text-primary mt-0.5">
                        Menentukan Bonus Tim, Mengunci Periode, &amp; Cetak Laporan Resmi
                    </h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    <div class="rounded-md border border-success/30 bg-success-subtle p-4 space-y-1">
                        <span class="text-xs font-bold text-success block">1. Bonus Cair Penuh (100%)</span>
                        <p class="text-xs text-text-primary">Omzet klinik tercapai DAN seluruh 6 unit kerja memenuhi skor minimal (standar <strong>100%</strong>).</p>
                    </div>
                    <div class="rounded-md border border-warning/30 bg-warning-subtle p-4 space-y-1">
                        <span class="text-xs font-bold text-warning block">2. Bonus Cair Sebagian (50%)</span>
                        <p class="text-xs text-text-primary">Omzet klinik tercapai, tetapi ada salah satu unit kerja yang nilainya di bawah batas minimal.</p>
                    </div>
                    <div class="rounded-md border border-danger/30 bg-danger-subtle p-4 space-y-1">
                        <span class="text-xs font-bold text-danger block">3. Bonus Tim Tidak Cair</span>
                        <p class="text-xs text-text-primary">Omzet klinik triwulan belum mencapai target. <em>Catatan: Tunjangan kinerja individu tetap cair sesuai predikat.</em></p>
                    </div>
                </div>

                <div class="rounded-md border border-border-default bg-surface p-4 space-y-2 text-xs text-text-secondary">
                    <p class="font-bold text-text-primary">Cara Mengubah Simulasi Menjadi Hasil Resmi:</p>
                    <p>
                        Selama triwulan masih berstatus <em>Berjalan</em>, angka di halaman Reward bersifat simulasi. Jika seluruh data sudah beres, buka <strong>Pengaturan &amp; Target → Tahun &amp; Target Utama</strong> lalu klik tombol hijau <strong>Tetapkan &amp; Kunci Periode</strong> agar slip reward seluruh karyawan berubah menjadi resmi dan siap dicetak.
                    </p>
                </div>
            </div>
        </div>
    @endif

    {{-- ================================================================= --}}
    {{-- TAB B: PANDUAN KARYAWAN (VISUAL & MUDAH DIPAHAMI AWAM)            --}}
    {{-- ================================================================= --}}
    <div x-show="activeSection === 'karyawan'" class="space-y-6">
        <!-- Alur 3 Langkah Karyawan -->
        <div class="rounded-lg border border-border-default bg-surface-raised p-4 sm:p-6 space-y-4">
            <div class="border-b border-border-subtle pb-3">
                <span class="text-xs font-bold uppercase tracking-wider text-brand-primary">Alur Kerja Staf &amp; Kepala Unit</span>
                <h2 class="text-base sm:text-lg font-bold text-text-primary mt-0.5">
                    Cukup 3 Langkah Setiap Triwulan
                </h2>
                <p class="text-xs sm:text-sm text-text-secondary mt-0.5">
                    Anda tidak perlu pusing menghitung rumus. Cukup masukkan angka kerja sehari-hari, biarkan sistem yang menghitung nilainya.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3.5">
                <div class="rounded-md border border-border-default bg-surface p-4 space-y-2">
                    <div class="flex items-center gap-2">
                        <span class="h-6 w-6 rounded-sm bg-brand-primary text-text-inverse font-mono text-xs font-bold flex items-center justify-center shrink-0">1</span>
                        <h3 class="text-sm font-bold text-text-primary">Cek Ringkasan Saya</h3>
                    </div>
                    <p class="text-xs text-text-secondary leading-relaxed">
                        Lihat nilai Anda sekarang, jumlah indikator yang masih kosong, serta kotak peringatan merah jika ada isian yang diminta perbaiki oleh Owner.
                    </p>
                </div>

                <div class="rounded-md border border-border-default bg-surface p-4 space-y-2">
                    <div class="flex items-center gap-2">
                        <span class="h-6 w-6 rounded-sm bg-brand-primary text-text-inverse font-mono text-xs font-bold flex items-center justify-center shrink-0">2</span>
                        <h3 class="text-sm font-bold text-text-primary">Isi KPI Triwulan Ini</h3>
                    </div>
                    <p class="text-xs text-text-secondary leading-relaxed">
                        Isi omzet 3 bulan (untuk U1, U3, U4), lalu isi angka indikator lainnya memakai <strong>Data Sistem</strong> atau <strong>Bantu Hitung</strong>. Akhiri dengan klik <strong>Simpan &amp; Kirim ke Owner</strong>.
                    </p>
                </div>

                <div class="rounded-md border border-border-default bg-surface p-4 space-y-2">
                    <div class="flex items-center gap-2">
                        <span class="h-6 w-6 rounded-sm bg-brand-primary text-text-inverse font-mono text-xs font-bold flex items-center justify-center shrink-0">3</span>
                        <h3 class="text-sm font-bold text-text-primary">Pantau Tunjangan &amp; Slip</h3>
                    </div>
                    <p class="text-xs text-text-secondary leading-relaxed">
                        Buka menu <strong>Tunjangan &amp; Slip</strong> untuk melihat estimasi tunjangan kinerja dan bagian bonus tim Anda, lalu unduh slip PDF bila sudah resmi.
                    </p>
                </div>
            </div>
        </div>

        <!-- Langkah 1: Omzet Bulanan (Untuk Unit U1, U3, U4) -->
        <div class="rounded-lg border border-border-default bg-surface-raised p-4 sm:p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-border-subtle pb-3">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-brand-primary">Khusus Kepala Unit Layanan Medis, Front Office, &amp; Marketing</span>
                    <h2 class="text-base sm:text-lg font-bold text-text-primary mt-0.5">
                        Cara Mengisi Omzet 3 Bulan Langsung di Halaman Isi KPI
                    </h2>
                </div>
                <span class="px-2.5 py-1 rounded-sm bg-success-subtle text-success border border-success/30 text-xs font-semibold shrink-0">
                    Tidak Perlu Ketik Ulang
                </span>
            </div>

            <!-- Visual Annotated Mockup -->
            <div class="rounded-md border border-border-default bg-surface p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2 py-0.5 rounded-sm bg-brand-accent text-brand-primary text-xs font-bold">LANGKAH 1 — OMZET BULANAN</span>
                        <span class="text-xs font-semibold text-success">Otomatis mengisi indikator pendapatan di bawah</span>
                    </div>
                    <span class="text-xs font-mono text-text-secondary">Contoh: TW 1 (Jan–Mar)</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="rounded-md border border-border-default bg-surface-raised p-3">
                        <span class="text-xs font-semibold text-text-secondary block mb-1">Bulan Januari</span>
                        <div class="rounded-md border border-border-control bg-surface px-3 py-2 text-xs font-mono font-bold text-text-primary">
                            Rp 28.000.000
                        </div>
                    </div>
                    <div class="rounded-md border border-border-default bg-surface-raised p-3">
                        <span class="text-xs font-semibold text-text-secondary block mb-1">Bulan Februari</span>
                        <div class="rounded-md border border-border-control bg-surface px-3 py-2 text-xs font-mono font-bold text-text-primary">
                            Rp 27.500.000
                        </div>
                    </div>
                    <div class="rounded-md border border-border-default bg-surface-raised p-3">
                        <span class="text-xs font-semibold text-text-secondary block mb-1">Bulan Maret</span>
                        <div class="rounded-md border border-border-control bg-surface px-3 py-2 text-xs font-mono font-bold text-text-primary">
                            Rp 27.500.000
                        </div>
                    </div>
                </div>

                <div class="rounded-md border border-success/30 bg-success-subtle p-3 text-xs text-text-primary">
                    <strong>Hasil Otomatis:</strong> Setelah Anda menekan <strong>Simpan Omzet &amp; Perbarui Indikator Pendapatan</strong>, kotak pendapatan di kartu indikator bawah akan otomatis terisi <strong>Rp 83.000.000</strong>. (Untuk Terapis Beautician, indikator pendapatan diisi langsung sesuai catatan pribadi Anda atau arahan unit).
                </div>
            </div>
        </div>

        <!-- Langkah 2: Aturan Ketik Angka (Benar vs Salah) -->
        <div class="rounded-lg border border-border-default bg-surface-raised p-4 sm:p-6 space-y-4">
            <div class="border-b border-border-subtle pb-3">
                <span class="text-xs font-bold uppercase tracking-wider text-brand-primary">Aturan Dasar Pengisian</span>
                <h2 class="text-base sm:text-lg font-bold text-text-primary mt-0.5">
                    Cara Ketik Angka yang Benar (Anti Salah Satuan)
                </h2>
                <p class="text-xs sm:text-sm text-text-secondary mt-0.5">
                    Ketik angka apa adanya seperti berbicara sehari-hari. Jangan diubah ke angka desimal Excel lagi.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <!-- Contoh 1: Rupiah -->
                <div class="rounded-md border border-border-default bg-surface p-4 space-y-3">
                    <h3 class="text-sm font-bold text-text-primary">1. Jika Target Berbentuk Rupiah</h3>
                    <div class="rounded-md border border-success/30 bg-success-subtle p-3 space-y-1">
                        <span class="text-xs font-bold text-success block">BENAR — Ketik Rupiah Penuh</span>
                        <div class="rounded bg-surface-raised border border-success/40 px-2.5 py-1.5 font-mono text-sm font-bold text-text-primary">
                            Rp 83.000.000
                        </div>
                        <span class="text-xs text-success block">Muncul tulisan biru: Terbaca: 83 Juta Rupiah</span>
                    </div>
                    <div class="rounded-md border border-danger/30 bg-danger-subtle p-3 space-y-1">
                        <span class="text-xs font-bold text-danger block">SALAH — Jangan Singkat Jadi 83</span>
                        <div class="rounded bg-surface-raised border border-danger/40 px-2.5 py-1.5 font-mono text-sm font-bold text-danger">
                            Rp 83
                        </div>
                        <span class="text-xs text-danger block">Sistem akan membacanya delapan puluh tiga rupiah!</span>
                    </div>
                </div>

                <!-- Contoh 2: Persen -->
                <div class="rounded-md border border-border-default bg-surface p-4 space-y-3">
                    <h3 class="text-sm font-bold text-text-primary">2. Jika Target Berbentuk Persen (%)</h3>
                    <div class="rounded-md border border-success/30 bg-success-subtle p-3 space-y-1">
                        <span class="text-xs font-bold text-success block">BENAR — Ketik Angka Persen Biasa</span>
                        <div class="rounded bg-surface-raised border border-success/40 px-2.5 py-1.5 font-mono text-sm font-bold text-text-primary">
                            85 %
                        </div>
                        <span class="text-xs text-success block">Ketik 85 untuk 85%, ketik 92,5 untuk 92,5%</span>
                    </div>
                    <div class="rounded-md border border-danger/30 bg-danger-subtle p-3 space-y-1">
                        <span class="text-xs font-bold text-danger block">SALAH — Jangan Pakai Desimal 0,85</span>
                        <div class="rounded bg-surface-raised border border-danger/40 px-2.5 py-1.5 font-mono text-sm font-bold text-danger">
                            0,85 %
                        </div>
                        <span class="text-xs text-danger block">Itu berarti kurang dari 1% (bukan 85%).</span>
                    </div>
                </div>

                <!-- Contoh 3: Makin Kecil Makin Bagus -->
                <div class="rounded-md border border-border-default bg-surface p-4 space-y-3">
                    <h3 class="text-sm font-bold text-text-primary">3. Indikator "Makin Kecil Makin Bagus"</h3>
                    <p class="text-xs text-text-secondary">
                        Berlaku untuk hal negatif seperti <strong>Jumlah Komplain</strong>, <strong>Insiden KTD</strong>, atau <strong>Pasien Batal</strong>.
                    </p>
                    <div class="rounded-md border border-success/30 bg-success-subtle p-3 space-y-1">
                        <span class="text-xs font-bold text-success block">Target: 0 Kasus → Anda isi 0</span>
                        <span class="text-xs text-text-primary block">Nilai langsung <strong>100% (Target Tercapai)</strong> karena tidak ada kejadian buruk.</span>
                    </div>
                    <div class="rounded-md border border-warning/30 bg-warning-subtle p-3 space-y-1">
                        <span class="text-xs font-bold text-warning block">Waktu Tunggu Maksimal 15 Menit</span>
                        <span class="text-xs text-text-primary block">Jika terisi <strong>12 Menit</strong>, nilainya lebih baik daripada <strong>20 Menit</strong>.</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Langkah 3: Pakai Data Sistem & Bantu Hitung Otomatis -->
        <div class="rounded-lg border border-border-default bg-surface-raised p-4 sm:p-6 space-y-4">
            <div class="border-b border-border-subtle pb-3">
                <span class="text-xs font-bold uppercase tracking-wider text-brand-primary">Alat Bantu Di Dalam Formulir</span>
                <h2 class="text-base sm:text-lg font-bold text-text-primary mt-0.5">
                    Cara Pakai "Data Sistem" &amp; "Bantu Hitung Otomatis"
                </h2>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <!-- Fitur 1: Data Sistem -->
                <div class="rounded-md border border-border-default bg-surface p-4 space-y-3">
                    <h3 class="text-sm font-bold text-text-primary">A. Tombol "Pakai Data Sistem" (1 Klik Isi)</h3>
                    <p class="text-xs text-text-secondary">
                        Untuk indikator yang datanya sudah tercatat di kasir POS atau sistem booking klinik (seperti jumlah kunjungan atau pasien baru), akan muncul tombol biru di bawah kotak input:
                    </p>
                    <div class="rounded-md border border-border-default bg-surface-raised p-3 space-y-2">
                        <div class="rounded-md border border-border-control bg-surface px-3 py-2 text-xs font-mono font-bold text-text-primary">
                            145 <span class="font-sans font-normal text-text-muted">(otomatis terisi setelah diklik)</span>
                        </div>
                        <span class="inline-flex items-center px-3 py-1.5 rounded-md border border-brand-primary/30 bg-brand-primary/5 text-xs font-semibold text-brand-primary">
                            Pakai Data Sistem: 145 Pasien Baru
                        </span>
                    </div>
                    <p class="text-xs text-text-muted">Anda tetap bebas menyesuaikan angka tersebut jika ada catatan tambahan di luar sistem.</p>
                </div>

                <!-- Fitur 2: Bantu Hitung -->
                <div class="rounded-md border border-border-default bg-surface p-4 space-y-3">
                    <h3 class="text-sm font-bold text-text-primary">B. Tombol "Bantu Hitung Otomatis" (Tanpa Kalkulator)</h3>
                    <p class="text-xs text-text-secondary">
                        Untuk angka berbentuk persentase (misalnya konversi tawaran add-on), cukup klik <strong>Bantu Hitung Otomatis</strong> lalu jawab dua pertanyaan mudah:
                    </p>
                    <div class="rounded-md border border-border-default bg-surface-raised p-3 space-y-2.5">
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div>
                                <span class="text-text-secondary block mb-1">1. Pasien jadi ambil add-on</span>
                                <div class="rounded border border-border-control bg-surface px-2.5 py-1.5 font-mono font-bold text-text-primary">14</div>
                            </div>
                            <div>
                                <span class="text-text-secondary block mb-1">2. Total pasien ditawari</span>
                                <div class="rounded border border-border-control bg-surface px-2.5 py-1.5 font-mono font-bold text-text-primary">40</div>
                            </div>
                        </div>
                        <div class="rounded bg-success-subtle border border-success/30 px-3 py-2 text-xs text-success font-semibold">
                            Otomatis terhitung: 14 ÷ 40 = <strong>35%</strong> (Target 25% → Target Tercapai!)
                        </div>
                    </div>
                </div>
            </div>

            <!-- Fitur 3: Link Bukti Pendukung Opsional -->
            <div class="rounded-md border border-border-default bg-surface p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-text-primary">C. Kolom "Link Bukti Pendukung (Opsional)" untuk Karyawan &amp; Dokter</h3>
                    <span class="px-2 py-0.5 rounded-sm bg-brand-primary/10 text-brand-primary text-xs font-semibold">Opsional</span>
                </div>
                <p class="text-xs text-text-secondary">
                    Jika memiliki bukti rekap foto, Google Sheets, atau berkas di Google Drive, tempel link-nya di bawah angka indikator (termasuk pada indikator omzet otomatis). Bila indikator belum membutuhkan link eksternal, kolom boleh dikosongkan.
                </p>
                <div class="rounded-md border border-border-default bg-surface-raised p-3 flex flex-col sm:flex-row sm:items-center gap-2">
                    <div class="flex-1 rounded-md border border-border-default bg-surface px-3 py-2 text-xs text-text-primary truncate">
                        https://drive.google.com/file/d/contoh-bukti-rekap-tw1/view
                    </div>
                    <span class="inline-flex items-center justify-center px-3 py-2 rounded-md border border-brand-primary/30 bg-brand-primary/5 text-xs font-semibold text-brand-primary shrink-0">
                        Buka Link &nearr;
                    </span>
                </div>
            </div>
        </div>

        <!-- Langkah 4 & 5: Status & Cara Hitung Tunjangan -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Arti 5 Status + Tombol Simpan -->
            <div class="rounded-lg border border-border-default bg-surface-raised p-4 sm:p-6 space-y-4">
                <div class="border-b border-border-subtle pb-3">
                    <h2 class="text-base font-bold text-text-primary">Arti Warna Status &amp; Tombol Pengiriman</h2>
                    <p class="text-xs text-text-secondary mt-0.5">Perbedaan antara menyimpan sementara dengan mengirim ke Owner.</p>
                </div>

                <div class="space-y-2 text-xs">
                    <div class="flex items-center justify-between gap-3 p-2.5 rounded-md border border-border-default bg-surface">
                        <span class="px-2 py-0.5 rounded-sm bg-surface-muted text-text-muted border border-border-default font-medium shrink-0">Belum Diisi</span>
                        <span class="text-text-secondary text-right">Kolom masih kosong. Pakai filter "Belum Diisi" untuk mencarinya.</span>
                    </div>
                    <div class="flex items-center justify-between gap-3 p-2.5 rounded-md border border-border-default bg-surface">
                        <span class="px-2 py-0.5 rounded-sm bg-warning-subtle text-warning border border-warning/30 font-semibold shrink-0">Tersimpan Sementara</span>
                        <span class="text-text-secondary text-right">Disimpan lewat tombol <strong>Simpan Sementara</strong>, masih bisa diubah kapan saja.</span>
                    </div>
                    <div class="flex items-center justify-between gap-3 p-2.5 rounded-md border border-border-default bg-surface">
                        <span class="px-2 py-0.5 rounded-sm bg-brand-primary/10 text-brand-primary border border-brand-primary/30 font-semibold shrink-0">Menunggu Persetujuan</span>
                        <span class="text-text-secondary text-right">Sudah terkirim lewat <strong>Simpan &amp; Kirim ke Owner</strong>, sedang dicek Owner.</span>
                    </div>
                    <div class="flex items-center justify-between gap-3 p-2.5 rounded-md border border-danger/30 bg-danger-subtle/30">
                        <span class="px-2 py-0.5 rounded-sm bg-danger-subtle text-danger border border-danger/30 font-semibold shrink-0">Perlu Diperbaiki</span>
                        <span class="text-text-primary text-right">Owner memberi catatan revisi. Buka kotak merahnya, ubah angka, lalu kirim lagi.</span>
                    </div>
                    <div class="flex items-center justify-between gap-3 p-2.5 rounded-md border border-border-default bg-surface">
                        <span class="px-2 py-0.5 rounded-sm bg-success-subtle text-success border border-success/30 font-semibold shrink-0">Disetujui Owner</span>
                        <span class="text-text-secondary text-right">Nilai sudah sah dan terkunci masuk rapor triwulan.</span>
                    </div>
                </div>
            </div>

            <!-- Cara Hitung Predikat & Reward -->
            <div class="rounded-lg border border-border-default bg-surface-raised p-4 sm:p-6 space-y-4">
                <div class="border-b border-border-subtle pb-3">
                    <h2 class="text-base font-bold text-text-primary">Cara Membaca Predikat &amp; Tunjangan Anda</h2>
                    <p class="text-xs text-text-secondary mt-0.5">Nilai total triwulan Anda menentukan berapa persen plafon tunjangan yang cair.</p>
                </div>

                <div class="grid grid-cols-2 gap-2.5 text-xs">
                    <div class="rounded-md border border-success/30 bg-success-subtle p-3">
                        <span class="font-bold text-success block">Sangat Baik (≥ 100%)</span>
                        <span class="text-text-primary">Dapat <strong>100%</strong> dari Plafon Tunjangan</span>
                    </div>
                    <div class="rounded-md border border-brand-primary/30 bg-brand-primary/10 p-3">
                        <span class="font-bold text-brand-primary block">Baik (85% – 99,9%)</span>
                        <span class="text-text-primary">Dapat <strong>75%</strong> dari Plafon Tunjangan</span>
                    </div>
                    <div class="rounded-md border border-warning/30 bg-warning-subtle p-3">
                        <span class="font-bold text-warning block">Cukup (70% – 84,9%)</span>
                        <span class="text-text-primary">Dapat <strong>50%</strong> dari Plafon Tunjangan</span>
                    </div>
                    <div class="rounded-md border border-danger/30 bg-danger-subtle p-3">
                        <span class="font-bold text-danger block">Kurang (&lt; 70%)</span>
                        <span class="text-text-primary">Tunjangan &amp; Bonus <strong>Rp 0 (Gugur)</strong></span>
                    </div>
                </div>

                <div class="rounded-md border border-border-default bg-surface p-3.5 text-xs text-text-secondary space-y-1">
                    <p><strong class="text-text-primary">1. Tunjangan Kinerja:</strong> Tetap dibayar sesuai predikat Anda meskipun omzet klinik tidak tercapai.</p>
                    <p><strong class="text-text-primary">2. Bagian Bonus Tim:</strong> Tambahan bonus yang baru cair apabila omzet klinik memenuhi target triwulan (berbagi rata sesuai poin jabatan × capaian kinerja).</p>
                </div>
            </div>
        </div>
    </div>

    {{-- ================================================================= --}}
    {{-- TAB C: LATIHAN PRAKTIK INTERAKTIF (AMAN, TIDAK UBAH DATA ASLI)    --}}
    {{-- ================================================================= --}}
    <div x-show="activeSection === 'latihan'" x-cloak class="space-y-6">
        <div class="rounded-md border border-brand-primary/30 bg-brand-primary/5 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-sm sm:text-base font-bold text-brand-primary">
                    Ruang Latihan Aman (Tidak Mengubah Data Asli Klinik)
                </h2>
                <p class="text-xs text-text-secondary mt-0.5">
                    Silakan coba ketik angka sepuasnya pada 4 latihan di bawah ini agar terbiasa sebelum mengisi lembar KPI yang sebenarnya.
                </p>
            </div>
            <span class="px-2.5 py-1 rounded-sm bg-surface-raised border border-border-default text-xs font-semibold text-text-primary shrink-0">
                Simulasi Latihan
            </span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Latihan 1: Ketik Rupiah Penuh -->
            <div class="rounded-lg border border-border-default bg-surface-raised p-4 sm:p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-text-primary">Latihan 1: Ketik Nominal Rupiah Penuh</h3>
                    <span class="text-xs font-mono text-text-secondary">Contoh Target: Rp 80.000.000</span>
                </div>
                <p class="text-xs text-text-secondary">
                    Coba ketik angka omzet misalnya <strong>82500000</strong> — titik ribuan akan muncul otomatis dan sistem membacakan nilainya.
                </p>

                <div class="relative">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-text-muted">Rp</span>
                    <input
                        type="text"
                        inputmode="numeric"
                        :value="demoRp"
                        @input="formatDemoRp($event)"
                        placeholder="Ketik misal 82500000"
                        class="w-full min-h-[44px] pl-10 pr-3 rounded-md border border-border-control bg-surface text-base sm:text-sm font-mono font-bold text-text-primary tabular-nums focus:border-brand-primary focus:outline-none"
                    >
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="font-mono font-semibold text-brand-primary" x-text="demoRpRead() || 'Ketik angka untuk melihat pembacaan'"></span>
                    <template x-if="demoRpPct() !== null">
                        <span
                            class="px-2 py-0.5 rounded-sm font-semibold border"
                            :class="demoRpPct() >= 100 ? 'bg-success-subtle text-success border-success/30' : 'bg-warning-subtle text-warning border-warning/30'"
                            x-text="'Capaian: ' + demoRpPct().toLocaleString('id-ID') + '%'"
                        ></span>
                    </template>
                </div>
            </div>

            <!-- Latihan 2: Anti-Salah Ketik Desimal Persen -->
            <div class="rounded-lg border border-border-default bg-surface-raised p-4 sm:p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-text-primary">Latihan 2: Ketik Persen (Uji Peringatan Desimal)</h3>
                    <span class="text-xs font-mono text-text-secondary">Contoh Target: 85%</span>
                </div>
                <p class="text-xs text-text-secondary">
                    Saat ini terisi <strong>0,85</strong> (kebiasaan Excel lama). Coba lihat peringatan yang muncul, lalu ganti menjadi <strong>90</strong>.
                </p>

                <div class="relative">
                    <input
                        type="text"
                        inputmode="decimal"
                        x-model="demoPctInput"
                        placeholder="Ketik angka 0-100..."
                        class="w-full min-h-[44px] pl-3.5 pr-12 rounded-md border border-border-control bg-surface text-base sm:text-sm font-mono font-bold text-text-primary tabular-nums focus:border-brand-primary focus:outline-none"
                    >
                    <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-text-muted">%</span>
                </div>

                <div x-show="demoPctIsDecimalTrap()" class="rounded-md border border-warning/30 bg-warning-subtle p-2.5 text-xs text-warning font-semibold">
                    Tips: Ketik angka persen langsung (misal ketik <strong>85</strong> untuk 85%, bukan 0,85).
                </div>
                <div x-show="!demoPctIsDecimalTrap() && demoPctVal() !== null" class="rounded-md border border-success/30 bg-success-subtle p-2.5 text-xs text-success font-semibold">
                    Penulisan sudah benar (<span x-text="demoPctVal() + '%'"></span>) — <span x-text="demoPctVal() >= 85 ? 'Target 85% Tercapai!' : 'Masih di bawah target 85%'"></span>
                </div>
            </div>

            <!-- Latihan 3: Kalkulator Bantu Hitung -->
            <div class="rounded-lg border border-border-default bg-surface-raised p-4 sm:p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-text-primary">Latihan 3: Coba Alat "Bantu Hitung Otomatis"</h3>
                    <span class="text-xs font-mono text-text-secondary">Contoh Target: 25%</span>
                </div>
                <p class="text-xs text-text-secondary">
                    Ubah angka pasien di bawah ini dan lihat bagaimana persentase dihitung secara otomatis tanpa kalkulator terpisah.
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-text-secondary mb-1">Pasien yang jadi ambil add-on</label>
                        <input
                            type="text"
                            inputmode="numeric"
                            x-model="calcAdded"
                            class="w-full min-h-[44px] px-3 rounded-md border border-border-control bg-surface text-base sm:text-sm font-mono font-bold text-text-primary"
                        >
                    </div>
                    <div>
                        <label class="block text-xs text-text-secondary mb-1">Total pasien yang ditawari</label>
                        <input
                            type="text"
                            inputmode="numeric"
                            x-model="calcOffered"
                            class="w-full min-h-[44px] px-3 rounded-md border border-border-control bg-surface text-base sm:text-sm font-mono font-bold text-text-primary"
                        >
                    </div>
                </div>

                <div class="rounded-md border border-border-default bg-surface p-3 flex items-center justify-between gap-2 text-xs">
                    <span class="text-text-secondary">Hasil Persentase Terisi Otomatis:</span>
                    <span class="font-mono text-sm font-bold text-brand-primary" x-text="calcResultPct() !== null ? calcResultPct().toLocaleString('id-ID') + '%' : '—'"></span>
                </div>
            </div>

            <!-- Latihan 4: Simulasi Predikat & Tunjangan -->
            <div class="rounded-lg border border-border-default bg-surface-raised p-4 sm:p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-text-primary">Latihan 4: Simulasi Skor → Tunjangan</h3>
                    <span class="text-xs font-mono text-text-secondary">Coba Ubah Nilai</span>
                </div>
                <p class="text-xs text-text-secondary">
                    Coba masukkan perkiraan skor triwulan (misal <strong>68</strong>, <strong>75</strong>, <strong>92</strong>, atau <strong>105</strong>) untuk melihat pengaruhnya ke tunjangan jabatan.
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-text-secondary mb-1">Skor Kinerja Triwulan (%)</label>
                        <input
                            type="text"
                            inputmode="decimal"
                            x-model="simScore"
                            class="w-full min-h-[44px] px-3 rounded-md border border-border-control bg-surface text-base sm:text-sm font-mono font-bold text-text-primary"
                        >
                    </div>
                    <div>
                        <label class="block text-xs text-text-secondary mb-1">Contoh Plafon Jabatan (Rp)</label>
                        <input
                            type="text"
                            inputmode="numeric"
                            x-model="simPlafon"
                            class="w-full min-h-[44px] px-3 rounded-md border border-border-control bg-surface text-base sm:text-sm font-mono font-bold text-text-primary"
                        >
                    </div>
                </div>

                <div class="rounded-md border border-border-default bg-surface p-3 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-text-secondary">Predikat:</span>
                        <span class="px-2 py-0.5 rounded-sm border text-xs font-bold" :class="simPredicate().badge" x-text="simPredicate().label"></span>
                    </div>
                    <div class="text-right">
                        <span class="text-xs text-text-muted block">Tunjangan Diterima (<span x-text="(simPredicate().factor * 100) + '%'"></span>)</span>
                        <span class="text-sm font-mono font-bold text-success tabular-nums" x-text="simAllowanceFormatted()"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ================================================================= --}}
    {{-- TAB D: TANYA JAWAB & KAMUS ISTILAH AWAM                           --}}
    {{-- ================================================================= --}}
    <div x-show="activeSection === 'kamus'" x-cloak class="space-y-6">
        <!-- Tanya Jawab -->
        <div class="rounded-lg border border-border-default bg-surface-raised p-4 sm:p-6 space-y-3">
            <h2 class="text-base sm:text-lg font-bold text-text-primary">Pertanyaan yang Paling Sering Ditanyakan</h2>

            @php
                $faqs = [
                    [
                        'id' => 1,
                        'q' => 'Saya sudah ketik angka baru, tapi belum yakin mau kirim sekarang. Bagaimana?',
                        'a' => 'Klik tombol "Simpan Sementara" di bagian bawah halaman Isi KPI Triwulan. Angka Anda tersimpan aman dan masih bisa diubah lagi kapan saja sebelum dikirim ke Owner.',
                    ],
                    [
                        'id' => 2,
                        'q' => 'Kenapa kotak pendapatan saya terkunci (tidak bisa diketik langsung)?',
                        'a' => 'Khusus unit Layanan Medis (U1), Front Office (U3), dan Marketing (U4), nilai pendapatan ditarik otomatis dari panel "LANGKAH 1 — OMZET BULANAN" di bagian atas halaman yang sama. Isi omzet per bulan di sana lalu simpan, maka kotak pendapatan akan terisi sendiri.',
                    ],
                    [
                        'id' => 3,
                        'q' => 'Bagaimana jika indikator yang terlanjur dikirim ternyata ada angka yang keliru?',
                        'a' => 'Anda dapat menghubungi Owner untuk klik tombol "Ubah" (koreksi langsung) atau "Tolak" agar indikator tersebut terbuka kembali untuk Anda perbaiki dan kirim ulang.',
                    ],
                    [
                        'id' => 4,
                        'q' => 'Apakah target triwulan 2, 3, dan 4 diisi khusus 3 bulan itu saja atau digabung dari Januari?',
                        'a' => 'Perhatikan keterangan kecil di tiap kartu indikator: jika tertulis "Akumulasi awal tahun s/d akhir TW ...", maka masukkan total gabungan sejak Januari. Jika tertulis "Khusus capaian di TW ... saja", masukkan hasil 3 bulan triwulan tersebut saja.',
                    ],
                    [
                        'id' => 5,
                        'q' => 'Apa bedanya Tunjangan Kinerja dan Bonus Tim?',
                        'a' => 'Tunjangan Kinerja adalah hak individu/unit sesuai predikat nilai Anda (tetap dibayar meski omzet klinik tidak tercapai, selama nilai minimal 70% / Cukup). Sedangkan Bonus Tim baru dibagikan apabila omzet klinik mencapai target.',
                    ],
                    [
                        'id' => 6,
                        'q' => 'Bagaimana cara melampirkan Link Bukti Pendukung (Opsional)?',
                        'a' => 'Simpan foto atau file rekap di Google Drive / Google Sheets, ubah izin bagikan menjadi "Siapa saja yang memiliki link dapat melihat", lalu salin dan tempel link tersebut ke kolom "Link Bukti Pendukung (Opsional)" di bawah angka indikator. Kolom ini bersifat opsional—bila indikator sudah tercatat otomatis di sistem klinik atau belum ada berkas link, Anda tetap bisa mengirim laporan.',
                    ],
                ];
            @endphp

            <div class="divide-y divide-border-default border border-border-default rounded-md overflow-hidden">
                @foreach($faqs as $faq)
                    <div class="bg-surface">
                        <button
                            type="button"
                            @click="openFaq = openFaq === {{ $faq['id'] }} ? null : {{ $faq['id'] }}"
                            class="w-full px-4 py-3.5 min-h-[48px] flex items-center justify-between gap-3 text-left hover:bg-surface-muted/50 transition-colors cursor-pointer"
                        >
                            <span class="text-xs sm:text-sm font-bold text-text-primary">{{ $faq['q'] }}</span>
                            <span class="text-xs font-mono font-bold text-brand-primary shrink-0" x-text="openFaq === {{ $faq['id'] }} ? '−' : '+'">+</span>
                        </button>
                        <div x-show="openFaq === {{ $faq['id'] }}" x-cloak class="px-4 pb-4 text-xs sm:text-sm text-text-secondary leading-relaxed border-t border-border-subtle pt-3 bg-surface-raised">
                            {{ $faq['a'] }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Kamus Bahasa Sederhana -->
        <div class="rounded-lg border border-border-default bg-surface-raised p-4 sm:p-6 space-y-3">
            <h2 class="text-base sm:text-lg font-bold text-text-primary">Kamus Istilah Sehari-hari di Modul KPI</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs">
                <div class="rounded-md border border-border-default bg-surface p-3.5 space-y-1">
                    <span class="font-bold text-brand-primary block">Porsi Nilai (Bobot)</span>
                    <p class="text-text-secondary">Seberapa besar pengaruh suatu indikator terhadap nilai akhir Anda. Total semua porsi dalam satu lembar selalu pas 100%.</p>
                </div>
                <div class="rounded-md border border-border-default bg-surface p-3.5 space-y-1">
                    <span class="font-bold text-brand-primary block">Akumulasi vs Per Triwulan</span>
                    <p class="text-text-secondary">Akumulasi = dihitung terus dari Januari sampai akhir triwulan dinilai. Per Triwulan = hanya menghitung 3 bulan pada triwulan itu saja.</p>
                </div>
                <div class="rounded-md border border-border-default bg-surface p-3.5 space-y-1">
                    <span class="font-bold text-brand-primary block">Saling Bantu (FO ↔ Marketing)</span>
                    <p class="text-text-secondary">Jika Front Office atau Marketing kurang di salah satu angka bersama (omzet/pasien baru) namun pasangannya melampaui target, sistem membantu mengangkat nilai lewat total gabungan.</p>
                </div>
                <div class="rounded-md border border-border-default bg-surface p-3.5 space-y-1">
                    <span class="font-bold text-brand-primary block">Plafon Tunjangan</span>
                    <p class="text-text-secondary">Nominal maksimal tunjangan jabatan per triwulan bila Anda memperoleh predikat Sangat Baik (nilai ≥ 100%).</p>
                </div>
                <div class="rounded-md border border-border-default bg-surface p-3.5 space-y-1">
                    <span class="font-bold text-brand-primary block">Poin Pembagi Bonus</span>
                    <p class="text-text-secondary">Angka porsi pembagi bonus tim berdasarkan poin dasar jabatan dikalikan nilai capaian kinerja Anda.</p>
                </div>
                <div class="rounded-md border border-border-default bg-surface p-3.5 space-y-1">
                    <span class="font-bold text-brand-primary block">Periode Terkunci (Ditetapkan)</span>
                    <p class="text-text-secondary">Status resmi yang dikunci Owner setelah seluruh data triwulan beres agar nominal tunjangan dan PDF slip menjadi sah.</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
