<!-- Treatment Step Component -->
<div class="space-y-6">
    <h2 class="text-2xl font-sans font-bold text-brand-primary">Pilih Treatment</h2>
    <p class="text-base text-text-secondary">Pilih satu treatment untuk booking ini.</p>
    <div class="flex items-center mb-4">
        <input type="text" placeholder="Search Treatment" class="w-full rounded border-border-control focus:border-brand-primary focus:ring-1 focus:ring-brand-primary bg-surface-raised text-text-primary" />
        <!-- Category filter can be added here -->
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach ($treatments as $treatment)
            <x-booking.treatment-option :treatment="$treatment" :selected="($preselected && $preselected === $treatment['slug']) || ($selectedTreatment && $selectedTreatment['slug'] === $treatment['slug'])" />
        @endforeach
    </div>
    <div class="flex justify-end mt-4">
        <x-ui.button variant="primary" :disabled="!$selectedTreatment" @click="next()">
            Continue to Date
        </x-ui.button>
    </div>
</div>
