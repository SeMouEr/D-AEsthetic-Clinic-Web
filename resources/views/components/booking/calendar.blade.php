@props(['month' => null, 'year' => null])

@php
$month = $month ?? now()->month;
$year = $year ?? now()->year;
$firstDay = \Carbon\Carbon::create($year, $month, 1);
$daysInMonth = $firstDay->daysInMonth;
$startDow = $firstDay->dayOfWeek; // 0=Sun
$today = now()->format('Y-m-d');
$dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
@endphp

<div class="bg-surface-raised rounded-lg border border-border-default shadow-none p-4">
    {{-- Month header --}}
    <div class="flex items-center justify-between mb-4">
        <button type="button" class="p-1.5 rounded-lg text-text-secondary hover:bg-surface-muted transition-colors" x-on:click="prevMonth()" aria-label="Bulan sebelumnya">
            <x-ui.icon name="chevron-left" size="sm" />
        </button>
        <h3 class="text-sm font-semibold text-brand-primary" x-text="monthNames[currentMonth] + ' ' + currentYear">{{ $firstDay->translatedFormat('F Y') }}</h3>
        <button type="button" class="p-1.5 rounded-lg text-text-secondary hover:bg-surface-muted transition-colors" x-on:click="nextMonth()" aria-label="Bulan berikutnya">
            <x-ui.icon name="chevron-right" size="sm" />
        </button>
    </div>

    {{-- Day labels --}}
    <div class="grid grid-cols-7 gap-1 mb-2">
        @foreach($dayNames as $dn)
        <div class="text-center text-xs font-semibold text-text-muted uppercase">{{ $dn }}</div>
        @endforeach
    </div>

    {{-- Day grid --}}
    <div class="grid grid-cols-7 gap-1">
        {{-- Empty cells before first day --}}
        @for($i = 0; $i < $startDow; $i++)
            <div></div>
        @endfor

        @for($d = 1; $d <= $daysInMonth; $d++)
        @php
            $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
            $isPast = $dateStr < $today;
        @endphp
        <button
            type="button"
            class="aspect-square flex items-center justify-center rounded-lg text-sm transition-colors"
            :class="selectedDate === '{{ $dateStr }}'
                ? 'bg-brand-primary text-white font-semibold'
                : '{{ $isPast ? 'text-text-muted cursor-not-allowed' : 'text-brand-primary hover:bg-surface-muted' }}'"
            @if(!$isPast)
                x-on:click="selectedDate = '{{ $dateStr }}'"
            @else
                disabled
            @endif
        >
            {{ $d }}
        </button>
        @endfor
    </div>
</div>
