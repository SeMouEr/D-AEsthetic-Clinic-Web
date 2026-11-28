@props([
    'customer' => null,
    'memberName' => 'Member Pasien',
    'memberId' => 'DAE-M-882910',
    'memberTier' => 'Bronze',
    'availablePoints' => 0,
    'lifetimePoints' => 0,
    'expiryDate' => null,
    'preview' => false,
])

@php
    $clinicName = (string) \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny");
    $clinicLogo = (string) \App\Models\Setting::get('clinic_logo', "images/logo/Logo D'AEsthetic Clinic - Icon Only.png");
    $logoUrl = asset(ltrim($clinicLogo, '/'));

    if ($customer) {
        $memberName = $customer->fullName ?? $customer->name ?? $customer->firstName ?? $memberName;
        $memberId = $customer->memberId ?? $customer->member_id ?? $customer->member_code ?? $memberId;
        $memberTier = is_object($customer->tier) ? ($customer->tier->name ?? $memberTier) : ($customer->tier ?? $customer->tier_name ?? $memberTier);
        $availablePoints = (int) ($customer->availablePoints ?? $customer->available_points ?? $availablePoints);
        $lifetimePoints = (int) ($customer->lifetimePoints ?? $customer->lifetime_points ?? $lifetimePoints);
        $expiryDate = $customer->points_expire_formatted ?? $customer->pointsExpireFormatted ?? $expiryDate;
    }

    $tierLower = strtolower($memberTier);
    $isGold = str_contains($tierLower, 'gold');
    $isSilver = str_contains($tierLower, 'silver');
    $isBronze = ! $isGold && ! $isSilver;

    $multipliers = \App\Models\Setting::getAllTierMultipliers();
    $multiplier = $multipliers[$memberTier] ?? \App\Models\Setting::getTierMultiplier($memberTier);
    $formatMulLabel = fn (float $mul): string => rtrim(rtrim(number_format($mul, 2, '.', ''), '0'), '.') . 'x';
    $multiplierLabel = $formatMulLabel((float) $multiplier);
    $goldLabel = $formatMulLabel((float) ($multipliers['Gold'] ?? 2.0));
    $silverLabel = $formatMulLabel((float) ($multipliers['Silver'] ?? 1.5));
    $bronzeValue = (float) ($multipliers['Bronze'] ?? 1.0);
    $bronzeLabel = $formatMulLabel($bronzeValue);
    $goldCb = \App\Models\Setting::formatTierCashbackLabel('Gold');
    $silverCb = \App\Models\Setting::formatTierCashbackLabel('Silver');
    $bronzeCb = \App\Models\Setting::formatTierCashbackLabel('Bronze');
@endphp

<div 
    x-data="{
        tier: (typeof selectedTier !== 'undefined') ? selectedTier : @js($memberTier),
        copiedId: false,
        copyMemberId() {
            navigator.clipboard?.writeText(@js($memberId)).catch(() => {});
            this.copiedId = true;
            setTimeout(() => this.copiedId = false, 2000);
        },
        init() {
            if (typeof selectedTier !== 'undefined') {
                this.$watch('selectedTier', val => { this.tier = val; });
            }
        }
    }"
    {{ $attributes->merge(['class' => 'group relative w-full max-w-[420px] mx-auto min-h-[216px] sm:aspect-[85.6/54] rounded-lg p-4 sm:p-5 flex flex-col justify-between overflow-hidden select-none transition-colors duration-fast shadow-none text-text-inverse bg-surface-inverse']) }}
    :class="{
        'border border-tier-gold/70 ring-1 ring-tier-gold/25': tier.toLowerCase().includes('gold'),
        'border border-tier-silver/60 ring-1 ring-tier-silver/20': tier.toLowerCase().includes('silver'),
        'border border-tier-bronze/60 ring-1 ring-accent/20': !tier.toLowerCase().includes('gold') && !tier.toLowerCase().includes('silver')
    }"
    data-surface="dark"
>
    {{-- Subtle Aesthetic Metallic Accent Top Line --}}
    <div 
        class="absolute inset-x-0 top-0 h-[1.5px] pointer-events-none transition-colors"
        :class="{
            'bg-tier-gold/80': tier.toLowerCase().includes('gold'),
            'bg-tier-silver/70': tier.toLowerCase().includes('silver'),
            'bg-accent/60': !tier.toLowerCase().includes('gold') && !tier.toLowerCase().includes('silver')
        }"
    ></div>

    {{-- Watermark Monogram Background (Physical Guilloché Vibe) --}}
    <div 
        class="absolute -right-4 -bottom-6 w-36 h-36 sm:w-44 sm:h-44 select-none pointer-events-none transition-opacity opacity-10"
        aria-hidden="true"
    >
        <img 
            src="{{ $logoUrl }}" 
            alt="" 
            class="w-full h-full object-contain filter brightness-200"
         loading="lazy" decoding="async">
    </div>

    {{-- (1) Header Row: Brand Identity & Tier Badge --}}
    <div class="relative z-10 flex items-start justify-between gap-2 border-b border-white/10 pb-2.5 sm:pb-3">
        <div class="flex items-center gap-2.5 min-w-0">
            <img 
                src="{{ $logoUrl }}" 
                alt="{{ $clinicName }}" 
                class="w-7 h-7 sm:w-8 sm:h-8 shrink-0 object-contain"
             loading="lazy" decoding="async">
            <div class="min-w-0">
                <h4 class="font-sans text-xs sm:text-xs font-bold tracking-[0.14em] uppercase text-text-inverse truncate leading-tight">
                    {{ $clinicName }}
                </h4>
                <span class="text-xs sm:text-xs text-on-dark-tertiary font-mono tracking-wider block truncate">
                    dr. Eny • Batam Centre
                </span>
            </div>
        </div>

        {{-- Tier Badge with metallic styling --}}
        <div class="flex items-center gap-1.5 shrink-0">
            <span 
                class="px-2.5 py-0.5 sm:py-1 rounded-sm text-xs sm:text-xs font-bold uppercase tracking-wider transition-colors shadow-none"
                :class="{
                    'bg-tier-gold/30 text-text-inverse border border-tier-gold/70': tier.toLowerCase().includes('gold'),
                    'bg-tier-silver/30 text-text-inverse border border-tier-silver/65': tier.toLowerCase().includes('silver'),
                    'bg-tier-bronze/30 text-accent-subtle border border-tier-bronze/65': !tier.toLowerCase().includes('gold') && !tier.toLowerCase().includes('silver')
                }"
            >
                <span x-text="tier + ' Member'">{{ $memberTier }} Member</span>
            </span>
        </div>
    </div>

    {{-- (2) Middle Row: Smart Chip, Contactless Wave, & Quick Perk --}}
    <div class="relative z-10 flex items-center justify-between gap-3 my-auto py-1">
        {{-- Chip & Wave --}}
        <div class="flex items-center gap-2">
            {{-- EMV Chip Simulator --}}
            <div 
                class="relative w-8 h-6 sm:w-9 sm:h-6.5 rounded-[3px] p-0.5 overflow-hidden shrink-0 transition-colors"
                :class="{
                    'border border-tier-gold/70 bg-tier-gold/25': tier.toLowerCase().includes('gold'),
                    'border border-tier-silver/70 bg-tier-silver/25': tier.toLowerCase().includes('silver'),
                    'border border-tier-bronze/70 bg-tier-bronze/25': !tier.toLowerCase().includes('gold') && !tier.toLowerCase().includes('silver')
                }"
            >
                <div class="w-full h-full border border-white/25 rounded-[2px] grid grid-cols-2 grid-rows-2">
                    <div class="border-r border-b border-white/20"></div>
                    <div class="border-b border-white/20"></div>
                    <div class="border-r border-white/20"></div>
                    <div></div>
                </div>
                <div class="absolute inset-x-2 inset-y-1 border border-white/30 rounded-[1px] bg-white/10"></div>
            </div>

            {{-- Contactless Symbol --}}
            <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 text-white/40 rotate-90 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path d="M8.5 16.5a5 5 0 0 1 0-7"/>
                <path d="M12 19a8.5 8.5 0 0 0 0-14"/>
                <path d="M15.5 21.5a12 12 0 0 0 0-19"/>
            </svg>
        </div>

        {{-- Quick Perk Badge --}}
        <div class="flex items-center gap-1 px-2 py-0.5 rounded-sm bg-white/5 border border-white/10 text-xs sm:text-xs font-mono text-on-dark-secondary">
            <x-ui.icon name="zap" size="2xs" class="text-accent" />
            <span :class="{
                'text-text-inverse font-semibold': tier.toLowerCase().includes('gold'),
                'text-on-dark-secondary font-semibold': tier.toLowerCase().includes('silver'),
                'text-accent-subtle': !tier.toLowerCase().includes('gold') && !tier.toLowerCase().includes('silver')
            }">
                <span x-show="tier.toLowerCase().includes('gold')">{{ $goldCb ? 'Cashback ' . $goldCb : $goldLabel . ' Poin Reward' }}</span>
                <span x-show="tier.toLowerCase().includes('silver')">{{ $silverCb ? 'Cashback ' . $silverCb : $silverLabel . ' Poin Reward' }}</span>
                <span x-show="!tier.toLowerCase().includes('gold') && !tier.toLowerCase().includes('silver')">{{ $bronzeCb ? 'Cashback ' . $bronzeCb : $bronzeLabel . ($bronzeValue > 1.0 ? ' Poin Reward' : ' Poin Standar') }}</span>
            </span>
        </div>
    </div>

    {{-- (3) Bottom Row: Patient Name, Member ID with Copy, Points, & Barcode --}}
    <div class="relative z-10 grid grid-cols-12 gap-2 items-end pt-2.5 border-t border-white/10">
        {{-- Left (7 cols): Patient Name & ID --}}
        <div class="col-span-7 min-w-0 space-y-0.5">
            <span class="text-xs uppercase tracking-wider text-on-dark-tertiary block font-mono leading-tight">Nama Pasien</span>
            <p class="font-sans text-xs sm:text-sm font-bold text-text-inverse truncate leading-tight">{{ $memberName }}</p>
            
            <div class="flex items-center gap-1 pt-0.5">
                <span class="text-xs font-mono text-on-dark-secondary tracking-wider tabular-nums">#{{ $memberId }}</span>
                <button
                    type="button"
                    @click.stop.prevent="copyMemberId()"
                    class="min-h-[32px] min-w-[32px] inline-flex items-center justify-center rounded text-white/60 hover:text-accent transition-colors focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-accent cursor-pointer"
                    :title="copiedId ? 'Nomor Member Tersalin!' : 'Salin Nomor Member'"
                    aria-label="Salin Nomor Member"
                >
                    <span x-show="!copiedId"><x-ui.icon name="clipboard" size="xs" /></span>
                    <span x-show="copiedId" x-cloak class="text-xs text-accent font-semibold px-1">Tersalin!</span>
                </button>
            </div>
            @if($expiryDate)
                <span class="text-xs font-mono text-on-dark-tertiary block pt-0.5 tabular-nums leading-tight">
                    Poin s/d {{ $expiryDate }}
                </span>
            @endif
        </div>

        {{-- Right (5 cols): Points Balance & POS Barcode --}}
        <div class="col-span-5 flex flex-col items-end text-right space-y-1">
            <div class="space-y-0.5">
                <span class="text-xs uppercase tracking-wider text-on-dark-tertiary block font-mono leading-tight">Saldo Poin</span>
                <div class="flex items-baseline justify-end gap-1">
                    <span 
                        class="text-sm sm:text-base font-bold font-mono text-accent tabular-nums"
                        x-text="(typeof pointsMap !== 'undefined' && pointsMap[tier]) ? Number(pointsMap[tier]).toLocaleString('id-ID') : '{{ number_format($availablePoints, 0, ',', '.') }}'"
                    >
                        {{ number_format($availablePoints, 0, ',', '.') }}
                    </span>
                    <span class="text-xs text-on-dark-secondary">Poin</span>
                </div>
            </div>

            {{-- Realistic POS / Reception Barcode --}}
            <div class="pt-0.5" title="Barcode Pasien untuk Scan di Kasir">
                <svg class="h-4 sm:h-4.5 w-20 sm:w-22 text-on-dark-secondary/70" viewBox="0 0 96 20" fill="currentColor" aria-hidden="true">
                    <rect x="0" y="0" width="2" height="20"/>
                    <rect x="3" y="0" width="1" height="20"/>
                    <rect x="6" y="0" width="3" height="20"/>
                    <rect x="11" y="0" width="1" height="20"/>
                    <rect x="14" y="0" width="2" height="20"/>
                    <rect x="18" y="0" width="3" height="20"/>
                    <rect x="23" y="0" width="1" height="20"/>
                    <rect x="26" y="0" width="2" height="20"/>
                    <rect x="30" y="0" width="4" height="20"/>
                    <rect x="36" y="0" width="1" height="20"/>
                    <rect x="39" y="0" width="3" height="20"/>
                    <rect x="44" y="0" width="2" height="20"/>
                    <rect x="48" y="0" width="1" height="20"/>
                    <rect x="51" y="0" width="3" height="20"/>
                    <rect x="56" y="0" width="2" height="20"/>
                    <rect x="60" y="0" width="4" height="20"/>
                    <rect x="66" y="0" width="1" height="20"/>
                    <rect x="69" y="0" width="2" height="20"/>
                    <rect x="73" y="0" width="3" height="20"/>
                    <rect x="78" y="0" width="1" height="20"/>
                    <rect x="81" y="0" width="3" height="20"/>
                    <rect x="86" y="0" width="2" height="20"/>
                    <rect x="90" y="0" width="1" height="20"/>
                    <rect x="93" y="0" width="3" height="20"/>
                </svg>
            </div>
        </div>
    </div>
</div>
