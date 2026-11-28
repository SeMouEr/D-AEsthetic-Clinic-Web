{{-- Panduan: Lembar KPI Saya --}}
<div class="space-y-4">
    <div class="rounded-lg bg-brand-primary/5 border border-brand-primary/20 p-3.5">
        <div class="flex items-center gap-2 mb-1">
            <svg class="w-4 h-4 text-brand-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            <h4 class="text-xs font-bold text-brand-primary uppercase tracking-wider">Halaman: Lembar KPI Saya</h4>
        </div>
        <p class="text-xs text-text-secondary leading-relaxed">
            Tempat pengisian angka realisasi capaian kinerja untuk unit kerja Anda atau lembar individu terapis Beautician.
        </p>
    </div>

    <div class="grid grid-cols-2 gap-2 text-xs">
        <div class="rounded-md border border-border-subtle bg-surface-muted/30 p-2.5">
            <span class="font-bold text-text-primary block mb-0.5">Pengisi</span>
            <span class="text-text-secondary">Kepala Unit (U1–U6) & Staf Beautician</span>
        </div>
        <div class="rounded-md border border-border-subtle bg-surface-muted/30 p-2.5">
            <span class="font-bold text-text-primary block mb-0.5">Waktu Pengisian</span>
            <span class="text-text-secondary">Setiap akhir triwulan (Bulan 3, 6, 9, 12)</span>
        </div>
    </div>

    {{-- Penjelasan Kolom Penting --}}
    <div class="rounded-lg border border-border-subtle p-3 space-y-2.5">
        <p class="text-xs font-bold text-text-primary flex items-center gap-1.5"><svg class="w-3.5 h-3.5 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg> Cara Memahami Kolom di Lembar Ini:</p>
        
        <div class="space-y-2 text-xs">
            <div class="p-2 rounded bg-surface-muted/50 border border-border-subtle">
                <span class="font-semibold text-text-primary block">Target Triwulan</span>
                <span class="text-text-secondary">Angka patokan yang ditetapkan di awal tahun. Inilah angka yang wajib Anda kejar.</span>
            </div>

            <div class="p-2 rounded bg-surface-muted/50 border border-border-subtle">
                <span class="font-semibold text-text-primary block">Sifat: Kumulatif vs Per Periode</span>
                <ul class="text-text-secondary space-y-1 mt-1 ml-4 list-disc">
                    <li><strong>Kumulatif:</strong> Masukkan total gabungan dari bulan Januari s.d. triwulan ini. *(Contoh: total pasien dari awal tahun).*</li>
                    <li><strong>Per Periode:</strong> Masukkan capaian khusus triwulan ini saja. *(Contoh: kepatuhan SOP 3 bulan ini).*</li>
                </ul>
            </div>

            <div class="p-2 rounded bg-surface-muted/50 border border-border-subtle">
                <span class="font-semibold text-text-primary block">Kolom Realisasi (Input Rupiah &amp; Persen Normal)</span>
                <span class="text-text-secondary">Ketik angka apa adanya dalam <strong>Rupiah penuh</strong> (mis. 83.000.000) atau <strong>persen 0–100%</strong> (mis. 90). Untuk indikator rasio, Anda dapat membuka tombol <strong>Bantu Hitung Otomatis</strong> atau memakai tombol <strong>Pakai Data Sistem</strong> jika tersedia. Unit beromzet dapat langsung mengisi panel <strong>Omzet 3 Bulan</strong> di atas halaman.</span>
            </div>

            <div class="p-2 rounded bg-surface-muted/50 border border-border-subtle">
                <span class="font-semibold text-text-primary block">Hasil Pencapaian (Otomatis)</span>
                <span class="text-text-secondary">Persentase pencapaian dan estimasi skor dihitung langsung di layar begitu Anda mengetik angka.</span>
            </div>
        </div>
    </div>

    {{-- Penjelasan Tombol Aksi --}}
    <div class="rounded-lg border border-warning/30 bg-warning/5 p-3 space-y-2">
        <p class="text-xs font-bold text-text-primary flex items-center gap-1.5"><svg class="w-3.5 h-3.5 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg> Arti Tombol Aksi di Bawah:</p>
        <div class="space-y-2 text-xs text-text-secondary">
            <div>
                <strong class="text-text-primary">Tombol "Simpan Sementara":</strong>
                <p>Menyimpan angka Anda secara aman tanpa mengunci. Angka masih bisa Anda edit kembali kapan saja sebelum dikirim ke Owner.</p>
            </div>
            <div>
                <strong class="text-text-primary">Tombol "Simpan &amp; Kirim ke Owner":</strong>
                <p>Menyimpan seluruh angka terbaru di layar <strong>sekaligus</strong> mengirimkannya ke meja <strong>dr. Ummi Hani</strong> untuk disetujui.</p>
            </div>
        </div>
    </div>

    {{-- Langkah Selanjutnya --}}
    <div class="rounded-md border border-border-subtle p-3 bg-surface">
        <p class="text-xs font-bold text-text-primary mb-1 flex items-center gap-1.5"><svg class="w-3.5 h-3.5 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg> Langkah Selanjutnya:</p>
        <p class="text-xs text-text-secondary leading-relaxed">
            Setelah mengklik "Simpan &amp; Kirim ke Owner", beri tahu dr. Ummi Hani agar lembar Anda disetujui. Pantau status persetujuan dan estimasi tunjangan di menu <strong>"Ringkasan Saya"</strong> atau <strong>"Tunjangan &amp; Slip"</strong>.
        </p>
    </div>
</div>
