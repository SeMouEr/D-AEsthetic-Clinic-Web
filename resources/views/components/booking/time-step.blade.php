<!-- Time Step Component -->
<div class="space-y-6">
    <h2 class="text-2xl font-sans font-bold text-brand-primary">Pilih Jam</h2>
    <p class="text-base text-text-secondary">Pilih slot waktu yang tersedia.</p>
    @php
        $times = \App\Models\Setting::getValidBookingSlots();
        $unavailable = [];
    @endphp
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-2">
        @foreach ($times as $time)
            @php
                $isUnavailable = in_array($time, $unavailable);
                $isSelected = $selectedTime === $time;
            @endphp
            <button type="button"
                    class="w-full py-2 text-sm rounded @if($isUnavailable) bg-surface-muted text-text-muted cursor-not-allowed opacity-60 @elseif($isSelected) bg-brand-primary text-text-inverse @else bg-surface-raised text-text-primary border border-border-default hover:bg-surface-muted @endif"
                    @if(!$isUnavailable) x-on:click="selectedTime = '{{ $time }}';" @endif>
                {{ $time }}
                @if($isUnavailable)
                    <span class="ml-1 text-xs">(Tidak tersedia)</span>
                @endif
            </button>
        @endforeach
    </div>
    <div class="flex justify-between mt-4">
        <x-ui.button variant="secondary" @click="back()">Back</x-ui.button>
        <x-ui.button variant="primary" :disabled="!selectedTime" @click="next()">Continue to Information</x-ui.button>
    </div>
</div>
