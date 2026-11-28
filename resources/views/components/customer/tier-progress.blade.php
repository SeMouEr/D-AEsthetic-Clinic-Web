@props(['customer', 'tierProgress' => null, 'tierRetention' => null])

@php
    $current = (int) ($customer->lifetimePoints ?? $customer->lifetime_points ?? 0);
    $currentTier = (string) ($customer->tier ?? $customer->tier_name ?? 'Bronze');
    $currentMul = (float) \App\Models\Setting::getTierMultiplier($currentTier);
    $currentMulLabel = rtrim(rtrim(number_format($currentMul, 2, '.', ''), '0'), '.') . 'x';
    $currentCashback = \App\Models\Setting::formatTierCashbackLabel($currentTier);

    if ($tierProgress) {
        $nextTier = $tierProgress['next_tier'] ?? null;
        $nextThreshold = $tierProgress['next_threshold'] ?? null;
        $pointsNeeded = $tierProgress['points_needed'] ?? 0;
        $progress = $tierProgress['percentage'] ?? 0;
    } else {
        // Query database tiers or fallback
        $dbTiers = \App\Models\MembershipTier::orderBy('min_lifetime_points', 'asc')->get();
        if ($dbTiers->isNotEmpty()) {
            $tiers = $dbTiers->pluck('min_lifetime_points', 'name')->toArray();
        } else {
            $tiers = ['Bronze' => 0, 'Silver' => 1000, 'Gold' => 3000];
        }

        $nextTier = null;
        $nextThreshold = null;
        $tiersOrdered = array_keys($tiers);
        foreach ($tiersOrdered as $index => $tierName) {
            if ($tierName === $currentTier && isset($tiersOrdered[$index + 1])) {
                $nextTier = $tiersOrdered[$index + 1];
                $nextThreshold = $tiers[$nextTier];
                break;
            }
        }
        $currentTierThreshold = $tiers[$currentTier] ?? 0;
        $progress = $nextThreshold 
            ? min(100, max(0, ($current - $currentTierThreshold) / max(1, $nextThreshold - $currentTierThreshold) * 100)) 
            : 100;
        $pointsNeeded = $nextThreshold ? max(0, $nextThreshold - $current) : 0;
    }
@endphp

@php
    $hasUpgrade = (bool) $nextTier;
    $hasRetention = ! empty($tierRetention['applicable']);
    $defaultTab = ($hasRetention && (! $hasUpgrade || ! empty($tierRetention['is_expiring_soon']))) ? 'retain' : 'upgrade';
@endphp

<div
    @if($hasUpgrade && $hasRetention)
        x-data="{ tab: @js($defaultTab) }"
    @endif
    class="rounded-lg border border-border-default bg-surface p-5 sm:p-6 shadow-none space-y-4"
>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-brand-primary shrink-0" aria-hidden="true"></span>
            <h3 class="text-sm font-semibold text-text-primary font-sans">Status &amp; Progres Level</h3>
        </div>
        @if(!$hasUpgrade)
            <span class="text-xs font-semibold text-warning bg-warning-subtle border border-warning/30 px-2.5 py-0.5 rounded-sm">Level Tertinggi ({{ $currentTier }})</span>
        @endif
    </div>

    @if($hasUpgrade && $hasRetention)
        <div role="tablist" aria-label="Pilih target keanggotaan" class="grid grid-cols-2 gap-1 p-1 rounded-md bg-surface-muted border border-border-default">
            <button
                type="button"
                role="tab"
                @click="tab = 'upgrade'"
                :aria-selected="(tab === 'upgrade').toString()"
                :class="tab === 'upgrade' ? 'bg-surface-raised text-text-primary font-semibold border border-border-subtle' : 'text-text-secondary hover:text-text-primary font-medium border border-transparent'"
                class="min-h-[44px] px-3 py-2 rounded-sm text-xs transition-colors cursor-pointer flex items-center justify-center gap-1.5 text-center"
            >
                <span>Naik ke {{ $nextTier }}</span>
            </button>
            <button
                type="button"
                role="tab"
                @click="tab = 'retain'"
                :aria-selected="(tab === 'retain').toString()"
                :class="tab === 'retain' ? 'bg-surface-raised text-text-primary font-semibold border border-border-subtle' : 'text-text-secondary hover:text-text-primary font-medium border border-transparent'"
                class="min-h-[44px] px-3 py-2 rounded-sm text-xs transition-colors cursor-pointer flex items-center justify-center gap-1.5 text-center whitespace-nowrap"
            >
                <span>Jaga {{ $currentTier }}</span>
                @if(!empty($tierRetention['is_expiring_soon']))
                    <span class="w-2 h-2 rounded-full bg-warning shrink-0" aria-hidden="true"></span>
                @endif
            </button>
        </div>
    @endif

    @if($hasUpgrade)
        <div
            @if($hasUpgrade && $hasRetention) x-show="tab === 'upgrade'" x-cloak @endif
            class="space-y-2.5"
        >
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <span class="text-xs font-medium text-text-secondary">
                    Menuju level <strong class="text-text-primary">{{ $nextTier }}</strong>
                </span>
                <span class="text-xs font-semibold font-mono text-text-secondary tabular-nums">{{ round($progress) }}% tercapai</span>
            </div>

            <div class="flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5 font-mono tabular-nums">
                <span class="text-base font-bold text-text-primary">{{ number_format($current) }}</span>
                <span class="text-xs text-text-secondary">dari {{ number_format($nextThreshold) }} poin</span>
            </div>

            <div class="w-full bg-surface-muted rounded-full h-2.5 overflow-hidden p-0.5 border border-border-default">
                <div class="bg-brand-primary h-1.5 rounded-full transition-all duration-500" style="width: {{ $progress }}%"></div>
            </div>

            <p class="text-xs text-text-secondary leading-relaxed">
                Kumpulkan <strong class="text-text-primary font-mono tabular-nums">{{ number_format($pointsNeeded) }} poin</strong> lagi untuk naik ke level <strong class="text-text-primary">{{ $nextTier }}</strong>.
            </p>
        </div>
    @else
        <p class="text-xs text-text-secondary leading-relaxed">
            @if($currentCashback)
                Selamat! Anda berada di level tertinggi dengan bonus <strong class="text-text-primary">Cashback Poin {{ $currentCashback }}</strong> ({{ $currentMulLabel }} poin tiap transaksi).
            @else
                Selamat! Anda berada di level tertinggi dengan perolehan poin {{ $currentMulLabel }}{{ $currentMul > 1.0 ? ' lebih cepat' : '' }}.
            @endif
        </p>
    @endif

    @if($hasRetention)
        <div
            @if($hasUpgrade && $hasRetention)
                x-show="tab === 'retain'" x-cloak
            @else
                class="pt-4 border-t border-border-subtle"
            @endif
        >
            <x-customer.retention-quest
                :tierRetention="$tierRetention"
                :tierName="$currentTier"
                :showDurationInTitle="true"
            />
        </div>
    @endif
</div>

