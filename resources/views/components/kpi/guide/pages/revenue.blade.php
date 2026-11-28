{{-- Panduan: Pendapatan Bulanan --}}
<div class="space-y-4">
    <div class="rounded-lg bg-brand-primary/5 border border-brand-primary/20 p-3.5">
        <div class="flex items-center gap-2 mb-1">
            <svg class="w-4 h-4 text-brand-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <h4 class="text-xs font-bold text-brand-primary uppercase tracking-wider">Halaman: Pendapatan Bulanan</h4>
        </div>
        <p class="text-xs text-text-secondary leading-relaxed">
            Pencatatan realisasi omzet bulanan klinik berdasarkan kategori transaksi unit masing-masing.
        </p>
    </div>

    <div class="grid grid-cols-2 gap-2 text-xs">
        <div class="rounded-md border border-border-subtle bg-surface-muted/30 p-2.5">
            <span class="font-bold text-text-primary block mb-0.5">Pengisi</span>
            <span class="text-text-secondary">Staf Kasir, FO, Farmasi & Beautician</span>
        </div>
        <div class="rounded-md border border-border-subtle bg-surface-muted/30 p-2.5">
            <span class="font-bold text-text-primary block mb-0.5">Waktu Pengisian</span>
            <span class="text-text-secondary">Setiap akhir bulan tutup buku</span>
        </div>
    </div>

    {{-- Mengapa Halaman Ini Penting --}}
    <div class="rounded-lg border border-brand-accent/30 bg-brand-accent/5 p-3 space-y-1.5">
        <p class="text-xs font-bold text-brand-primary flex items-center gap-1.5"><svg class="w-3.5 h-3.5 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg> Mengapa Pendapatan Ini Wajib Diisi?</p>
        <p class="text-xs text-text-secondary leading-relaxed">
            Data omzet yang Anda catat di sini menjadi basis perhitungan <strong>realisasi omzet kumulatif klinik</strong>. Angka inilah yang dinilai oleh dr. Ummi Hani untuk memutuskan <strong>apakah Bonus Tim Klinik berhak cair</strong> (Cair Penuh, Cair Sebagian, atau Tidak Cair).
        </p>
    </div>

    {{-- Penjelasan Kategori Kode Sumber --}}
    <div class="rounded-lg border border-border-subtle p-3 space-y-2">
        <p class="text-xs font-bold text-text-primary flex items-center gap-1.5"><svg class="w-3.5 h-3.5 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg> 5 Kategori Sumber Pendapatan:</p>
        <div class="space-y-1.5 text-xs text-text-secondary">
            <div class="flex items-start gap-2">
                <span class="font-mono font-bold text-brand-primary shrink-0">DOKTER</span>
                <span>Penerimaan jasa konsultasi medis dan tindakan dokter.</span>
            </div>
            <div class="flex items-start gap-2">
                <span class="font-mono font-bold text-brand-primary shrink-0">BEAUTICIAN</span>
                <span>Penerimaan dari paket perawatan facial & tindakan terapis.</span>
            </div>
            <div class="flex items-start gap-2">
                <span class="font-mono font-bold text-brand-primary shrink-0">INFUS</span>
                <span>Penerimaan dari tindakan infus estetika/imun medis (delegasi dokter).</span>
            </div>
            <div class="flex items-start gap-2">
                <span class="font-mono font-bold text-brand-primary shrink-0">FRONT_OFFICE</span>
                <span>Penjualan produk skincare kasir dan administrasi.</span>
            </div>
            <div class="flex items-start gap-2">
                <span class="font-mono font-bold text-brand-primary shrink-0">ONLINE</span>
                <span>Penjualan produk atau reservasi melalui kanal daring/WhatsApp.</span>
            </div>
        </div>
    </div>

    {{-- Langkah Selanjutnya --}}
    <div class="rounded-md border border-border-subtle p-3 bg-surface">
        <p class="text-xs font-bold text-text-primary mb-1 flex items-center gap-1.5"><svg class="w-3.5 h-3.5 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg> Langkah Selanjutnya:</p>
        <p class="text-xs text-text-secondary leading-relaxed">
            Pastikan seluruh baris bulan berjalan sudah terisi dan tersimpan. Di akhir triwulan, Anda dapat memeriksa estimasi bonus tim di menu <strong>"Reward Saya"</strong>.
        </p>
    </div>
</div>
