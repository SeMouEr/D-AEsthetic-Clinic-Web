<div class="flex items-center justify-between pt-6 mt-6 border-t border-border-default">
    {{-- Back --}}
    <template x-if="currentStep > 1 && currentStep < 6">
        <button type="button" x-on:click="back()" class="flex items-center gap-2 px-4 py-2.5 rounded-lg border border-border-default text-sm font-medium text-text-secondary hover:bg-surface-muted transition-colors">
            <x-ui.icon name="arrow-left" size="xs" />
            Kembali
        </button>
    </template>
    <template x-if="currentStep <= 1 || currentStep >= 6">
        <div></div>
    </template>

    {{-- Next / Submit --}}
    <template x-if="currentStep < 5">
        <button
            type="button"
            x-on:click="next()"
            class="flex items-center gap-2 px-6 py-2.5 rounded-lg bg-brand-primary text-text-inverse text-sm font-medium hover:bg-brand-primary-hover transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
            :disabled="
                (currentStep === 1 && !selectedTreatment) ||
                (currentStep === 2 && !selectedDate) ||
                (currentStep === 3 && !selectedTime) ||
                (currentStep === 4 && (!customer.name || !customer.whatsapp))
            "
        >
            Lanjutkan
            <x-ui.icon name="arrow-right" size="xs" />
        </button>
    </template>

    <template x-if="currentStep === 5">
        <button
            type="button"
            x-on:click="submit()"
            class="flex items-center gap-2 px-6 py-2.5 rounded-lg bg-brand-primary text-text-inverse text-sm font-medium hover:bg-brand-primary-hover transition-colors"
        >
            <x-ui.icon name="check" size="xs" />
            Konfirmasi Booking
        </button>
    </template>
</div>
