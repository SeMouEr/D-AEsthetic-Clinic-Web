@props([
    'points' => 0,
    'equivalentRupiah' => null,
    'rate' => 100, // default Rp 100 per 1 point if not provided
])

@php
    $pts = (int) $points;
    $rupiahValue = $equivalentRupiah ?? ($pts * $rate);
@endphp

<div {{ $attributes->merge(['class' => 'bg-surface-raised border border-border-default rounded-lg p-4 sm:p-5 flex flex-col justify-between']) }}>
    <span class="text-xs font-medium text-text-secondary block mb-1">Saldo Poin Aktif</span>
    
    <div class="flex items-baseline gap-1.5 my-1">
        <span class="text-3xl sm:text-4xl font-bold font-mono tabular-nums text-brand-primary">
            {{ number_format($pts, 0, ',', '.') }}
        </span>
        <span class="text-xs text-text-secondary font-medium">Poin</span>
    </div>

    @if($rupiahValue > 0)
        <p class="text-xs text-text-secondary mt-1">
            Setara dengan <strong class="text-text-primary font-semibold">Rp {{ number_format($rupiahValue, 0, ',', '.') }}</strong>
        </p>
    @endif
</div>
