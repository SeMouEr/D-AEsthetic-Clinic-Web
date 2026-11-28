{{-- Tab 3: Konsep Dasar, Rumus & FAQ (Khusus dr. Ummi Hani & Karyawan) --}}
<div class="space-y-5 text-xs text-text-secondary">

    {{-- Pengantar Hangat --}}
    <div class="rounded-lg bg-brand-primary/5 border border-brand-primary/20 p-3.5">
        <p class="font-bold text-brand-primary mb-1 text-sm flex items-center gap-1.5">
            <svg class="w-4 h-4 text-brand-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>Pemahaman Dasar Sistem KPI Klinik</span>
        </p>
        <p class="leading-relaxed">
            Sistem KPI di D'Aesthetic Clinic dirancang bukan sebagai alat birokrasi, melainkan <strong>kompas mutu operasional</strong> agar seluruh staf (dokter, perawat, beautician, kasir, farmasi, dan marketing) bekerja seirama menjaga kepuasan pasien dan menikmati bonus bersama secara transparan.
        </p>
    </div>

    {{-- Tanya Jawab 1: Kenapa input manual terpisah dari kasir? --}}
    <div class="rounded-lg border border-border-subtle p-3 space-y-1.5">
        <p class="font-bold text-text-primary text-xs flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5 text-brand-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>Mengapa sistem KPI ini berdiri sendiri & diisi manual?</span>
        </p>
        <p class="leading-relaxed">
            Klinik kecantikan medis memiliki indikator mutu yang <strong>tidak bisa dicatat oleh mesin kasir (POS) biasa</strong>, seperti kepatuhan informed consent tindakan infus, sterilisasi alat terapis, kesesuaian pemakaian BHP, dan respons keluhan pasien. Dengan pengisian bertahap, setiap kepala unit bertanggung jawab atas kualitas data unitnya, dan sistem aman dari ketergantungan eror teknis kasir.
        </p>
    </div>

    {{-- Tanya Jawab 2: Analogi Kumulatif vs Per Periode --}}
    <div class="rounded-lg border border-brand-accent/30 bg-brand-accent/5 p-3 space-y-2">
        <p class="font-bold text-brand-primary text-xs flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5 text-brand-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
            </svg>
            <span>Analogi Sederhana: "Odometer vs Speedometer"</span>
        </p>
        <p class="leading-relaxed">
            dr. Ummi Hani sering mendengar istilah <em>Kumulatif</em> dan <em>Per Periode</em>. Perbedaannya sangat sederhana:
        </p>
        <div class="space-y-1.5 pl-2 border-l-2 border-brand-accent">
            <div>
                <strong class="text-text-primary">Indikator Kumulatif = Odometer (Jarak Total):</strong>
                <p>Mengukur akumulasi total dari awal tahun sampai triwulan ini. *(Contoh: Total omzet atau jumlah pasien dari bulan Januari s.d. triwulan ini).*</p>
            </div>
            <div>
                <strong class="text-text-primary">Indikator Per Periode = Speedometer (Kecepatan Saat Ini):</strong>
                <p>Mengukur capaian yang terjadi khusus pada triwulan ini saja. *(Contoh: Rata-rata kepuasan pasien atau persentase kepatuhan SOP selama 3 bulan ini).*</p>
            </div>
        </div>
    </div>

    {{-- Tanya Jawab 3: Cara Kerja Rumus Skor --}}
    <div class="rounded-lg border border-border-subtle p-3 space-y-2">
        <p class="font-bold text-text-primary text-xs flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5 text-brand-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
            </svg>
            <span>Bagaimana Rumus Nilai Kinerja Dihitung?</span>
        </p>
        <div class="rounded bg-surface-muted p-2 text-center font-bold text-brand-primary">
            Skor = (Angka Realisasi ÷ Angka Target) × Bobot Indikator
        </div>
        <p class="leading-relaxed">
            Jika target tercapai tepat 100%, nilai indikator sama dengan porsi bobotnya. Jika melebihi target, nilai bertambah hingga batas maksimal <strong>120%</strong>. Total nilai seluruh indikator menentukan predikat kinerja:
        </p>
        <div class="grid grid-cols-2 gap-2 font-medium">
            <div class="p-2 rounded bg-success/10 text-success border border-success/20 flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-success shrink-0"></span>
                <span>Sangat Baik: ≥ 100%</span>
            </div>
            <div class="p-2 rounded bg-brand-primary/10 text-brand-primary border border-brand-primary/20 flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-brand-primary shrink-0"></span>
                <span>Baik: 85% — 99,9%</span>
            </div>
            <div class="p-2 rounded bg-warning/10 text-warning border border-warning/20 flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-warning shrink-0"></span>
                <span>Cukup: 70% — 84,9%</span>
            </div>
            <div class="p-2 rounded bg-danger/10 text-danger border border-danger/20 flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-danger shrink-0"></span>
                <span>Kurang: &lt; 70%</span>
            </div>
        </div>
    </div>

    {{-- Tanya Jawab 4: 3 Skenario Bonus Tim --}}
    <div class="rounded-lg border border-border-subtle p-3 space-y-2">
        <p class="font-bold text-text-primary text-xs flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5 text-brand-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>Mengapa Ada 3 Skenario Bonus Tim?</span>
        </p>
        <p class="leading-relaxed">
            Bonus tim dirancang untuk membangun <strong>kekompakan tim klinik</strong>:
        </p>
        <ul class="space-y-1.5 list-disc ml-4">
            <li><strong>Tidak Cair:</strong> Jika omzet klinik belum mencapai target triwulan.</li>
            <li><strong>Cair Sebagian (50%):</strong> Jika omzet tercapai, namun ada minimal 1 unit yang capaiannya &lt; 100%. Ini mendorong agar unit yang sudah tercapai ikut membantu unit yang masih tertinggal.</li>
            <li><strong>Cair Penuh (100%):</strong> Jika omzet tercapai dan seluruh 6 unit bekerja optimal (semua skor ≥ 100%).</li>
        </ul>
        <p class="text-xs italic bg-surface-muted/50 p-2 rounded">
            Pembagian bonus menggunakan <strong>pembulatan adil hingga rupiah terakhir</strong> agar total dana bonus terbagi tuntas kepada seluruh tim yang berhak.
        </p>
    </div>

    {{-- Tanya Jawab 5: Kapan Override Boleh Dipakai? --}}
    {{-- Tanya Jawab 5: Kapan Penyesuaian Khusus Reward Dipakai? --}}
    <div class="rounded-lg border border-danger/30 bg-danger/5 p-3 space-y-2">
        <p class="font-bold text-danger text-xs flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5 text-danger shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <span>Kapan dr. Ummi Hani Perlu Menggunakan Kebijakan "Override"?</span>
            <span>Kapan dr. Ummi Hani Perlu Menggunakan "Penyesuaian Khusus Reward"?</span>
        </p>
        <p class="leading-relaxed text-text-secondary">
            Override hanya boleh digunakan untuk 2 kasus pelanggaran serius:
            Penyesuaian khusus reward hanya digunakan untuk 2 kasus pelanggaran serius:
        </p>
        <ul class="space-y-1 text-text-secondary list-disc ml-4">
            <li><strong>Kasus KTD Infus (Kejadian Tidak Diharapkan):</strong> Jika ada insiden medis tindakan infus akibat kelalaian SOP, skor staf terkait dinolkan (tunjangan & bonus = Rp 0).</li>
            <li><strong>Pelanggaran SOP Berat:</strong> Bonus tim dihanguskan, namun tunjangan kinerja tetap cair sesuai predikat mutu.</li>
        </ul>
    </div>

    {{-- Accordion FAQ --}}
    <div class="space-y-2 pt-2">
        <p class="font-bold text-text-primary text-xs flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5 text-brand-primary shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>Pertanyaan yang Sering Diajukan (FAQ):</span>
        </p>
        
        <details class="group rounded-md border border-border-subtle overflow-hidden">
            <summary class="flex items-center justify-between px-3 py-2 font-semibold text-text-primary cursor-pointer hover:bg-surface-muted select-none min-h-[40px]">
                <span>Apakah data kinerja saya bisa dilihat rekan kerja lain?</span>
                <svg class="w-3.5 h-3.5 text-text-secondary transition-transform group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </summary>
            <div class="px-3 pb-2.5 pt-1 text-text-secondary leading-relaxed border-t border-border-subtle">
                <strong class="text-success">Tidak.</strong> Seluruh data pendapatan dan reward bersifat 100% privat. Setiap staf hanya bisa melihat hak miliknya sendiri.
            </div>
        </details>

        <details class="group rounded-md border border-border-subtle overflow-hidden">
            <summary class="flex items-center justify-between px-3 py-2 font-semibold text-text-primary cursor-pointer hover:bg-surface-muted select-none min-h-[40px]">
                <span>Bisakah saya mengedit angka yang sudah diajukan?</span>
                <svg class="w-3.5 h-3.5 text-text-secondary transition-transform group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </summary>
            <div class="px-3 pb-2.5 pt-1 text-text-secondary leading-relaxed border-t border-border-subtle">
                Setelah tombol "Simpan &amp; Kirim ke Owner" diklik, data terkunci di akun Anda untuk diperiksa. Hubungi <strong>dr. Ummi Hani</strong> untuk meminta penolakan agar draf terbuka kembali untuk revisi, atau minta Dokter melakukan koreksi langsung.
            </div>
        </details>

        <details class="group rounded-md border border-border-subtle overflow-hidden">
            <summary class="flex items-center justify-between px-3 py-2 font-semibold text-text-primary cursor-pointer hover:bg-surface-muted select-none min-h-[40px]">
                <span>Apakah staf Admin Klinik biasa bisa membuka modul KPI ini?</span>
                <svg class="w-3.5 h-3.5 text-text-secondary transition-transform group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </summary>
            <div class="px-3 pb-2.5 pt-1 text-text-secondary leading-relaxed border-t border-border-subtle">
                <strong class="text-danger">Sama sekali tidak bisa.</strong> Role Admin diblokir total (403 Forbidden). Seluruh kerahasiaan performa dan kompensasi klinik terlindungi 100%.
            </div>
        </details>
    </div>

</div>
