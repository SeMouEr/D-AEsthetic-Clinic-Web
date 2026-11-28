@props([
    'availablePoints' => 0,
    'pointValue' => 100, // Rp value per point from setting
    'inputName' => 'points_used',
    'maxDiscount' => null,
])

<div
    x-data="{
        available: {{ (int) $availablePoints }},
        rate: {{ (int) $pointValue }},
        pointsToUse: 0,
        get discountRp() {
            return this.pointsToUse * this.rate;
        },
        get remaining() {
            return Math.max(0, this.available - this.pointsToUse);
        },
        useAll() {
            this.pointsToUse = this.available;
        },
        validateInput() {
            if (this.pointsToUse < 0) this.pointsToUse = 0;
            if (this.pointsToUse > this.available) this.pointsToUse = this.available;
        }
    }"
    {{ $attributes->merge(['class' => 'bg-surface-raised border border-border-default rounded-lg p-4 sm:p-5 space-y-4']) }}
>
    <div class="flex items-center justify-between">
        <label class="text-xs sm:text-sm font-medium text-text-primary">
            Tukar Poin untuk Potongan Harga
        </label>
        <span class="text-xs text-text-secondary">
            Tersedia: <strong class="text-brand-primary tabular-nums font-mono" x-text="available.toLocaleString('id-ID') + ' Poin'"></strong>
        </span>
    </div>

    <div class="flex items-center gap-2">
        <div class="relative flex-1">
            <input
                type="number"
                name="{{ $inputName }}"
                x-model.number="pointsToUse"
                @input="validateInput()"
                min="0"
                :max="available"
                class="w-full h-10 px-3 bg-surface-raised border border-border-control rounded-md text-sm font-mono tabular-nums text-text-primary focus:outline-none focus:border-border-strong focus:ring-2 focus:ring-brand-secondary/20"
                placeholder="0"
            />
            <span class="absolute right-3 inset-y-0 flex items-center text-xs text-text-tertiary pointer-events-none">
                Poin
            </span>
        </div>
        <x-ui.button
            variant="secondary"
            size="md"
            type="button"
            @click="useAll()"
        >
            Gunakan Semua
        </x-ui.button>
    </div>

    <div class="pt-3 border-t border-border-subtle flex items-center justify-between text-xs sm:text-sm">
        <span class="text-text-secondary">Nilai Potongan:</span>
        <span class="font-bold text-brand-primary font-mono tabular-nums text-sm sm:text-base" x-text="'Rp ' + discountRp.toLocaleString('id-ID')"></span>
    </div>
</div>
