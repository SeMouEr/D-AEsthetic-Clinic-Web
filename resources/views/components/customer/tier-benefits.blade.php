@props(['customer', 'welcomeBonusPoints' => 10, 'welcomeBonusEnabled' => true])

@php
    $currentTier = (string) ($customer->tier ?? $customer->tier_name ?? 'Bronze');
    $dbTiers = \App\Models\MembershipTier::orderBy('min_lifetime_points', 'asc')->get();
    $multipliers = \App\Models\Setting::getAllTierMultipliers();
    $exchangeRate = (int) \App\Models\Setting::getPointExchangeRate();
    $formattedExchangeRate = number_format($exchangeRate, 0, ',', '.');
    $formatMulLabel = fn (float $mul): string => rtrim(rtrim(number_format($mul, 2, '.', ''), '0'), '.');

    if ($dbTiers->isNotEmpty()) {
        $tiers = $dbTiers->map(function ($t) use ($welcomeBonusEnabled, $welcomeBonusPoints, $multipliers, $formattedExchangeRate, $formatMulLabel) {
            $colorMap = ['Bronze' => 'amber', 'Silver' => 'slate', 'Gold' => 'yellow'];
            $multiplier = (float) ($multipliers[$t->name] ?? \App\Models\Setting::getTierMultiplier($t->name));
            $mulLabel = $formatMulLabel($multiplier);

            $basePerks = is_array($t->perks) ? $t->perks : [];
            // Filter out old percentage discount perks & stale hardcoded multiplier/exchange rate perks
            $filteredPerks = array_filter($basePerks, function ($b) {
                $lower = strtolower((string) $b);
                if (str_contains($lower, 'diskon')) {
                    return false;
                }

                return ! preg_match('/(\b\d+(?:[.,]\d+)?x\b|double\s*point|poin\s*ganda|akselerasi|pengali|poin\s*ekstra|cashback\s*poin|1\s*poin\s*=\s*rp|level\s*member\s*tetap\s*terjaga)/i', (string) $b);
            });

            $benefits = array_merge([
                \App\Models\Setting::formatTierBenefitSummary($t->name),
                "Tukarkan poin langsung: 1 Poin = Rp {$formattedExchangeRate} potongan tagihan",
                'Level member tetap terjaga saat poin ditukarkan untuk potongan harga',
            ], $filteredPerks);

            if (\App\Models\Setting::isTierRetentionEnabled() && in_array($t->name, ['Silver', 'Gold'], true)) {
                $retMin = number_format(\App\Models\Setting::getTierRetentionMinSpend($t->name), 0, ',', '.');
                $retMonths = \App\Models\Setting::getTierRetentionMonths();
                $benefits[] = "Jaga level: belanja minimal Rp {$retMin} setiap {$retMonths} bulan.";
            }

            $benefits = array_values(array_filter($benefits, function (string $benefit) use ($welcomeBonusEnabled): bool {
                return $welcomeBonusEnabled || ! preg_match('/Welcome bonus\\s+\\d+\\s+poin/i', $benefit);
            }));

            $benefits = array_map(function (string $benefit) use ($welcomeBonusPoints): string {
                return (string) preg_replace('/Welcome bonus\\s+\\d+\\s+poin/i', 'Welcome bonus '.$welcomeBonusPoints.' poin', $benefit);
            }, $benefits);

            return [
                'name' => $t->name,
                'multiplier' => $multiplier,
                'multiplier_label' => $mulLabel,
                'points' => 'Mulai ' . number_format($t->min_lifetime_points) . ' Poin',
                'color' => $colorMap[$t->name] ?? 'amber',
                'benefits' => $benefits,
            ];
        })->toArray();
    } else {
        $minSilver = (int) \App\Models\Setting::get('min_silver_points', 1000);
        $minGold = (int) \App\Models\Setting::get('min_gold_points', 3000);

        $fallbackSpecs = [
            [
                'name' => 'Bronze',
                'min_points' => 0,
                'color' => 'amber',
                'extra_benefits' => [
                    'Konsultasi dokter awal gratis',
                    'Akses promo reguler klinik',
                ],
            ],
            [
                'name' => 'Silver',
                'min_points' => $minSilver,
                'color' => 'slate',
                'extra_benefits' => [
                    'Akses promo khusus member Silver',
                    'Akses awal promo flash sale',
                ],
            ],
            [
                'name' => 'Gold',
                'min_points' => $minGold,
                'color' => 'yellow',
                'extra_benefits' => [
                    'Prioritas Reservasi & Pendampingan Konsultasi Medis',
                    'Akses promo flash sale & layanan eksklusif',
                ],
            ],
        ];

        $tiers = array_map(function (array $spec) use ($multipliers, $formattedExchangeRate, $formatMulLabel): array {
            $mul = (float) ($multipliers[$spec['name']] ?? \App\Models\Setting::getTierMultiplier($spec['name']));

            return [
                'name' => $spec['name'],
                'multiplier' => $mul,
                'multiplier_label' => $formatMulLabel($mul),
                'points' => 'Mulai ' . number_format($spec['min_points'], 0, ',', '.') . ' Poin',
                'color' => $spec['color'],
                'benefits' => array_merge([
                    \App\Models\Setting::formatTierBenefitSummary($spec['name']),
                    "1 Poin = Rp {$formattedExchangeRate} potongan tunai",
                ], $spec['extra_benefits'], (\App\Models\Setting::isTierRetentionEnabled() && in_array($spec['name'], ['Silver', 'Gold'], true))
                    ? ['Jaga level: belanja minimal Rp ' . number_format(\App\Models\Setting::getTierRetentionMinSpend($spec['name']), 0, ',', '.') . ' setiap ' . \App\Models\Setting::getTierRetentionMonths() . ' bulan.']
                    : []),
            ];
        }, $fallbackSpecs);
    }
@endphp

<div class="bg-surface rounded-lg p-5 sm:p-6 border border-border-default shadow-none" x-data="{ activeTab: '{{ $currentTier }}' }">
    <div class="flex items-center justify-between mb-4">
        <div>
            <h3 class="text-sm sm:text-base font-semibold text-text-primary font-sans">Keuntungan Tiap Level</h3>
            <p class="text-xs text-text-muted mt-0.5">Bandingkan manfaat dan cashback poin di setiap level member.</p>
        </div>
    </div>

    <!-- Tier Tabs -->
    <div class="flex items-center gap-2 border-b border-border-default pb-3 overflow-x-auto scrollbar-none mb-5">
        @foreach($tiers as $tier)
            <button 
                type="button"
                @click="activeTab = '{{ $tier['name'] }}'"
                :class="activeTab === '{{ $tier['name'] }}' ? 'bg-brand-primary text-white font-semibold shadow-none' : 'bg-surface-muted text-text-secondary hover:text-text-primary hover:bg-surface font-medium border border-border-default'"
                class="min-h-[44px] px-4 py-2 rounded-md text-xs transition-colors whitespace-nowrap flex items-center gap-1.5 cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
            >
                <span>{{ $tier['name'] }}</span>
                @if($tier['name'] === $currentTier)
                    <span class="inline-block w-1.5 h-1.5 rounded-full bg-warning"></span>
                @endif
            </button>
        @endforeach
    </div>

    <!-- Tier Content -->
    @foreach($tiers as $tier)
        <div x-show="activeTab === '{{ $tier['name'] }}'" class="space-y-4" x-transition>
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-border-default">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-sm font-bold text-text-primary">Benefit Level {{ $tier['name'] }}</span>
                    @if($tier['name'] === $currentTier)
                        <span class="px-2.5 py-0.5 text-xs font-bold bg-warning-subtle text-warning border border-warning/30 rounded-sm">Level Anda Saat Ini</span>
                    @endif
                </div>
                <span class="text-xs text-text-secondary font-semibold bg-surface-muted border border-border-default px-2.5 py-0.5 rounded-sm shrink-0">{{ $tier['points'] }}</span>
            </div>

            <ul class="space-y-3">
                @foreach($tier['benefits'] as $benefit)
                    <li class="flex items-start text-xs sm:text-sm text-text-secondary leading-relaxed">
                        <span class="w-5 h-5 rounded-sm bg-surface-muted text-text-primary flex items-center justify-center shrink-0 mr-2.5 mt-0.5 border border-border-subtle">
                            <x-ui.icon name="check" size="xs" />
                        </span>
                        <span>{{ $benefit }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</div>
