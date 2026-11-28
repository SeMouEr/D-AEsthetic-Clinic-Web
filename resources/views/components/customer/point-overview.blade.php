@props(['customer'])

@php
    $availablePoints = (int) ($customer->available_points ?? $customer->availablePoints ?? 0);
    $lifetimePoints = (int) ($customer->lifetime_points ?? $customer->lifetimePoints ?? 0);
    $expireAt = $customer->points_expire_at ?? $customer->pointsExpireAt ?? null;
    $expireFormatted = is_object($expireAt) ? $expireAt->translatedFormat('d F Y') : ($customer->pointsExpireFull ?? ($customer->pointsExpireFormatted ?? null));
    $daysLeft = $customer->daysUntilPointsExpire ?? ($customer->daysUntilExpiry ?? null);
    if ($daysLeft === null && $expireAt && is_object($expireAt)) {
        $daysLeft = (int) max(0, ceil(now()->diffInDays($expireAt, false)));
    }
    $isExpiringSoon = $customer->isPointsExpiringSoon ?? ($customer->isExpiringSoon ?? false);
    $expiryMonths = (int) \App\Models\Setting::get('points_expiry_months', 6);
    $exchangeRate = (int) \App\Models\Setting::getPointExchangeRate();
    if (! $isExpiringSoon && $expireAt && is_object($expireAt)) {
        $isExpiringSoon = $expireAt->isFuture() && now()->diffInDays($expireAt) <= 30 && $availablePoints > 0;
    }
@endphp

<div class="bg-surface rounded-lg p-5 sm:p-6 border border-border-default shadow-none">
    <div class="flex items-start justify-between gap-3 mb-4">
        <div class="min-w-0">
            <h3 class="text-sm sm:text-base font-semibold text-text-primary font-sans">Ringkasan Poin</h3>
            <p class="text-xs text-text-muted mt-0.5">Saldo poin yang bisa dipakai sebagai potongan bayar.</p>
        </div>
        <a 
            href="{{ route('customer.points') }}" 
            class="min-h-[44px] inline-flex items-center gap-1 text-xs font-semibold text-text-link hover:underline whitespace-nowrap shrink-0 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
        >
            <span>Riwayat Poin</span>
            <span aria-hidden="true">&rarr;</span>
        </a>
    </div>

    <div class="rounded-md bg-surface-muted p-4 border border-border-default space-y-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary">Nilai Potongan Belanja</span>
            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-sm bg-warning-subtle text-warning border border-warning/30 text-xs font-mono font-bold tabular-nums">
                {{ number_format($availablePoints) }} Poin
            </span>
        </div>
        <div class="text-2xl sm:text-3xl font-extrabold text-brand-primary font-mono tracking-tight tabular-nums whitespace-nowrap">
            Rp {{ number_format($availablePoints * $exchangeRate, 0, ',', '.') }}
        </div>
        <p class="text-xs text-text-secondary">
            1 Poin = Rp {{ number_format($exchangeRate, 0, ',', '.') }} potongan langsung saat bayar di kasir atau booking.
        </p>
    </div>

    @if($expireFormatted)
        <!-- Masa Aktif Poin Panel -->
        <div class="mt-4 p-3.5 rounded-md border {{ $isExpiringSoon ? 'bg-danger-subtle border-danger/30' : 'bg-surface-muted border-border-default' }} flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
            <div class="flex items-start sm:items-center gap-2.5">
                <div class="w-7 h-7 rounded-sm {{ $isExpiringSoon ? 'bg-danger-subtle text-danger' : 'bg-surface-raised text-text-primary border border-border-subtle' }} flex items-center justify-center shrink-0">
                    <x-ui.icon name="clock" size="xs" />
                </div>
                <div>
                    <span class="text-xs uppercase font-bold tracking-wider {{ $isExpiringSoon ? 'text-danger' : 'text-text-muted' }} block">Masa Aktif Poin</span>
                    <p class="text-xs font-semibold {{ $isExpiringSoon ? 'text-danger font-bold' : 'text-text-primary' }}">
                        Berlaku sampai: <span class="font-bold underline decoration-accent">{{ $expireFormatted }}</span>
                        @if($daysLeft !== null && $daysLeft <= 60)
                            <span class="text-xs {{ $isExpiringSoon ? 'text-danger font-bold' : 'text-text-muted' }}">({{ $daysLeft }} hari lagi)</span>
                        @endif
                    </p>
                </div>
            </div>
            <div class="text-xs {{ $isExpiringSoon ? 'text-danger' : 'text-text-muted' }} flex items-center gap-1 sm:text-right">
                <x-ui.icon name="sparkles" size="xs" class="text-warning shrink-0" />
                <span>Otomatis +{{ $expiryMonths }} bulan tiap transaksi</span>
            </div>
        </div>
    @endif
</div>
