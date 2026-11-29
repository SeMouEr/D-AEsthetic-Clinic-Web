@props(['membershipTiers' => collect()])

@php
    $exchangeRate = \App\Models\Setting::getPointExchangeRate();
    $clinicName = (string) \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny");
    $multipliers = \App\Models\Setting::getAllTierMultipliers();
    $expiryMonths = (int) \App\Models\Setting::getPointsExpiryMonths();
    $spendThreshold = (int) \App\Models\Setting::get('treatment_spend_threshold', 10000);
@endphp

<section data-lazy-section id="membership" class="py-14 sm:py-16 lg:py-20 bg-surface-raised border-b border-border-subtle scroll-mt-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {{-- Section Header --}}
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-6 border-b border-border-subtle">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-brand-secondary block font-sans">Program Apresiasi Pasien</span>
                <h2 class="font-display font-bold text-2xl sm:text-3xl text-brand-primary mt-1">Setiap Perawatan Anda Kembali Menjadi Potongan Nyata</h2>
                <p class="text-xs sm:text-sm text-text-secondary mt-1.5 max-w-2xl leading-relaxed">
                    Pendaftaran membership gratis tanpa biaya tahunan. Kumpulkan 1 poin setiap transaksi Rp {{ number_format($spendThreshold, 0, ',', '.') }}, dan tukarkan langsung sebagai potongan tunai 1 Poin = Rp {{ number_format($exchangeRate, 0, ',', '.') }}. Poin aktif {{ $expiryMonths }} bulan dan diperpanjang otomatis di tiap kunjungan baru. Bonus pendaftaran dan referral tidak menambah poin untuk kenaikan tier.
                </p>
            </div>
            <div class="shrink-0">
                <x-ui.button variant="secondary" size="sm" href="{{ route('membership.index') }}" iconRight="arrow-right">
                    Pelajari Keuntungan Lengkap
                </x-ui.button>
            </div>
        </div>

        <div class="mt-8 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
            {{-- Left: Tier System & Value Propositions (7 cols) --}}
            <div class="lg:col-span-7 space-y-5">
                {{-- Spotlight Nilai Tukar Transparan --}}
                <div class="p-4 rounded-lg bg-surface border border-border-default flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-0.5">
                        <span class="text-xs font-bold uppercase tracking-wider text-text-tertiary block font-sans">Transparansi Nilai Tukar</span>
                        <div class="flex items-baseline gap-2">
                            <span class="text-xl sm:text-2xl font-bold font-mono text-brand-primary tabular-nums">1 Poin = Rp {{ number_format($exchangeRate, 0, ',', '.') }}</span>
                            <span class="text-xs text-text-secondary">potongan langsung</span>
                        </div>
                        <p class="text-xs text-text-secondary">1 Poin per Rp {{ number_format($spendThreshold, 0, ',', '.') }} belanja. Dapat digunakan memotong biaya saat pembayaran kasir klinik.</p>
                    </div>
                    <div class="shrink-0 bg-brand-accent/10 border border-brand-accent/30 rounded-md px-3 py-2 text-center sm:text-right space-y-0.5">
                        <span class="text-xs font-bold text-brand-primary uppercase block">Pendaftaran Member</span>
                        <span class="text-xs font-bold text-brand-primary block">Gratis Mendaftar</span>
                        <span class="text-xs text-text-secondary font-mono block">Aktif {{ $expiryMonths }} Bulan (Auto-extend)</span>
                    </div>
                </div>

                {{-- Tier Cards Grid (Dynamic Multipliers) --}}
                <div class="space-y-3">
                    @forelse($membershipTiers as $index => $tier)
                        @php
                            $minimumPoints = (int) $tier->min_lifetime_points;
                            $nextTier = $membershipTiers->get($index + 1);
                            $multiplier = $multipliers[$tier->name] ?? \App\Models\Setting::getTierMultiplier($tier->name);
                            $multiplierLabel = rtrim(rtrim(number_format((float) $multiplier, 2, '.', ''), '0'), '.');
                            $cashbackLabel = \App\Models\Setting::formatTierCashbackLabel($tier->name);
                            
                            $isGold = strtolower($tier->name) === 'gold';
                            $isSilver = strtolower($tier->name) === 'silver';
                            $badgeColor = $isGold 
                                ? 'bg-surface-warning text-status-warning border-border-default' 
                                : ($isSilver ? 'bg-surface-muted text-text-primary border-border-default' : 'bg-surface-muted text-text-secondary border-border-control');
                        @endphp
                        <div class="p-4 rounded-lg border {{ $isGold ? 'border-brand-primary/40 bg-surface ring-1 ring-brand-primary/20' : 'border-border-default bg-surface' }} transition-colors">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h3 class="text-sm font-bold text-brand-primary font-sans">{{ $tier->name }} Member</h3>
                                        <span class="text-xs font-mono px-2 py-0.5 rounded-sm font-semibold {{ $badgeColor }} border">
                                            @if($index === 0)
                                                Semua member mulai dari Bronze.
                                            @else
                                                <span class="sr-only">Mulai {{ number_format($minimumPoints, 0, ',', '.') }} poin Lifetime</span>
                                                Mulai {{ number_format($minimumPoints, 0, ',', '.') }} Poin Lifetime
                                            @endif
                                        </span>
                                    </div>
                                    @php
                                        if ($index === 0) {
                                            $rangeText = 'Rentang tier: 0–' . number_format(($nextTier ? $nextTier->min_lifetime_points - 1 : 1999), 0, ',', '.') . ' poin Lifetime.';
                                        } elseif ($nextTier) {
                                            $rangeText = 'Rentang tier: ' . number_format($minimumPoints, 0, ',', '.') . '–' . number_format($nextTier->min_lifetime_points - 1, 0, ',', '.') . ' poin Lifetime.';
                                        } else {
                                            $rangeText = 'Rentang tier: ' . number_format($minimumPoints, 0, ',', '.') . ' poin Lifetime ke atas.';
                                        }
                                    @endphp
                                    <p class="text-xs font-mono text-text-tertiary">{{ $rangeText }}</p>
                                    <p class="text-xs text-text-secondary leading-relaxed">
                                        @if($isGold)
                                            Tingkat member utama dengan pengumpulan poin {{ $multiplierLabel }}x lebih cepat di setiap kunjungan.
                                        @elseif($isSilver)
                                            Tingkat member loyal dengan perolehan poin {{ $multiplierLabel }}x lebih cepat di setiap transaksi.
                                        @else
                                            Otomatis aktif sejak pendaftaran akun pertama, tanpa biaya iuran apa pun.
                                        @endif
                                    </p>
                                </div>

                                {{-- Multiplier Pill --}}
                                <div class="shrink-0 text-left sm:text-right pt-2 sm:pt-0 border-t sm:border-t-0 border-border-subtle">
                                    <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md {{ $isGold ? 'bg-brand-primary text-on-dark' : ($isSilver ? 'bg-surface-muted text-brand-primary border border-border-default' : 'bg-surface-muted text-text-secondary border border-border-subtle') }}">
                                        <x-ui.icon name="zap" size="xs" class="{{ $isGold ? 'text-accent' : 'text-brand-secondary' }}" />
                                        <span class="text-xs font-mono font-bold tracking-tight">
                                            {{ $cashbackLabel ? 'Cashback Poin ' . $cashbackLabel : $multiplierLabel . 'x Poin Reward' }}
                                        </span>
                                    </div>
                                    <span class="block text-xs text-text-tertiary mt-0.5">
                                        @if($cashbackLabel)
                                            @if($multiplier > 1.0)
                                                {{ $multiplierLabel }}x lebih cepat dari Bronze
                                            @else
                                                {{ $multiplierLabel }}x Poin &bull; Rp {{ number_format($spendThreshold, 0, ',', '.') }}/poin
                                            @endif
                                        @else
                                            @if($multiplier > 1.0)
                                                {{ $multiplierLabel }}x lebih cepat per transaksi
                                            @else
                                                Perolehan poin standar
                                            @endif
                                        @endif
                                    </span>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="py-4 text-center text-xs text-text-secondary">
                            Informasi tingkatan tier membership sedang diperbarui.
                        </div>
                    @endforelse
                </div>

                {{-- Keistimewaan Member: Bebas Tukar Poin & Evaluasi Tier --}}
                <div class="p-3.5 rounded-lg bg-surface-muted border border-border-default flex items-start gap-3">
                    <x-ui.icon name="shield-check" size="sm" class="text-brand-secondary shrink-0 mt-0.5" />
                    <div class="text-xs text-text-secondary space-y-0.5 leading-relaxed">
                        <strong class="text-text-primary block font-medium">Tukar Poin Lebih Nyaman:</strong>
                        <span>
                            Nikmati potongan biaya perawatan kapan saja dengan poin Anda. Pemakaian poin belanja <strong>tidak akan mengurangi</strong> tingkatan member yang telah Anda raih.
                            @if(\App\Models\Setting::isTierRetentionEnabled())
                                Status Silver &amp; Gold dievaluasi setiap {{ \App\Models\Setting::getTierRetentionMonths() }} bulan berdasarkan minimal belanja periode berjalan.
                            @endif
                        </span>
                    </div>
                </div>
            </div>

            {{-- Right: Prestigious Luxury Physical Member Card (Option 1) --}}
            <div 
                x-data="{ 
                    selectedTier: @js(auth()->check() && auth()->user()->membershipTier ? auth()->user()->membershipTier->name : 'Silver'),
                    pointsMap: {
                        'Bronze': 150,
                        'Silver': 1250,
                        'Gold': 3500
                    }
                }"
                class="lg:col-span-5 flex flex-col items-center gap-3 w-full"
            >
                {{-- Interactive Tier Selector Switcher --}}
                <div class="w-full max-w-[420px] flex items-center justify-between p-1 rounded-lg bg-surface-muted border border-border-default">
                    <span class="text-[10.5px] font-mono uppercase tracking-wider text-text-secondary pl-2 font-medium">
                        Tampilan Kartu:
                    </span>
                    <div class="flex items-center gap-1">
                        <button 
                            type="button" 
                            @click="selectedTier = 'Bronze'"
                            :class="selectedTier === 'Bronze' ? 'bg-surface-raised text-text-primary shadow-none font-bold border border-card-bronze-border/60' : 'text-text-secondary hover:text-text-primary font-medium border border-transparent'"
                            class="py-1 px-2.5 rounded-md text-xs transition-colors cursor-pointer inline-flex items-center gap-1.5"
                        >
                            <span class="w-2 h-2 rounded-full bg-card-bronze-surface border border-card-bronze-border/70 shrink-0" aria-hidden="true"></span>
                            <span>Bronze</span>
                        </button>
                        <button 
                            type="button" 
                            @click="selectedTier = 'Silver'"
                            :class="selectedTier === 'Silver' ? 'bg-surface-raised text-text-primary shadow-none font-bold border border-card-silver-band/60' : 'text-text-secondary hover:text-text-primary font-medium border border-transparent'"
                            class="py-1 px-2.5 rounded-md text-xs transition-colors cursor-pointer inline-flex items-center gap-1.5"
                        >
                            <span class="w-2 h-2 rounded-full bg-card-silver-band shrink-0" aria-hidden="true"></span>
                            <span>Silver</span>
                        </button>
                        <button 
                            type="button" 
                            @click="selectedTier = 'Gold'"
                            :class="selectedTier === 'Gold' ? 'bg-surface-raised text-text-primary shadow-none font-bold border border-card-gold-band/60' : 'text-text-secondary hover:text-text-primary font-medium border border-transparent'"
                            class="py-1 px-2.5 rounded-md text-xs transition-colors cursor-pointer inline-flex items-center gap-1.5"
                        >
                            <span class="w-2 h-2 rounded-full bg-card-gold-band shrink-0" aria-hidden="true"></span>
                            <span>Gold</span>
                        </button>
                    </div>
                </div>

                {{-- Luxury Physical Aspect Card (Option 1) --}}
                <div class="w-full">
                    <x-ui.membership-card 
                        :member-name="auth()->check() ? auth()->user()->name : 'Pasien Terdaftar'"
                        :member-id="auth()->check() && auth()->user()->member_id ? auth()->user()->member_id : 'DAE-M-882910'"
                        :member-tier="auth()->check() && auth()->user()->membershipTier ? auth()->user()->membershipTier->name : 'Silver'"
                        :available-points="auth()->check() ? (int) auth()->user()->available_points : 1250"
                        :preview="true"
                    />
                </div>

                {{-- Card Transparency & Value Subtitle --}}
                <div class="w-full max-w-[420px] px-1 flex items-center justify-between text-xs text-text-secondary">
                    <div class="flex items-center gap-1.5">
                        <x-ui.icon name="sparkles" size="xs" class="text-brand-secondary" />
                        <span>Nilai Tukar: <strong>1 Poin = Rp {{ number_format($exchangeRate, 0, ',', '.') }}</strong></span>
                    </div>
                    <span class="font-mono text-xs text-text-tertiary">Kartu Fisik &amp; Digital</span>
                </div>

                <div class="pt-1 text-center w-full max-w-[420px]">
                    @auth
                        <x-ui.button variant="primary" size="md" href="{{ route('customer.membership') }}" iconRight="arrow-right" class="w-full justify-center">
                            Lihat Status Saldo &amp; Poin Saya
                        </x-ui.button>
                    @else
                        <x-ui.button variant="primary" size="md" href="{{ route('register') }}" iconRight="arrow-right" class="w-full justify-center">
                            Daftar Member Pasien Sekarang (Gratis)
                        </x-ui.button>
                    @endauth
                </div>
            </div>
        </div>
    </div>
</section>
