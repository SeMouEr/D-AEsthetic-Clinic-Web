@props([
    'dates' => [], // array of ['date' => '2026-10-12', 'day' => 'Sen', 'dayNumber' => '12', 'available' => true]
    'slots' => [], // array of ['time' => '10:00', 'available' => true]
    'selectedDate' => null,
    'selectedTime' => null,
])

<div {{ $attributes->merge(['class' => 'w-full space-y-6']) }}>
    {{-- Date Selection Strip --}}
    <div>
        <label class="block text-xs sm:text-sm font-medium text-text-primary mb-2.5">
            Pilih Tanggal Kunjungan
        </label>
        <div class="flex gap-2 overflow-x-auto pb-2 scrollbar-none">
            @forelse($dates as $d)
                @php
                    $isDateActive = ($selectedDate === $d['date']);
                    $isDateDisabled = !($d['available'] ?? true);
                @endphp
                <button
                    type="button"
                    @if(!$isDateDisabled) @click="$dispatch('date-selected', '{{ $d['date'] }}')" @endif
                    @if($isDateDisabled) disabled aria-disabled="true" @endif
                    class="flex flex-col items-center justify-center min-w-[56px] h-16 rounded-md border text-center transition-colors duration-fast focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary {{ $isDateActive ? 'bg-brand-primary text-text-inverse border-brand-primary font-semibold' : ($isDateDisabled ? 'bg-surface-muted text-text-tertiary border-border-subtle cursor-not-allowed opacity-60' : 'bg-surface-raised text-text-primary border-border-default hover:border-border-strong hover:bg-surface-muted') }}"
                >
                    <span class="text-xs uppercase tracking-wider opacity-80">{{ $d['day'] }}</span>
                    <span class="text-base font-bold tabular-nums">{{ $d['dayNumber'] }}</span>
                </button>
            @empty
                <p class="text-xs text-text-secondary">Pilih tanggal dari kalender di bawah.</p>
            @endforelse
        </div>
    </div>

    {{-- Time Slots --}}
    <div>
        <label class="block text-xs sm:text-sm font-medium text-text-primary mb-2.5">
            Pilih Jam Operasional Tersedia
        </label>
        <div class="grid grid-cols-2 min-[360px]:grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-2 sm:gap-2.5">
            @forelse($slots as $slotItem)
                @php
                    $time = is_array($slotItem) ? ($slotItem['time'] ?? $slotItem) : $slotItem;
                    $isAvail = is_array($slotItem) ? ($slotItem['available'] ?? true) : true;
                    $isSlotActive = ($selectedTime === $time);
                @endphp
                <button
                    type="button"
                    @if($isAvail) @click="$dispatch('slot-selected', '{{ $time }}')" @endif
                    @if(!$isAvail) disabled aria-disabled="true" @endif
                    class="min-h-[44px] h-11 px-2.5 min-[360px]:px-3 rounded-md border text-xs sm:text-sm font-medium transition-colors duration-fast flex items-center justify-center gap-1 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary cursor-pointer {{ $isSlotActive ? 'bg-brand-primary text-text-inverse border-brand-primary font-semibold' : ($isAvail ? 'bg-surface-raised text-text-primary border-border-control hover:border-border-strong hover:bg-surface-muted' : 'bg-surface-muted text-text-tertiary border-border-subtle cursor-not-allowed opacity-60') }}"
                >
                    <span class="tabular-nums">{{ $time }}</span>
                    @if(!$isAvail)
                        <span class="text-xs text-text-tertiary ml-1">(Penuh)</span>
                    @endif
                </button>
            @empty
                <div class="col-span-full py-4 text-center text-xs text-text-secondary border border-border-subtle rounded-md bg-surface-muted/40">
                    Pilih tanggal terlebih dahulu untuk memuat slot waktu tersedia.
                </div>
            @endforelse
        </div>
    </div>
</div>
