<div x-show="currentStep === 5" x-cloak class="space-y-6">
    <h2 class="text-lg font-semibold text-brand-primary">Ringkasan Booking</h2>
    <p class="text-sm text-text-secondary">Periksa kembali detail reservasi sebelum mengonfirmasi.</p>

    <div class="bg-surface-raised border border-border-default rounded-lg p-5 shadow-none space-y-4">
        {{-- Treatment --}}
        <div class="flex items-start justify-between">
            <div>
                <span class="text-xs uppercase tracking-wider text-text-muted font-bold">Treatment</span>
                <p class="text-sm font-semibold text-brand-primary mt-0.5" x-text="selectedTreatment?.name ?? '-'"></p>
            </div>
            <button type="button" class="text-xs text-brand-primary hover:underline" x-on:click="currentStep = 1">Ubah</button>
        </div>

        <div class="border-t border-border-subtle"></div>

        {{-- Date --}}
        <div class="flex items-start justify-between">
            <div>
                <span class="text-xs uppercase tracking-wider text-text-muted font-bold">Tanggal</span>
                <p class="text-sm font-semibold text-brand-primary mt-0.5" x-text="selectedDate ?? '-'"></p>
            </div>
            <button type="button" class="text-xs text-brand-primary hover:underline" x-on:click="currentStep = 2">Ubah</button>
        </div>

        <div class="border-t border-border-subtle"></div>

        {{-- Time --}}
        <div class="flex items-start justify-between">
            <div>
                <span class="text-xs uppercase tracking-wider text-text-muted font-bold">Waktu</span>
                <p class="text-sm font-semibold text-brand-primary mt-0.5" x-text="selectedTime ?? '-'"></p>
            </div>
            <button type="button" class="text-xs text-brand-primary hover:underline" x-on:click="currentStep = 3">Ubah</button>
        </div>

        <div class="border-t border-border-subtle"></div>

        {{-- Customer info --}}
        <div class="flex items-start justify-between">
            <div>
                <span class="text-xs uppercase tracking-wider text-text-muted font-bold">Informasi</span>
                <p class="text-sm text-brand-primary mt-0.5" x-text="customer.name || '-'"></p>
                <p class="text-xs text-text-secondary" x-text="customer.whatsapp || '-'"></p>
            </div>
            <button type="button" class="text-xs text-brand-primary hover:underline" x-on:click="currentStep = 4">Ubah</button>
        </div>

        <div class="border-t border-border-subtle"></div>

        {{-- Price --}}
        <div>
            <span class="text-xs uppercase tracking-wider text-text-muted font-bold">Total</span>
            <p class="text-lg font-bold text-brand-primary mt-0.5">
                Rp<span x-text="(selectedTreatment?.promo_price ?? selectedTreatment?.price ?? 0).toLocaleString('id-ID')"></span>
            </p>
            <template x-if="selectedTreatment?.promo_price">
                <p class="text-xs text-text-muted line-through">
                    Rp<span x-text="(selectedTreatment?.price ?? 0).toLocaleString('id-ID')"></span>
                </p>
            </template>
        </div>
    </div>

    {{-- Notes --}}
    <template x-if="customer.notes">
        <div class="bg-surface-muted border border-border-default rounded-lg p-4">
            <span class="text-xs uppercase tracking-wider text-text-muted font-bold">Catatan</span>
            <p class="text-sm text-text-secondary mt-1" x-text="customer.notes"></p>
        </div>
    </template>

    <x-booking.navigation />
</div>
