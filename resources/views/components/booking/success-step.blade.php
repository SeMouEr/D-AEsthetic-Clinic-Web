<div x-show="currentStep === 6" x-cloak class="text-center py-8 space-y-6">
    {{-- Success icon --}}
    <div class="w-16 h-16 mx-auto bg-surface-success text-status-success rounded-full flex items-center justify-center">
        <x-ui.icon name="check" size="lg" />
    </div>

    <div>
        <h2 class="text-xl font-bold text-brand-primary">Reservasi Berhasil!</h2>
        <p class="text-sm text-text-secondary mt-2 max-w-md mx-auto">
            Jadwal perawatanmu telah terdaftar. Simpan kode booking berikut untuk referensi.
        </p>
    </div>

    {{-- Booking code --}}
    <div class="bg-surface-muted border border-border-default rounded-lg p-6 max-w-sm mx-auto">
        <span class="text-xs uppercase tracking-widest text-text-muted font-bold block mb-1">Kode Booking</span>
        <p class="text-xl font-mono font-bold text-brand-primary" x-text="bookingCode"></p>
    </div>

    {{-- Summary --}}
    <div class="bg-surface-raised border border-border-default rounded-lg p-5 max-w-sm mx-auto text-left space-y-3">
        <div>
            <span class="text-xs uppercase tracking-wider text-text-muted font-bold">Treatment</span>
            <p class="text-sm font-semibold text-brand-primary mt-0.5" x-text="selectedTreatment?.name"></p>
        </div>
        <div class="border-t border-border-subtle"></div>
        <div class="grid grid-cols-2 gap-3">
            <div>
                <span class="text-xs uppercase tracking-wider text-text-muted font-bold">Tanggal</span>
                <p class="text-sm text-brand-primary mt-0.5" x-text="selectedDate"></p>
            </div>
            <div>
                <span class="text-xs uppercase tracking-wider text-text-muted font-bold">Waktu</span>
                <p class="text-sm text-brand-primary mt-0.5" x-text="selectedTime"></p>
            </div>
        </div>
    </div>

    {{-- Actions --}}
    <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
        <x-ui.button variant="whatsapp" size="md" :href="'https://wa.me/' . ($clinicContact['whatsapp'] ?? \App\Support\WhatsAppHelper::clinicWhatsApp())" target="_blank" rel="noopener"><x-ui.icon name="whatsapp" size="sm" /><span>Konfirmasi via WhatsApp</span></x-ui.button>
        <x-ui.button variant="outline" size="md" href="/">
            Kembali ke Beranda
        </x-ui.button>
    </div>
</div>
