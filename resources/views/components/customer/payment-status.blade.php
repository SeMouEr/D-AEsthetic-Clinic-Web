@props(['status' => 'Unpaid', 'method' => null, 'size' => 'sm'])

@php
    $isPaid = $status === 'Paid';
    $pad = $size === 'sm' ? 'px-2 py-0.5 text-xs' : 'px-2.5 py-1 text-xs';
@endphp

<span class="inline-flex items-center gap-1.5 rounded-full border font-medium {{ $isPaid ? 'bg-success-subtle text-success border-success/30' : 'bg-warning-subtle text-warning border-warning/30' }} {{ $pad }}">
    @if($isPaid)
        <svg class="w-3 h-3 text-success" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path>
        </svg>
        <span>Lunas</span>
        @if($method)
            <span class="text-success font-normal">({{ $method }})</span>
        @endif
    @else
        <svg class="w-3 h-3 text-warning" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
        </svg>
        <span>Belum Bayar</span>
    @endif
</span>
