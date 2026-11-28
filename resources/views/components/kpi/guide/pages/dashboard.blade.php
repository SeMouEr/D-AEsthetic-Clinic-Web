{{-- Panduan: Beranda KPI --}}
<div class="space-y-4">
    {{-- Header Kartu Halaman --}}
    <div class="rounded-lg bg-brand-primary/5 border border-brand-primary/20 p-3.5">
        <div class="flex items-center gap-2 mb-1">
            <svg class="w-4 h-4 text-brand-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            <h4 class="text-xs font-bold text-brand-primary uppercase tracking-wider">Halaman: Beranda KPI</h4>
        </div>
        <p class="text-xs text-text-secondary leading-relaxed">
            Pintu masuk utama modul KPI yang menampilkan rangkuman cepat status periode, triwulan aktif, dan navigasi kerja harian.
        </p>
    </div>

    {{-- Sasaran & Jadwal Penggunaan --}}
    <div class="grid grid-cols-2 gap-2 text-xs">
        <div class="rounded-md border border-border-subtle bg-surface-muted/30 p-2.5">
            <span class="font-bold text-text-primary block mb-0.5">Pengguna</span>
            <span class="text-text-secondary">Owner (dr. Ummi Hani) & Seluruh Karyawan</span>
        </div>
        <div class="rounded-md border border-border-subtle bg-surface-muted/30 p-2.5">
            <span class="font-bold text-text-primary block mb-0.5">Waktu Akses</span>
            <span class="text-text-secondary">Setiap saat untuk melihat status triwulan</span>
        </div>
    </div>

    {{-- Penjelasan Per Role --}}
    @if(auth()->user()?->isOwner())
    <div class="rounded-lg border border-brand-accent/30 bg-brand-accent/5 p-3 space-y-2">
        <p class="text-xs font-bold text-brand-primary flex items-center gap-1.5">
            <svg class="w-4 h-4 text-brand-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg> <span>Yang Dilihat oleh dr. Ummi Hani (Owner):</span>
        </p>
        <ul class="text-xs text-text-secondary space-y-1.5 list-disc ml-4">
            <li><strong>Status Triwulan Aktif:</strong> Memastikan triwulan mana yang sedang dinilai (TW 1 s.d. TW 4).</li>
            <li><strong>Status 6 Unit Kerja:</strong> Memantau unit mana yang sudah mengajukan laporan dan unit mana yang belum.</li>
            <li><strong>Kotak Antrean Verifikasi:</strong> Menunjukkan berapa banyak lembar realisasi staf yang menunggu persetujuan Dokter.</li>
            <li><strong>Akses Cepat Pengelolaan:</strong> Tombol pintas ke Periode, Verifikasi, Monitoring, dan Reward.</li>
        </ul>
    </div>
    @else
    <div class="rounded-lg border border-border-subtle bg-surface-muted/30 p-3 space-y-2">
        <p class="text-xs font-bold text-text-primary flex items-center gap-1.5">
            <svg class="w-4 h-4 text-text-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg> <span>Yang Dilihat oleh Karyawan / Staf:</span>
        </p>
        <ul class="text-xs text-text-secondary space-y-1.5 list-disc ml-4">
            <li><strong>Profil Unit & Jabatan:</strong> Memastikan penempatan unit Anda sudah benar (U1 s.d. U6).</li>
            <li><strong>Batas Waktu Pengisian:</strong> Pengingat batas akhir pengajuan draf capaian triwulan.</li>
            <li><strong>Pintasan Cepat:</strong> Tombol langsung menuju "Lembar KPI Saya", "Pendapatan Bulanan", dan "Reward Saya".</li>
        </ul>
    </div>
    @endif

    {{-- Langkah Selanjutnya --}}
    <div class="rounded-md border border-border-subtle p-3 bg-surface">
        <p class="text-xs font-bold text-text-primary mb-1 flex items-center gap-1.5"><svg class="w-3.5 h-3.5 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg> Langkah Selanjutnya:</p>
        <p class="text-xs text-text-secondary leading-relaxed">
            @if(auth()->user()?->isOwner())
                Jika ada berkas menunggu, klik menu <strong>"Verifikasi Realisasi"</strong> di sidebar untuk memeriksa dan menyetujui laporan staf.
            @else
                Klik menu <strong>"Lembar KPI Saya"</strong> untuk mengisi draf capaian triwulan unit Anda.
            @endif
        </p>
    </div>
</div>
