<div class="bg-surface-raised border border-border-default rounded-lg p-5 shadow-none space-y-4 sticky top-24">
    <h3 class="text-sm font-semibold text-brand-primary">Ringkasan</h3>

    {{-- Treatment --}}
    <template x-if="selectedTreatment">
        <div class="space-y-3">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-lg bg-surface-muted overflow-hidden shrink-0">
                    <img :src="selectedTreatment.image" :alt="selectedTreatment.name" class="w-full h-full object-cover"  loading="lazy" decoding="async" />
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-semibold text-brand-primary truncate" x-text="selectedTreatment.name"></p>
                    <p class="text-xs text-text-secondary" x-text="selectedTreatment.category"></p>
                </div>
            </div>
            <div class="border-t border-border-subtle"></div>
        </div>
    </template>

    {{-- Date + Time --}}
    <template x-if="selectedDate">
        <div>
            <div class="flex items-center gap-2 text-sm text-text-secondary">
                <x-ui.icon name="calendar-days" size="xs" class="text-text-muted" />
                <span x-text="selectedDate"></span>
            </div>
        </div>
    </template>

    <template x-if="selectedTime">
        <div>
            <div class="flex items-center gap-2 text-sm text-text-secondary">
                <x-ui.icon name="clock" size="xs" class="text-text-muted" />
                <span x-text="selectedTime"></span>
            </div>
        </div>
    </template>

    {{-- Price --}}
    <template x-if="selectedTreatment">
        <div class="border-t border-border-subtle pt-3">
            <div class="flex items-center justify-between">
                <span class="text-xs text-text-secondary">Total</span>
                <div class="text-right">
                    <p class="text-base font-bold text-brand-primary">
                        Rp<span x-text="(selectedTreatment.promo_price ?? selectedTreatment.price).toLocaleString('id-ID')"></span>
                    </p>
                    <template x-if="selectedTreatment.promo_price">
                        <p class="text-xs text-text-muted line-through">
                            Rp<span x-text="selectedTreatment.price.toLocaleString('id-ID')"></span>
                        </p>
                    </template>
                </div>
            </div>
            <template x-if="selectedTreatment.points">
                <p class="text-xs text-brand-primary mt-1">+<span x-text="selectedTreatment.points"></span> poin membership</p>
            </template>
        </div>
    </template>

    {{-- Empty state --}}
    <template x-if="!selectedTreatment">
        <p class="text-xs text-text-muted text-center py-4">Pilih treatment untuk melihat ringkasan.</p>
    </template>
</div>
