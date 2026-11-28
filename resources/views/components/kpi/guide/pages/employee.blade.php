{{-- Panduan: Akun Karyawan & Penempatan --}}
<div class="space-y-4">
    <div class="rounded-lg bg-brand-primary/5 border border-brand-primary/20 p-3.5">
        <div class="flex items-center gap-2 mb-1">
            <svg class="w-4 h-4 text-brand-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            <h4 class="text-xs font-bold text-brand-primary uppercase tracking-wider">Halaman: Akun Staf & Penempatan</h4>
        </div>
        <p class="text-xs text-text-secondary leading-relaxed">
            Pengelolaan seluruh akun karyawan yang berhak login ke portal KPI, penugasan unit, dan jabatan kepala unit.
        </p>
    </div>

    <div class="rounded-lg border border-border-subtle p-3 space-y-2.5 text-xs">
        <p class="font-bold text-text-primary flex items-center gap-1.5"><svg class="w-3.5 h-3.5 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg> 3 Pengaturan Utama Staf:</p>
        
        <div class="space-y-2 text-text-secondary">
            <div class="p-2 rounded bg-surface-muted/50 border border-border-subtle">
                <span class="font-semibold text-text-primary block">Unit Penempatan (U1 s.d. U6)</span>
                <span>Menentukan lembar kerja mana yang berhak diakses dan diisi oleh karyawan tersebut.</span>
            </div>

            <div class="p-2 rounded bg-surface-muted/50 border border-border-subtle">
                <span class="font-semibold text-text-primary block">Tanda Kepala Unit</span>
                <span>Karyawan yang dicentang sebagai Kepala Unit berhak mengklik tombol <em>"Simpan &amp; Kirim ke Owner"</em> untuk mengirimkan lembar kinerja unit ke meja dr. Ummi Hani.</span>
            </div>

            <div class="p-2 rounded bg-surface-muted/50 border border-border-subtle">
                <span class="font-semibold text-text-primary block">Plafon &amp; Poin Jabatan</span>
                <span>Klik tombol <strong>Plafon &amp; Poin Jabatan</strong> di kanan atas halaman ini untuk langsung mengatur nominal plafon tunjangan dan poin pembagi bonus tiap jabatan tanpa berpindah menu.</span>
            </div>

            <div class="p-2 rounded bg-surface-muted/50 border border-border-subtle">
                <span class="font-semibold text-text-primary block">Kualifikasi Beautician</span>
                <span>
                    Khusus staf U2 Beautician: pilih <strong>Perawat/Bidan</strong> (berhak menangani infus medis & SOP infus) atau <strong>Non-Medis</strong> (perawatan facial estetika luar). Pilihan ini otomatis menyesuaikan lembar bobot individu masing-masing.
                </span>
            </div>
        </div>
    </div>

    {{-- Tombol Reset Password --}}
    <div class="rounded-md border border-warning/30 bg-warning/5 p-3 text-xs text-text-secondary">
        <strong class="text-text-primary block mb-0.5">Tombol "Reset Password":</strong>
        <p class="leading-relaxed">
            Jika ada karyawan yang lupa kata sandi, klik tombol ini. Password akan kembali ke default standar klinik, dan karyawan diwajibkan membuat password baru saat login berikutnya.
        </p>
    </div>
</div>
