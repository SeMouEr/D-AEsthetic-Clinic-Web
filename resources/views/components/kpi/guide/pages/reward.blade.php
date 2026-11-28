{{-- Panduan: Reward Saya --}}
<div class="space-y-4">
    <div class="rounded-lg bg-brand-primary/5 border border-brand-primary/20 p-3.5">
        <div class="flex items-center gap-2 mb-1">
            <svg class="w-4 h-4 text-brand-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7"/></svg>
            <h4 class="text-xs font-bold text-brand-primary uppercase tracking-wider">Halaman: Reward & Tunjangan Saya</h4>
        </div>
        <p class="text-xs text-text-secondary leading-relaxed">
            Halaman transparansi finansial untuk melihat hak penerimaan tunjangan kinerja dan estimasi bonus tim personal Anda.
        </p>
    </div>

    {{-- Jaminan Privasi --}}
    <div class="rounded-lg border border-success/30 bg-success/5 p-3 flex items-start gap-2.5">
        <svg class="w-4 h-4 text-success shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
        <div class="text-xs">
            <p class="font-bold text-success mb-0.5">Privasi Anda Terlindungi 100%</p>
            <p class="text-text-secondary leading-relaxed">
                Data nominal tunjangan dan skor di halaman ini hanya dapat dilihat oleh Anda dan dr. Ummi Hani. Rekan kerja lain tidak memiliki akses ke halaman ini.
            </p>
        </div>
    </div>

    {{-- Komponen Kartu yang Ditampilkan --}}
    <div class="rounded-lg border border-border-subtle p-3 space-y-2.5">
        <p class="text-xs font-bold text-text-primary flex items-center gap-1.5"><svg class="w-3.5 h-3.5 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg> Komponen Perhitungan Reward Anda:</p>
        <div class="space-y-2 text-xs text-text-secondary">
            <div class="p-2 rounded bg-surface-muted/50 border border-border-subtle">
                <span class="font-semibold text-text-primary block">Skor & Predikat Mutu</span>
                <span>Nilai akhir lembar KPI Anda (Sangat Baik / Baik / Cukup / Kurang).</span>
            </div>
            <div class="p-2 rounded bg-surface-muted/50 border border-border-subtle">
                <span class="font-semibold text-text-primary block">Tunjangan Kinerja</span>
                <span>Nominal rupiah hak triwulan Anda yang dihitung dari: <code>Predikat × Plafon Jabatan</code>.</span>
            </div>
            <div class="p-2 rounded bg-surface-muted/50 border border-border-subtle">
                <span class="font-semibold text-text-primary block">Status Bonus Tim Klinik</span>
                <span>Menampilkan apakah bonus tim klinik Triwulan ini berstatus: Cair Penuh (100%), Cair Sebagian (50%), atau Tidak Cair.</span>
            </div>
        </div>
    </div>

    {{-- Tombol Lihat / Cetak Slip PDF --}}
    <div class="rounded-md border border-border-subtle p-3 bg-surface text-xs space-y-1">
        <p class="font-bold text-text-primary flex items-center gap-1.5"><svg class="w-3.5 h-3.5 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg> Tombol "Lihat / Cetak Slip PDF":</p>
        <p class="text-text-secondary leading-relaxed">
            Klik tombol ini untuk membuka pratinjau sekaligus mencetak atau menyimpan berkas slip rincian penerimaan reward resmi bertanda tangan digital Dokter Penanggung Jawab untuk arsip pribadi Anda.
        </p>
    </div>
</div>
