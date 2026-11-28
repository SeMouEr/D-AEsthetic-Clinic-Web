@props([
    'booking' => null,
    'date' => '',
    'time' => '',
    'treatment' => '',
    'doctor' => null,
    'status' => 'Pending',
    'statusVariant' => 'warning',
    'code' => null,
    'href' => null,
    'variant' => 'upcoming', // upcoming, list, compact
])

@php
    if ($booking) {
        $date = $date ?: ($booking->booking_date?->translatedFormat('l, d F Y') ?? $booking->date ?? '');
        $time = $time ?: (($booking->booking_time ?? $booking->time ?? '') . (str_contains($booking->booking_time ?? '', 'WIB') ? '' : ' WIB'));
        $treatment = $treatment ?: ($booking->treatment?->name ?? $booking->treatment ?? $booking->item?->name ?? 'Perawatan Medis');
        $doctor = $doctor ?: ($booking->teamMember?->name ?? $booking->doctor ?? null);
        $status = $status !== 'Pending' ? $status : (\Illuminate\Support\Str::headline($booking->status ?? 'Pending'));
        $code = $code ?: ($booking->booking_code ?? $booking->code ?? null);
        $href = $href ?: ($booking->id ? route('customer.booking.show', $booking->id) : null);
    }

    $badgeVariants = [
        'Confirmed' => 'success',
        'Completed' => 'neutral',
        'Cancelled' => 'danger',
        'Pending' => 'warning',
        'In_Progress' => 'info',
    ];
    $bVariant = $badgeVariants[$status] ?? $statusVariant;
@endphp

@if($variant === 'compact')
    <div {{ $attributes->merge(['class' => 'p-3 bg-surface-raised border border-border-default rounded-md flex items-center justify-between gap-3 text-xs']) }}>
        <div class="min-w-0">
            <p class="font-semibold text-text-primary truncate">{{ $treatment }}</p>
            <p class="text-text-secondary font-mono">{{ $date }} &bull; {{ $time }}</p>
        </div>
        <x-ui.badge :variant="$bVariant" size="sm">{{ $status }}</x-ui.badge>
    </div>

@elseif($variant === 'list')
    <div {{ $attributes->merge(['class' => 'p-4 sm:p-5 bg-surface-raised border border-border-default rounded-lg flex flex-col sm:flex-row sm:items-center justify-between gap-4 transition-colors hover:border-border-strong']) }}>
        <div class="flex items-start gap-4">
            <div class="min-w-0">
                <div class="flex items-center gap-2 mb-1">
                    <x-ui.badge :variant="$bVariant" size="sm">{{ $status }}</x-ui.badge>
                    @if($code)
                        <span class="text-xs font-mono text-text-tertiary">#{{ $code }}</span>
                    @endif
                </div>
                <h4 class="font-sans text-base font-semibold text-text-primary">{{ $treatment }}</h4>
                <p class="text-xs text-text-secondary mt-1">
                    {{ $date }} pukul {{ $time }}
                    @if($doctor) &bull; dr. {{ $doctor }} @endif
                </p>
            </div>
        </div>

        @if($href)
            <div class="shrink-0 self-end sm:self-center">
                <x-ui.button variant="secondary" size="sm" :href="$href">
                    Lihat detail
                </x-ui.button>
            </div>
        @endif
    </div>

@else
    {{-- Default / Upcoming Variant --}}
    <article {{ $attributes->merge(['class' => 'p-5 sm:p-6 bg-surface-raised border border-border-default rounded-lg transition-colors hover:border-border-strong']) }}>
        <div class="flex items-center justify-between gap-3 border-b border-border-subtle pb-3.5 mb-4">
            <div class="flex items-center gap-2">
                <span class="text-xs font-semibold text-text-secondary uppercase tracking-wider">Jadwal Booking</span>
                @if($code)
                    <span class="text-xs font-mono text-text-tertiary">#{{ $code }}</span>
                @endif
            </div>
            <x-ui.badge :variant="$bVariant" size="sm">{{ $status }}</x-ui.badge>
        </div>

        <div class="space-y-1 mb-5">
            <div class="text-lg sm:text-xl font-bold font-sans text-brand-primary">
                {{ $date }}, {{ $time }}
            </div>
            <h3 class="text-base font-semibold text-text-primary">{{ $treatment }}</h3>
            @if($doctor)
                <p class="text-xs text-text-secondary">Dokter: dr. {{ $doctor }}</p>
            @endif
        </div>

        @if($href)
            <div class="pt-3 border-t border-border-subtle flex justify-end">
                <x-ui.button variant="secondary" size="sm" :href="$href">
                    Lihat detail kunjungan &rarr;
                </x-ui.button>
            </div>
        @endif
    </article>
@endif
