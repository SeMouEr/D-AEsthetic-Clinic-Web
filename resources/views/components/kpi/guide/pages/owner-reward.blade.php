{{-- Panduan: Evaluasi Reward, Bonus Tim & Override (Khusus dr. Ummi Hani) --}}
{{-- Panduan: Kelola Reward, Bonus Tim & Penyesuaian Khusus (Khusus dr. Ummi Hani) --}}
<div class="space-y-4">
    <div class="rounded-lg bg-brand-primary/5 border border-brand-primary/20 p-3.5">
        <div class="flex items-center gap-2 mb-1">
            <svg class="w-4 h-4 text-brand-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7"/></svg>
            <h4 class="text-xs font-bold text-brand-primary uppercase tracking-wider">Halaman: Evaluasi Reward & Bonus Tim</h4>
            <h4 class="text-xs font-bold text-brand-primary uppercase tracking-wider">Halaman: Kelola Reward &amp; Bonus Tim</h4>
        </div>
        <p class="text-xs text-text-secondary leading-relaxed">
            Halaman penentuan hak kompensasi kinerja staf, evaluasi omzet klinik terhadap bonus tim, dan penetapan kebijakan sanksi/override.
            Halaman penentuan hak tunjangan kinerja staf, evaluasi omzet klinik terhadap bonus tim, dan penetapan penyesuaian khusus reward.
        </p>
    </div>

    {{-- Penjelasan 3 Skenario Bonus Tim --}}
    <div class="rounded-lg border border-border-subtle p-3 space-y-2 text-xs">
        <p class="font-bold text-text-primary flex items-center gap-1.5"><svg class="w-3.5 h-3.5 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg> 3 Skenario Pencairan Bonus Tim Klinik:</p>
        <p class="text-text-secondary leading-relaxed">
            Sistem otomatis mengevaluasi realisasi omzet klinik terhadap target triwulan yang ditetapkan di awal tahun:
        </p>
        
        <div class="space-y-1.5 text-text-secondary">
            <div class="p-2 rounded bg-danger/5 border border-danger/20 flex items-start gap-2">
                <svg class="w-4 h-4 text-danger shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                <div>
                    <strong class="text-danger block">Skenario 1: Tidak Cair (0%)</strong>
                    <span>Jika total omzet klinik pada triwulan ini di bawah target triwulan.</span>
                </div>
            </div>

            <div class="p-2 rounded bg-warning/5 border border-warning/20 flex items-start gap-2">
                <svg class="w-4 h-4 text-warning shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <div>
                    <strong class="text-warning block">Skenario 2: Cair Sebagian (50%)</strong>
                    <span>
                        Jika omzet klinik berhasil mencapai target, <em>tetapi ada minimal 1 unit yang skor kinerjanya di bawah 1.00</em>. Ini menanamkan budaya saling bantu: klinik untung, tapi unit harus kompak!
                        Jika omzet klinik berhasil mencapai target, <em>tetapi ada minimal 1 unit yang skor kinerjanya di bawah 100%</em>. Ini menanamkan budaya saling bantu: klinik untung, tapi unit harus kompak!
                    </span>
                </div>
            </div>

            <div class="p-2 rounded bg-success/5 border border-success/20 flex items-start gap-2">
                <svg class="w-4 h-4 text-success shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <div>
                    <strong class="text-success block">Skenario 3: Cair Penuh (100%)</strong>
                    <span>Jika target omzet klinik tercapai DAN seluruh 6 unit kerja berkinerja sehat (skor ≥ 1.00).</span>
                    <span>Jika target omzet klinik tercapai DAN seluruh 6 unit kerja berkinerja sehat (skor ≥ 100%).</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Panduan Kebijakan Override Khusus --}}
    {{-- Panduan Penyesuaian Khusus Reward --}}
    <div class="rounded-lg border border-brand-accent/30 bg-brand-accent/5 p-3 space-y-2 text-xs text-text-secondary">
        <p class="font-bold text-brand-primary flex items-center gap-1.5"><svg class="w-3.5 h-3.5 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg> Panduan Penetapan Override Khusus dr. Ummi Hani:</p>
        <p class="font-bold text-brand-primary flex items-center gap-1.5"><svg class="w-3.5 h-3.5 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg> Panduan Penyesuaian Khusus Reward dr. Ummi Hani:</p>
        <p class="leading-relaxed">
            Jika terjadi insiden klinis atau pelanggaran berat di lapangan, Dokter dapat mengklik tombol <strong>"Tambah Override"</strong> pada staf terkait:
            Jika terjadi insiden klinis atau pelanggaran berat di lapangan, Dokter dapat mengklik tombol <strong>"Penetapan khusus"</strong> pada staf atau unit terkait:
        </p>
        <ul class="space-y-1.5 list-disc ml-4">
            <li>
                <strong class="text-danger">Kasus KTD Infus (Kejadian Tidak Diharapkan):</strong>
                Skor staf dinolkan sehingga hak tunjangan dan bonus tim menjadi Rp 0 sebagai bentuk tanggung jawab medis.
            </li>
            <li>
                <strong class="text-warning">Pelanggaran SOP Berat:</strong>
                Hak bonus tim dihanguskan (poin bonus = 0), namun tunjangan kinerja tetap cair sesuai predikat mutu.
            </li>
        </ul>
        <p class="mt-1 text-xs italic">
            *Setiap override wajib disertai alasan tertulis dan dapat dibatalkan Dokter sewaktu-waktu dengan mengklik tombol hapus merah.
            *Setiap penyesuaian khusus wajib disertai alasan tertulis dan dapat dibatalkan Dokter sewaktu-waktu dengan mengklik tombol hapus merah.
        </p>
    </div>

    {{-- Langkah Terakhir --}}
    <div class="rounded-md border border-border-subtle p-3 bg-surface text-xs text-text-secondary">
        <p class="font-bold text-text-primary mb-1 flex items-center gap-1.5"><svg class="w-3.5 h-3.5 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg> Langkah Terakhir:</p>
        <p class="leading-relaxed">
            Jika seluruh angka reward dan bonus tim sudah Dokter verifikasi dengan benar, masuk kembali ke menu <strong>"Periode & Asumsi"</strong> dan klik tombol <strong>"Kunci & Tetapkan Periode"</strong>.
        </p>
    </div>
</div>
