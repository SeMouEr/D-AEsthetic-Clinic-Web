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
    $clinicName = (string) \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic");
    $clinicShortName = preg_replace('/\s+by\s+.+$/i', '', $clinicName) ?: "D'AEsthetic Clinic";
    $clinicLocation = (string) \App\Models\Setting::get('clinic_city', 'Batam Centre');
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

    $multipliers = \App\Models\Setting::getAllTierMultipliers();
    $formatMulLabel = fn (float $mul): string => rtrim(rtrim(number_format($mul, 2, '.', ''), '0'), '.') . 'x';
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
        get isGold() { return String(this.tier || '').toLowerCase().includes('gold'); },
        get isSilver() { return String(this.tier || '').toLowerCase().includes('silver'); },
        get isBronze() { return !this.isGold && !this.isSilver; },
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
    {{ $attributes->merge(['class' => 'group relative w-full max-w-[420px] mx-auto min-h-[224px] sm:aspect-[85.6/54] rounded-xl p-4 sm:p-5 flex flex-col justify-between overflow-hidden select-none transition-colors duration-base shadow-none text-white']) }}
    :class="{
        'bg-card-gold-surface border border-card-gold-border': isGold,
        'bg-card-silver-surface border border-card-silver-border': isSilver,
        'bg-card-bronze-surface border border-card-bronze-border': isBronze
    }"
    data-surface="dark"
>
    {{-- Metallic Silk-Wave Background Layer (Bronze / Silver / Gold) --}}
    <svg
        class="absolute inset-0 w-full h-full pointer-events-none select-none"
        viewBox="0 0 420 265"
        preserveAspectRatio="none"
        aria-hidden="true"
    >
        <defs>
            {{-- BRONZE GRADIENTS --}}
            <linearGradient id="bronzeBase" x1="0%" y1="15%" x2="100%" y2="85%">
                <stop offset="0%" stop-color="#5B2D18" />
                <stop offset="38%" stop-color="#31160C" />
                <stop offset="72%" stop-color="#5C2D17" />
                <stop offset="100%" stop-color="#8B4828" />
            </linearGradient>
            <linearGradient id="bronzeWave1" x1="15%" y1="100%" x2="90%" y2="0%">
                <stop offset="0%" stop-color="#261008" stop-opacity="0.75" />
                <stop offset="55%" stop-color="#6B361D" stop-opacity="0.55" />
                <stop offset="100%" stop-color="#B86B43" stop-opacity="0.75" />
            </linearGradient>
            <linearGradient id="bronzeWave2" x1="0%" y1="60%" x2="100%" y2="20%">
                <stop offset="0%" stop-color="#472111" stop-opacity="0.8" />
                <stop offset="50%" stop-color="#29120A" stop-opacity="0.7" />
                <stop offset="100%" stop-color="#7B3E21" stop-opacity="0.85" />
            </linearGradient>
            <linearGradient id="bronzeStroke" x1="0%" y1="100%" x2="100%" y2="0%">
                <stop offset="0%" stop-color="#9A5432" stop-opacity="0.2" />
                <stop offset="50%" stop-color="#DA9169" stop-opacity="0.75" />
                <stop offset="100%" stop-color="#F2B996" stop-opacity="0.9" />
            </linearGradient>
            <radialGradient id="bronzeGlowCorner" cx="92%" cy="94%" r="36%">
                <stop offset="0%" stop-color="#E39B72" stop-opacity="0.65" />
                <stop offset="60%" stop-color="#9A5330" stop-opacity="0.2" />
                <stop offset="100%" stop-color="#31160C" stop-opacity="0" />
            </radialGradient>

            {{-- SILVER GRADIENTS --}}
            <linearGradient id="silverBase" x1="0%" y1="15%" x2="100%" y2="85%">
                <stop offset="0%" stop-color="#4B5663" />
                <stop offset="35%" stop-color="#232A33" />
                <stop offset="72%" stop-color="#3F4956" />
                <stop offset="100%" stop-color="#6C7A89" />
            </linearGradient>
            <linearGradient id="silverWave1" x1="10%" y1="100%" x2="92%" y2="0%">
                <stop offset="0%" stop-color="#191F27" stop-opacity="0.75" />
                <stop offset="55%" stop-color="#4A5563" stop-opacity="0.55" />
                <stop offset="100%" stop-color="#9AA7B6" stop-opacity="0.75" />
            </linearGradient>
            <linearGradient id="silverWave2" x1="0%" y1="60%" x2="100%" y2="20%">
                <stop offset="0%" stop-color="#37414E" stop-opacity="0.85" />
                <stop offset="52%" stop-color="#1D232B" stop-opacity="0.75" />
                <stop offset="100%" stop-color="#5B6776" stop-opacity="0.85" />
            </linearGradient>
            <linearGradient id="silverStroke" x1="0%" y1="100%" x2="100%" y2="0%">
                <stop offset="0%" stop-color="#768392" stop-opacity="0.2" />
                <stop offset="50%" stop-color="#BCC7D3" stop-opacity="0.75" />
                <stop offset="100%" stop-color="#E6ECF2" stop-opacity="0.9" />
            </linearGradient>
            <radialGradient id="silverGlowCorner" cx="92%" cy="94%" r="36%">
                <stop offset="0%" stop-color="#CBD5E0" stop-opacity="0.6" />
                <stop offset="60%" stop-color="#758291" stop-opacity="0.2" />
                <stop offset="100%" stop-color="#232A33" stop-opacity="0" />
            </radialGradient>

            {{-- GOLD GRADIENTS --}}
            <linearGradient id="goldBase" x1="0%" y1="15%" x2="100%" y2="85%">
                <stop offset="0%" stop-color="#4E3A13" />
                <stop offset="35%" stop-color="#161108" />
                <stop offset="72%" stop-color="#443210" />
                <stop offset="100%" stop-color="#8C6820" />
            </linearGradient>
            <linearGradient id="goldWave1" x1="10%" y1="100%" x2="92%" y2="0%">
                <stop offset="0%" stop-color="#120E07" stop-opacity="0.82" />
                <stop offset="55%" stop-color="#594216" stop-opacity="0.55" />
                <stop offset="100%" stop-color="#C89B3B" stop-opacity="0.75" />
            </linearGradient>
            <linearGradient id="goldWave2" x1="0%" y1="60%" x2="100%" y2="20%">
                <stop offset="0%" stop-color="#35270D" stop-opacity="0.85" />
                <stop offset="52%" stop-color="#171209" stop-opacity="0.78" />
                <stop offset="100%" stop-color="#79591B" stop-opacity="0.85" />
            </linearGradient>
            <linearGradient id="goldStroke" x1="0%" y1="100%" x2="100%" y2="0%">
                <stop offset="0%" stop-color="#9A7524" stop-opacity="0.25" />
                <stop offset="50%" stop-color="#DFB858" stop-opacity="0.8" />
                <stop offset="100%" stop-color="#F7DC88" stop-opacity="0.95" />
            </linearGradient>
            <radialGradient id="goldGlowCorner" cx="92%" cy="94%" r="36%">
                <stop offset="0%" stop-color="#F1D078" stop-opacity="0.7" />
                <stop offset="60%" stop-color="#9E7722" stop-opacity="0.22" />
                <stop offset="100%" stop-color="#161108" stop-opacity="0" />
            </radialGradient>
        </defs>

        {{-- BRONZE WAVES --}}
        <g x-show="isBronze">
            <rect width="420" height="265" fill="url(#bronzeBase)" />
            <path d="M 0 185 C 120 175, 225 110, 420 15 L 420 265 L 0 265 Z" fill="url(#bronzeWave1)" />
            <path d="M 0 212 C 155 215, 285 160, 420 98 L 420 265 L 0 265 Z" fill="url(#bronzeWave2)" />
            <path d="M 140 0 C 235 42, 330 48, 420 18 L 420 0 Z" fill="#8E4B2B" fill-opacity="0.32" />
            <path d="M 0 185 C 120 175, 225 110, 420 15" fill="none" stroke="url(#bronzeStroke)" stroke-width="1.2" />
            <path d="M 0 212 C 155 215, 285 160, 420 98" fill="none" stroke="url(#bronzeStroke)" stroke-width="0.9" stroke-opacity="0.7" />
            <path d="M 190 0 C 265 44, 345 48, 420 22" fill="none" stroke="url(#bronzeStroke)" stroke-width="0.9" stroke-opacity="0.55" />
            <rect width="420" height="265" fill="url(#bronzeGlowCorner)" />
        </g>

        {{-- SILVER WAVES --}}
        <g x-show="isSilver" x-cloak>
            <rect width="420" height="265" fill="url(#silverBase)" />
            <path d="M 0 185 C 120 175, 225 110, 420 15 L 420 265 L 0 265 Z" fill="url(#silverWave1)" />
            <path d="M 0 212 C 155 215, 285 160, 420 98 L 420 265 L 0 265 Z" fill="url(#silverWave2)" />
            <path d="M 140 0 C 235 42, 330 48, 420 18 L 420 0 Z" fill="#929FAE" fill-opacity="0.3" />
            <path d="M 0 185 C 120 175, 225 110, 420 15" fill="none" stroke="url(#silverStroke)" stroke-width="1.2" />
            <path d="M 0 212 C 155 215, 285 160, 420 98" fill="none" stroke="url(#silverStroke)" stroke-width="0.9" stroke-opacity="0.75" />
            <path d="M 190 0 C 265 44, 345 48, 420 22" fill="none" stroke="url(#silverStroke)" stroke-width="0.9" stroke-opacity="0.6" />
            <rect width="420" height="265" fill="url(#silverGlowCorner)" />
        </g>

        {{-- GOLD WAVES --}}
        <g x-show="isGold" x-cloak>
            <rect width="420" height="265" fill="url(#goldBase)" />
            <path d="M 0 185 C 120 175, 225 110, 420 15 L 420 265 L 0 265 Z" fill="url(#goldWave1)" />
            <path d="M 0 212 C 155 215, 285 160, 420 98 L 420 265 L 0 265 Z" fill="url(#goldWave2)" />
            <path d="M 140 0 C 235 42, 330 48, 420 18 L 420 0 Z" fill="#C79A3A" fill-opacity="0.3" />
            <path d="M 0 185 C 120 175, 225 110, 420 15" fill="none" stroke="url(#goldStroke)" stroke-width="1.25" />
            <path d="M 0 212 C 155 215, 285 160, 420 98" fill="none" stroke="url(#goldStroke)" stroke-width="0.95" stroke-opacity="0.75" />
            <path d="M 190 0 C 265 44, 345 48, 420 22" fill="none" stroke="url(#goldStroke)" stroke-width="0.95" stroke-opacity="0.6" />
            <rect width="420" height="265" fill="url(#goldGlowCorner)" />
        </g>
    </svg>

    {{-- Subtle Monogram Watermark (Bottom Right) --}}
    <div
        class="absolute right-10 -bottom-5 w-36 h-36 sm:w-44 sm:h-44 select-none pointer-events-none opacity-[0.07]"
        aria-hidden="true"
    >
        <img
            src="{{ $logoUrl }}"
            alt=""
            class="w-full h-full object-contain filter brightness-200"
            loading="lazy"
            decoding="async"
        >
    </div>

    {{-- (1) Header Row: Brand Identity (Logo in Navy Medallion) & Tier Badge --}}
    <div
        class="relative z-10 flex items-center justify-between gap-2 pb-2.5 sm:pb-3 border-b transition-colors"
        :class="{
            'border-card-gold-border/55': isGold,
            'border-card-silver-border/55': isSilver,
            'border-card-bronze-border/55': isBronze
        }"
    >
        <div class="flex items-center gap-2.5 min-w-0">
            {{-- Deep Navy Brand Medallion with tier metallic hairline --}}
            <div
                class="w-9 h-9 sm:w-10 sm:h-10 rounded-md bg-surface-inverse flex items-center justify-center p-1.5 shrink-0 border transition-colors"
                :class="{
                    'border-card-gold-border/80': isGold,
                    'border-card-silver-border/80': isSilver,
                    'border-card-bronze-border/80': isBronze
                }"
            >
                <img
                    src="{{ $logoUrl }}"
                    alt="{{ $clinicName }}"
                    class="w-full h-full object-contain"
                    loading="lazy"
                    decoding="async"
                >
            </div>
            <div class="min-w-0">
                <h4 class="font-sans text-[11px] sm:text-xs font-bold tracking-[0.08em] sm:tracking-[0.11em] uppercase text-white leading-tight">
                    {{ $clinicShortName }}
                </h4>
                <span
                    class="text-[11px] sm:text-xs font-sans block leading-tight mt-0.5"
                    :class="{
                        'text-card-gold-ink-sub': isGold,
                        'text-card-silver-ink-sub': isSilver,
                        'text-card-bronze-ink-sub': isBronze
                    }"
                >
                    {{ $clinicLocation }}
                </span>
            </div>
        </div>

        {{-- Tier Badge Pill --}}
        <div class="flex items-center shrink-0">
            <span
                class="px-2.5 sm:px-3 py-1 rounded-md text-[11px] sm:text-xs font-semibold uppercase tracking-wider text-white transition-colors border whitespace-nowrap"
                :class="{
                    'bg-card-gold-elevated/85 border-card-gold-border': isGold,
                    'bg-card-silver-elevated/85 border-card-silver-border': isSilver,
                    'bg-card-bronze-elevated/85 border-card-bronze-border': isBronze
                }"
            >
                <span x-text="tier + ' Member'">{{ $memberTier }} Member</span>
            </span>
        </div>
    </div>

    {{-- (2) Middle Row: Outline Metallic EMV Chip, Contactless Wave, & Cashback Pill --}}
    <div class="relative z-10 flex items-center justify-between gap-3 my-auto py-1.5">
        {{-- Chip & Wave --}}
        <div class="flex items-center gap-2.5">
            {{-- Wireframe / Outline Metallic EMV Chip --}}
            <div
                class="relative w-8 h-6 sm:w-9 sm:h-6.5 rounded-[4px] p-0.5 overflow-hidden shrink-0 transition-colors border-[1.25px]"
                :class="{
                    'border-card-gold-border': isGold,
                    'border-card-silver-border': isSilver,
                    'border-card-bronze-border': isBronze
                }"
            >
                <div
                    class="w-full h-full rounded-[2px] grid grid-cols-2 grid-rows-2 border"
                    :class="{
                        'border-card-gold-border/75': isGold,
                        'border-card-silver-border/75': isSilver,
                        'border-card-bronze-border/75': isBronze
                    }"
                >
                    <div class="border-r border-b" :class="isGold ? 'border-card-gold-border/60' : (isSilver ? 'border-card-silver-border/60' : 'border-card-bronze-border/60')"></div>
                    <div class="border-b" :class="isGold ? 'border-card-gold-border/60' : (isSilver ? 'border-card-silver-border/60' : 'border-card-bronze-border/60')"></div>
                    <div class="border-r" :class="isGold ? 'border-card-gold-border/60' : (isSilver ? 'border-card-silver-border/60' : 'border-card-bronze-border/60')"></div>
                    <div></div>
                </div>
                <div
                    class="absolute inset-x-2 inset-y-1 rounded-[1.5px] border"
                    :class="{
                        'border-card-gold-border bg-card-gold-surface/70': isGold,
                        'border-card-silver-border bg-card-silver-surface/70': isSilver,
                        'border-card-bronze-border bg-card-bronze-surface/70': isBronze
                    }"
                ></div>
            </div>

            {{-- Contactless Wave Symbol --}}
            <svg
                class="w-4 h-4 rotate-90 text-white/85 shrink-0"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                aria-hidden="true"
            >
                <path d="M8.5 16.5a5 5 0 0 1 0-7"/>
                <path d="M12 19a8.5 8.5 0 0 0 0-14"/>
                <path d="M15.5 21.5a12 12 0 0 0 0-19"/>
            </svg>
        </div>

        {{-- Quick Perk Pill --}}
        <div
            class="flex items-center gap-1.5 px-3 py-1 rounded-md border text-xs font-sans transition-colors text-white"
            :class="{
                'bg-card-gold-elevated/85 border-card-gold-border': isGold,
                'bg-card-silver-elevated/85 border-card-silver-border': isSilver,
                'bg-card-bronze-elevated/85 border-card-bronze-border': isBronze
            }"
        >
            <x-ui.icon
                name="sparkles"
                size="2xs"
                x-bind:class="isGold ? 'text-card-gold-band' : (isSilver ? 'text-card-silver-band' : 'text-card-bronze-accent')"
            />
            <span class="font-medium">
                <span x-show="isGold">{{ $goldCb ? 'Cashback ' . $goldCb : $goldLabel . ' Poin Reward' }}</span>
                <span x-show="isSilver">{{ $silverCb ? 'Cashback ' . $silverCb : $silverLabel . ' Poin Reward' }}</span>
                <span x-show="isBronze">{{ $bronzeCb ? 'Cashback ' . $bronzeCb : $bronzeLabel . ($bronzeValue > 1.0 ? ' Poin Reward' : ' Poin Standar') }}</span>
            </span>
        </div>
    </div>

    {{-- (3) Bottom Row: Patient Name, Member ID with Copy, Points, & Barcode --}}
    <div
        class="relative z-10 grid grid-cols-12 gap-2 items-end pt-2.5 border-t transition-colors"
        :class="{
            'border-card-gold-border/55': isGold,
            'border-card-silver-border/55': isSilver,
            'border-card-bronze-border/55': isBronze
        }"
    >
        {{-- Left (7 cols): Patient Name & ID --}}
        <div class="col-span-7 min-w-0 space-y-0.5">
            <span
                class="text-[10.5px] sm:text-xs uppercase tracking-wider block font-sans leading-tight"
                :class="{
                    'text-card-gold-ink-sub': isGold,
                    'text-card-silver-ink-sub': isSilver,
                    'text-card-bronze-ink-sub': isBronze
                }"
            >
                Nama Pasien
            </span>
            <p class="font-sans text-xs sm:text-sm font-bold text-white truncate leading-tight">
                {{ $memberName }}
            </p>

            <div class="flex items-center gap-1 pt-0.5">
                <span class="text-xs font-sans text-white/95 tracking-wider tabular-nums">#{{ $memberId }}</span>
                <button
                    type="button"
                    @click.stop.prevent="copyMemberId()"
                    class="min-h-[34px] min-w-[34px] inline-flex items-center justify-center rounded text-white/80 hover:text-white transition-colors focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-white cursor-pointer"
                    :title="copiedId ? 'Nomor Member Tersalin!' : 'Salin Nomor Member'"
                    aria-label="Salin Nomor Member"
                >
                    <span x-show="!copiedId"><x-ui.icon name="clipboard" size="xs" /></span>
                    <span x-show="copiedId" x-cloak class="text-xs font-semibold text-white px-1">Tersalin!</span>
                </button>
            </div>
            @if($expiryDate)
                <span
                    class="text-[11px] font-sans block tabular-nums leading-tight"
                    :class="{
                        'text-card-gold-ink-sub': isGold,
                        'text-card-silver-ink-sub': isSilver,
                        'text-card-bronze-ink-sub': isBronze
                    }"
                >
                    Poin s/d {{ $expiryDate }}
                </span>
            @endif
        </div>

        {{-- Right (5 cols): Points Balance & POS Barcode --}}
        <div class="col-span-5 flex flex-col items-end text-right space-y-1">
            <div class="space-y-0.5">
                <span
                    class="text-[10.5px] sm:text-xs uppercase tracking-wider block font-sans leading-tight"
                    :class="{
                        'text-card-gold-ink-sub': isGold,
                        'text-card-silver-ink-sub': isSilver,
                        'text-card-bronze-ink-sub': isBronze
                    }"
                >
                    Saldo Poin
                </span>
                <div class="flex items-baseline justify-end gap-1">
                    <span
                        class="text-sm sm:text-base font-bold font-sans text-white tabular-nums"
                        x-text="(typeof pointsMap !== 'undefined' && pointsMap[tier]) ? Number(pointsMap[tier]).toLocaleString('id-ID') : '{{ number_format($availablePoints, 0, ',', '.') }}'"
                    >
                        {{ number_format($availablePoints, 0, ',', '.') }}
                    </span>
                    <span class="text-xs text-white/90 font-medium">Poin</span>
                </div>
            </div>

            {{-- Crisp White POS / Reception Barcode --}}
            <div class="pt-0.5" title="Barcode Pasien untuk Scan di Kasir">
                <svg class="h-4 sm:h-4.5 w-20 sm:w-22 text-white" viewBox="0 0 96 20" fill="currentColor" aria-hidden="true">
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
