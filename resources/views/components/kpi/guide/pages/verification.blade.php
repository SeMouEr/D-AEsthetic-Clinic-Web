{{-- Panduan: Meja Verifikasi Realisasi (Halaman Kerja Utama dr. Ummi Hani) --}}
<div class="space-y-4">
    <div class="rounded-lg bg-brand-primary/5 border border-brand-primary/20 p-3.5">
        <div class="flex items-center gap-2 mb-1">
            <svg class="w-4 h-4 text-brand-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
            <h4 class="text-xs font-bold text-brand-primary uppercase tracking-wider">Halaman: Meja Verifikasi Realisasi</h4>
        </div>
        <p class="text-xs text-text-secondary leading-relaxed">
            <strong>Halaman kerja terpenting dr. Ummi Hani</strong> setiap akhir triwulan untuk memeriksa, menyetujui, mengoreksi, atau menolak laporan kinerja staf.
        </p>
    </div>

    {{-- Penjelasan 4 Pilihan Tindakan dr. Ummi Hani --}}
    <div class="rounded-lg border border-brand-accent/30 bg-brand-accent/5 p-3 space-y-2.5">
        <p class="text-xs font-bold text-brand-primary flex items-center gap-1.5"><svg class="w-3.5 h-3.5 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5M7.188 2.239l.777 2.897M5.136 7.965l-2.898-.777M13.95 4.05l-2.122 2.122m-5.657 5.656l-2.12 2.122"/></svg> 4 Tombol Pilihan Tindakan dr. Ummi Hani:</p>
        
        <div class="space-y-2 text-xs text-text-secondary">
            <div class="p-2 rounded bg-surface border border-success/30">
                <span class="font-bold text-success block">1. Tombol "Setujui" (Hijau)</span>
                <span>Klik ini jika angka realisasi staf sudah cocok dengan fakta di lapangan. Angka tersebut langsung disahkan menjadi nilai resmi unit.</span>
            </div>

            <div class="p-2 rounded bg-surface border border-danger/30">
                <span class="font-bold text-danger block">2. Tombol "Tolak" (Merah)</span>
                <span>
                    Klik ini jika angka tidak wajar atau staf salah hitung. Dokter <strong>wajib mengetikkan alasan penolakan</strong>. Berkas akan dikembalikan menjadi draf di akun staf agar staf dapat merevisi dan mengajukan ulang.
                </span>
            </div>

            <div class="p-2 rounded bg-surface border border-brand-primary/30">
                <span class="font-bold text-brand-primary block">3. Tombol "Koreksi Langsung" (Biru)</span>
                <span>
                    Jika hanya ada salah ketik kecil dan Dokter tidak ingin merepotkan staf untuk mengajukan ulang, Dokter bisa langsung memperbaiki angkanya di sini. Sistem akan mencatat angka asli dan angka koreksi secara transparan.
                </span>
            </div>

            <div class="p-2 rounded bg-surface border border-border-default">
                <span class="font-bold text-text-primary block">4. Tombol "Setujui Semua di Halaman Ini"</span>
                <span>Digunakan untuk verifikasi massal cepat jika seluruh pengajuan staf dalam tabel sudah Dokter periksa dan dinyatakan benar.</span>
            </div>
        </div>
    </div>

    {{-- Form Input Langsung Owner --}}
    <div class="rounded-md border border-border-subtle p-3 bg-surface-muted/30 text-xs text-text-secondary space-y-1">
        <span class="font-bold text-text-primary block">Fitur "Input Langsung":</span>
        <p class="leading-relaxed">
            Jika ada kepala unit yang berhalangan mengisi, Dokter dapat menggunakan tombol <em>"Input Langsung"</em> untuk mengisi angka realisasi atas nama unit tersebut secara sah.
        </p>
    </div>

    {{-- Langkah Selanjutnya --}}
    <div class="rounded-md border border-border-subtle p-3 bg-surface text-xs text-text-secondary">
        <p class="font-bold text-text-primary mb-1 flex items-center gap-1.5"><svg class="w-3.5 h-3.5 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg> Langkah Selanjutnya:</p>
        <p class="leading-relaxed">
            Setelah antrean verifikasi kosong (semua draf sudah disetujui), buka menu <strong>"Monitoring Klinik"</strong> dan <strong>"Rekap & Peringkat"</strong> untuk melihat skor total klinik.
        </p>
    </div>
</div>
