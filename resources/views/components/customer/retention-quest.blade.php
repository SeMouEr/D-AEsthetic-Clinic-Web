@props([
    'tierRetention',
    'tierName' => 'Silver',
    'showDurationInTitle' => false,
])

@php
    $durationMonths = (int) ($tierRetention['duration_months'] ?? 12);
    $currentSpend = (float) ($tierRetention['current_spend'] ?? 0);
    $minSpend = (float) ($tierRetention['min_spend'] ?? 0);
    $remainingSpend = (float) ($tierRetention['remaining_spend'] ?? 0);
    $percentage = (int) ($tierRetention['percentage'] ?? 0);
    $isQualified = ! empty($tierRetention['is_qualified']);
    $isExpiringSoon = ! empty($tierRetention['is_expiring_soon']);
    $daysRemaining = (int) ($tierRetention['days_remaining'] ?? 0);
    $expiresFormatted = (string) ($tierRetention['expires_formatted'] ?? '-');
    $timeRemainingLabel = (string) ($tierRetention['time_remaining_label'] ?? "s/d {$expiresFormatted}");
    $silverMilestone = $tierRetention['silver_milestone'] ?? null;

    $formatShortRupiah = static function (float $amount): string {
        if ($amount >= 1000000) {
            $millions = $amount / 1000000;
            $formatted = fmod($millions, 1.0) === 0.0
                ? number_format($millions, 0, ',', '.')
                : rtrim(rtrim(number_format($millions, 1, ',', '.'), '0'), ',');

            return 'Rp ' . $formatted . ' jt';
        }

        return 'Rp ' . number_format($amount, 0, ',', '.');
    };
@endphp

<div class="space-y-3">
    {{-- Header: Quest title & Calm time/status badge --}}
    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
        <span class="font-semibold text-text-primary">
            Pertahankan {{ $tierName }}@if($showDurationInTitle) ({{ $durationMonths }} Bulan)@endif
        </span>

        @if($isQualified)
            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-sm text-xs font-semibold bg-success-subtle text-success border border-success/30">
                <x-ui.icon name="check" size="xs" />
                <span>Target Tercapai</span>
            </span>
        @elseif($isExpiringSoon)
            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-sm text-xs font-semibold bg-warning-subtle text-warning border border-warning/30">
                <span>Sisa {{ $daysRemaining }} hari</span>
            </span>
        @else
            <span class="px-2.5 py-0.5 rounded-sm text-xs font-medium bg-surface-muted text-text-secondary border border-border-default">
                {{ $timeRemainingLabel }}
            </span>
        @endif
    </div>

    {{-- Stacked Metric Row (Anti-wrap on 360px, clear hierarchy on PC) --}}
    <div class="space-y-1">
        <div class="flex items-center justify-between gap-2 text-xs">
            <span class="text-text-secondary">Belanja periode ini</span>
            <span class="font-mono font-semibold text-text-primary tabular-nums">{{ $percentage }}%</span>
        </div>
        <div class="flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5 font-mono tabular-nums">
            <span class="text-base sm:text-lg font-bold text-text-primary">
                Rp {{ number_format($currentSpend, 0, ',', '.') }}
            </span>
            <span class="text-xs text-text-secondary">
                dari target Rp {{ number_format($minSpend, 0, ',', '.') }}
            </span>
        </div>
    </div>

    {{-- Milestone Progress Track --}}
    <div class="space-y-1.5">
        <div class="relative w-full bg-surface-muted rounded-full h-3 overflow-hidden p-0.5 border border-border-default">
            <div
                class="{{ $isQualified ? 'bg-success' : 'bg-brand-primary' }} h-full rounded-full transition-all duration-500"
                style="width: {{ $percentage }}%"
            ></div>
            @if(!empty($silverMilestone))
                <div
                    class="absolute inset-y-0 w-0.5 bg-border-strong/70 pointer-events-none"
                    style="left: {{ $silverMilestone['percentage'] }}%"
                    title="Batas Aman Silver: Rp {{ number_format($silverMilestone['min_spend'], 0, ',', '.') }}"
                    aria-hidden="true"
                ></div>
            @endif
        </div>

        @if(!empty($silverMilestone))
            <div class="grid grid-cols-3 items-start gap-1 text-xs font-mono tabular-nums text-text-secondary">
                <span class="text-left">Rp 0</span>
                <span class="text-center font-medium {{ !empty($silverMilestone['reached']) ? 'text-success font-semibold' : 'text-text-secondary' }}">
                    @if(!empty($silverMilestone['reached']))&#10003; @endif Silver {{ $formatShortRupiah((float) $silverMilestone['min_spend']) }}
                </span>
                <span class="text-right font-semibold {{ $isQualified ? 'text-success' : 'text-text-primary' }}">
                    {{ $tierName }} {{ $formatShortRupiah($minSpend) }}
                </span>
            </div>
        @else
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-text-secondary">
                <span class="font-mono tabular-nums">Rp 0</span>
                <span>Berlaku s/d <strong class="font-mono font-semibold text-text-primary">{{ $expiresFormatted }}</strong></span>
            </div>
        @endif
    </div>

    {{-- Action Guidance & What Counts Footer --}}
    <div class="pt-2.5 border-t border-border-subtle space-y-1.5 text-xs leading-relaxed">
        @if($isQualified)
            <p class="text-text-secondary">
                Target belanja sudah terpenuhi. Level <strong class="text-text-primary">{{ $tierName }}</strong> Anda otomatis diperpanjang setelah <strong class="text-text-primary">{{ $expiresFormatted }}</strong>.
            </p>
        @else
            <p class="text-text-secondary">
                Belanja <strong class="text-text-primary font-mono tabular-nums">Rp {{ number_format($remainingSpend, 0, ',', '.') }}</strong> lagi sebelum <strong class="text-text-primary">{{ $expiresFormatted }}</strong> agar level {{ $tierName }} tetap aktif.
            </p>
            @if(!empty($silverMilestone))
                <p class="text-text-secondary">
                    @if(!empty($silverMilestone['reached']))
                        <span class="text-success font-semibold">Batas aman Silver ({{ $formatShortRupiah((float) $silverMilestone['min_spend']) }}) sudah tercapai.</span>
                    @else
                        Batas aman Silver: tambah <strong class="text-text-primary font-mono tabular-nums">Rp {{ number_format((float) $silverMilestone['remaining'], 0, ',', '.') }}</strong> lagi agar minimal tetap di level Silver.
                    @endif
                </p>
            @endif
        @endif

        <p class="flex items-start gap-1.5 text-xs text-text-tertiary">
            <x-ui.icon name="info" size="xs" class="shrink-0 mt-0.5 text-text-tertiary" />
            <span>Dihitung dari pembayaran bersih treatment &amp; pembelian skincare. Penukaran poin tidak menurunkan level.</span>
        </p>
    </div>
</div>
