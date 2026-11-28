{{-- Tab 2: Peta Alur & Seluruh Halaman KPI --}}
<div x-data="{ selectedPage: '{{ request()->routeIs('kpi.kelola.*') ? 'verification' : 'dashboard' }}' }" class="space-y-5">

    {{-- Diagram Visual 7 Tahap Siklus KPI Klinik --}}
    <div class="rounded-lg border border-border-subtle bg-surface-muted/30 p-3.5 space-y-3">
        <div class="flex items-center gap-2">
            <svg class="w-4 h-4 text-brand-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
            </svg>
            <p class="text-xs font-bold text-text-primary">7 Tahap Siklus Kerja KPI Klinik (Triwulanan):</p>
        </div>

        <div class="space-y-2 text-xs">
            <div class="flex items-start gap-2.5">
                <span class="w-5 h-5 rounded-full bg-brand-primary text-text-inverse flex items-center justify-center text-xs font-bold shrink-0">1</span>
                <div>
                    <strong class="text-text-primary">Awal Tahun: Target & Asumsi</strong>
                    <p class="text-text-secondary text-xs">Owner memasukkan target omzet klinik & membaginya ke 6 unit.</p>
                </div>
            </div>

            <div class="flex items-start gap-2.5">
                <span class="w-5 h-5 rounded-full bg-brand-primary text-text-inverse flex items-center justify-center text-xs font-bold shrink-0">2</span>
                <div>
                    <strong class="text-text-primary">Bulanan: Catat Omzet Masuk</strong>
                    <p class="text-text-secondary text-xs">Staf kasir, FO, farmasi & beautician merekap omzet per bulan.</p>
                </div>
            </div>

            <div class="flex items-start gap-2.5">
                <span class="w-5 h-5 rounded-full bg-brand-primary text-text-inverse flex items-center justify-center text-xs font-bold shrink-0">3</span>
                <div>
                    <strong class="text-text-primary">Akhir Triwulan: Pengisian Capaian</strong>
                    <p class="text-text-secondary text-xs">Kepala unit &amp; terapis mengisi angka dalam Rupiah utuh atau persen normal (bisa catat omzet 3 bulan langsung di halaman yang sama dan pakai fitur Bantu Hitung), lalu klik <strong>"Simpan &amp; Kirim ke Owner"</strong>.</p>
                </div>
            </div>

            <div class="flex items-start gap-2.5">
                <span class="w-5 h-5 rounded-full bg-brand-accent text-brand-primary flex items-center justify-center text-xs font-bold shrink-0">4</span>
                <div>
                    <strong class="text-brand-primary">Verifikasi Owner (dr. Ummi Hani)</strong>
                    <p class="text-text-secondary text-xs">Dokter memeriksa, menyetujui, menolak, atau mengoreksi angka draf staf.</p>
                </div>
            </div>

            <div class="flex items-start gap-2.5">
                <span class="w-5 h-5 rounded-full bg-brand-accent text-brand-primary flex items-center justify-center text-xs font-bold shrink-0">5</span>
                <div>
                    <strong class="text-brand-primary">Lengkapi Indikator Klinik &amp; Evaluasi</strong>
                    <p class="text-text-secondary text-xs">Owner mengisi cepat indikator level klinik sekaligus dalam satu halaman dan memantau rapor peringkat 6 unit.</p>
                </div>
            </div>

            <div class="flex items-start gap-2.5">
                <span class="w-5 h-5 rounded-full bg-brand-accent text-brand-primary flex items-center justify-center text-xs font-bold shrink-0">6</span>
                <div>
                    <strong class="text-brand-primary">Evaluasi Reward & Skenario Bonus</strong>
                    <p class="text-text-secondary text-xs">Sistem mengevaluasi target omzet (Cair Penuh, 50%, atau Tidak Cair).</p>
                </div>
            </div>

            <div class="flex items-start gap-2.5">
                <span class="w-5 h-5 rounded-full bg-success text-text-inverse flex items-center justify-center text-xs font-bold shrink-0">7</span>
                <div>
                    <strong class="text-success">Penetapan Resmi &amp; Cetak PDF</strong>
                    <p class="text-text-secondary text-xs">Dokter mengunci periode dan membuka/mencetak berkas resmi bertanda tangan sah.</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Dropdown Pemilih 16 Halaman Lengkap --}}
    <div class="space-y-2">
        <label for="guide-page-select" class="block text-xs font-semibold text-text-primary flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
            </svg>
            <span>Pilih Panduan Halaman yang Ingin Anda Pelajari:</span>
        </label>
        <select
            id="guide-page-select"
            x-model="selectedPage"
            class="w-full text-xs font-medium rounded-md border border-border-control bg-surface-raised px-3 py-2 text-text-primary focus:outline-none focus:ring-2 focus:ring-brand-primary"
        >
            <optgroup label="── Halaman Karyawan & Staf ──">
                <option value="dashboard">Beranda KPI (Mode Karyawan)</option>
                <option value="password">Ganti Password Wajib Awal</option>
                <option value="sheet">Lembar KPI Saya (Unit & Beautician)</option>
                <option value="revenue">Pencatatan Pendapatan Bulanan</option>
                <option value="reward">Reward & Tunjangan Saya</option>
            </optgroup>
            <optgroup label="── Halaman Pengelolaan Owner (dr. Ummi Hani) ──">
                <option value="dashboard">Beranda KPI (Mode Owner)</option>
                <option value="period">Periode, Asumsi Awal Tahun & Kunci Periode</option>
                <option value="indicator">Indikator & Bobot Lembar (Wajib 100%)</option>
                <option value="distribution">Distribusi Target & Saling Isi FO-Marketing</option>
                <option value="employee">Akun Staf & Kualifikasi Beautician</option>
                <option value="unit">Parameter 6 Unit Kerja</option>
                <option value="setting">Pengaturan Umum & Ambang Batas Cap (120%)</option>
                <option value="verification">Meja Verifikasi Realisasi (Approve/Reject/Correct)</option>
                <option value="monitoring">Monitoring 28 Indikator Capaian Klinik</option>
                <option value="recap">Rekapitulasi Capaian & Peringkat Unit</option>
                <option value="owner-reward">Evaluasi Reward, 3 Skenario Bonus & Override</option>
                <option value="print">Berkas Cetak & PDF Resmi Legal</option>
            </optgroup>
            @if(auth()->user()?->isOwner())
                <optgroup label="── Halaman Pengelolaan Owner (dr. Ummi Hani) ──">
                    <option value="period">Tahun &amp; Target Utama + Kunci Periode</option>
                    <option value="indicator">Indikator &amp; Bobot Lembar (Wajib 100%)</option>
                    <option value="distribution">Distribusi Target &amp; Saling Bantu FO-Marketing</option>
                    <option value="employee">Akun Karyawan KPI &amp; Plafon Jabatan</option>
                    <option value="unit">Parameter 6 Unit Kerja</option>
                    <option value="setting">Pengaturan Umum &amp; Batas Nilai (120%)</option>
                    <option value="verification">Persetujuan Staf (Setujui/Tolak/Ubah)</option>
                    <option value="monitoring">Isi Cepat Indikator Klinik Owner</option>
                    <option value="recap">Rapor Capaian &amp; Peringkat Unit</option>
                    <option value="owner-reward">Kelola Reward, 3 Skenario Bonus &amp; Penyesuaian Khusus</option>
                    <option value="print">Berkas Cetak &amp; PDF Resmi Legal</option>
                </optgroup>
            @endif
        </select>
    </div>

    {{-- Kontainer Dinamis Render Panduan Sesuai Pilihan Dropdown --}}
    <div class="pt-2 border-t border-border-subtle">
        <div x-show="selectedPage === 'dashboard'" x-cloak>
            @include('components.kpi.guide.pages.dashboard')
        </div>
        <div x-show="selectedPage === 'password'" x-cloak>
            @include('components.kpi.guide.pages.password')
        </div>
        <div x-show="selectedPage === 'sheet'" x-cloak>
            @include('components.kpi.guide.pages.sheet')
        </div>
        <div x-show="selectedPage === 'revenue'" x-cloak>
            @include('components.kpi.guide.pages.revenue')
        </div>
        <div x-show="selectedPage === 'reward'" x-cloak>
            @include('components.kpi.guide.pages.reward')
        </div>
        <div x-show="selectedPage === 'period'" x-cloak>
            @include('components.kpi.guide.pages.period')
        </div>
        <div x-show="selectedPage === 'indicator'" x-cloak>
            @include('components.kpi.guide.pages.indicator')
        </div>
        <div x-show="selectedPage === 'distribution'" x-cloak>
            @include('components.kpi.guide.pages.distribution')
        </div>
        <div x-show="selectedPage === 'employee'" x-cloak>
            @include('components.kpi.guide.pages.employee')
        </div>
        <div x-show="selectedPage === 'unit'" x-cloak>
            @include('components.kpi.guide.pages.unit')
        </div>
        <div x-show="selectedPage === 'setting'" x-cloak>
            @include('components.kpi.guide.pages.setting')
        </div>
        <div x-show="selectedPage === 'verification'" x-cloak>
            @include('components.kpi.guide.pages.verification')
        </div>
        <div x-show="selectedPage === 'monitoring'" x-cloak>
            @include('components.kpi.guide.pages.monitoring')
        </div>
        <div x-show="selectedPage === 'recap'" x-cloak>
            @include('components.kpi.guide.pages.recap')
        </div>
        <div x-show="selectedPage === 'owner-reward'" x-cloak>
            @include('components.kpi.guide.pages.owner-reward')
        </div>
        <div x-show="selectedPage === 'print'" x-cloak>
            @include('components.kpi.guide.pages.print')
        </div>
    </div>
</div>
