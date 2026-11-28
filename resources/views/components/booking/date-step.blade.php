<!-- Date Step Component -->
<div class="space-y-6">
    <h2 class="text-2xl font-sans font-bold text-brand-primary">Pilih Tanggal</h2>
    <p class="text-base text-text-secondary">Pilih tanggal yang tersedia.</p>
    <div class="grid grid-cols-7 gap-1">
        <!-- Weekday headers -->
        @php
            $weekdays = ['Min','Sen','Sel','Rab','Kam','Jum','Sab'];
        @endphp
        @foreach ($weekdays as $day)
            <div class="text-xs font-medium text-center text-text-secondary">{{ $day }}</div>
        @endforeach
        <!-- Generate days for current month -->
        @php
            $firstDayOfMonth = \Carbon\Carbon::now()->firstOfMonth();
            $daysInMonth = $firstDayOfMonth->daysInMonth;
            $startWeekday = $firstDayOfMonth->dayOfWeek; // 0=Sun, 1=Mon ...
            $today = \Carbon\Carbon::today();
        @endphp
        @for ($i = 0; $i < $startWeekday; $i++)
            <div></div>
        @endfor
        @for ($d = 1; $d <= $daysInMonth; $d++)
            @php
                $date = $firstDayOfMonth->copy()->day($d);
                $isPast = $date->lt($today);
                $isSelected = $selectedDate && $selectedDate === $date->toDateString();
            @endphp
            <button type="button" class="w-full py-2 text-sm rounded @if($isPast) opacity-50 cursor-not-allowed @elseif($isSelected) bg-brand-primary text-text-inverse @else bg-surface-raised text-text-primary border border-border-default hover:bg-surface-muted @endif"
                    @if(!$isPast) x-on:click="selectedDate = '{{ $date->toDateString() }}';"
                    @endif>
                {{ $d }}
            </button>
        @endfor
    </div>
    <div class="flex justify-between mt-4">
        <x-ui.button variant="secondary" @click="back()">Back</x-ui.button>
        <x-ui.button variant="primary" :disabled="!selectedDate" @click="next()">Continue to Time</x-ui.button>
    </div>
</div>
