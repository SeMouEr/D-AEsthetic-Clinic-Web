@extends('components.layouts.public')

@section('title', "Program Membership Pasien – " . \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny"))

@section('content')
@php
    $clinicName = \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny");
    $pointRate = (int) ($membership['exchange_rate'] ?? \App\Models\Setting::getPointExchangeRate());
    $treatmentThreshold = (int) ($membership['treatment_threshold'] ?? \App\Models\Setting::get('treatment_spend_threshold', 10000));
    $expiryMonths = (int) ($membership['points_expiry_months'] ?? \App\Models\Setting::getPointsExpiryMonths());
    $maxDiscountPercent = (int) ($membership['max_discount_percent'] ?? 100);
    $minRedeem = (int) ($membership['min_redeem'] ?? 1);
    
    $whatsappNumber = \App\Support\WhatsAppHelper::clinicWhatsApp();
    $generalWaUrl = \App\Support\WhatsAppHelper::generalInquiryUrl();
    $multipliers = $membership['multipliers'] ?? \App\Models\Setting::getAllTierMultipliers();
    $goldMultiplier = (float) ($multipliers['Gold'] ?? 2.0);
    $silverMultiplier = (float) ($multipliers['Silver'] ?? 1.5);
    $bronzeMultiplier = (float) ($multipliers['Bronze'] ?? 1.0);
    $treatmentPoints = (int) ($membership['treatment_points'] ?? \App\Models\Setting::get('treatment_points_per_threshold', 1));
    $formatMulLabel = fn (float $mul): string => rtrim(rtrim(number_format($mul, 2, '.', ''), '0'), '.') . 'x';
    $bronzeMulLabel = $formatMulLabel($bronzeMultiplier);
    $silverMulLabel = $formatMulLabel($silverMultiplier);
    $goldMulLabel = $formatMulLabel($goldMultiplier);
    $exampleBasePts = $treatmentThreshold > 0 ? (int) floor(500000 / $treatmentThreshold) * $treatmentPoints : 0;
    $exampleGoldPts = (int) round($exampleBasePts * $goldMultiplier);
@endphp

<div class="min-h-screen bg-surface pb-20" x-data="{
    spendAmount: 1000000,
    pointRate: {{ (int) $pointRate }},
    spendThreshold: {{ (int) $treatmentThreshold }},
    treatmentPoints: {{ (int) $treatmentPoints }},
    treatmentMethod: @js($membership['treatment_point_method'] ?? 'net_spend'),
    bronzeMul: {{ (float) $bronzeMultiplier }},
    silverMul: {{ (float) $silverMultiplier }},
    goldMul: {{ (float) $goldMultiplier }},
    basePoints() {
        return Math.floor(this.spendAmount / this.spendThreshold) * this.treatmentPoints;
    },
    calcPoints(mul) {
        return Math.round(this.basePoints() * mul);
    },
    cashbackLabel(mul) {
        if (this.treatmentMethod === 'net_spend' && this.spendThreshold > 0 && this.treatmentPoints > 0 && this.pointRate > 0) {
            const pct = Number(((this.treatmentPoints * this.pointRate / this.spendThreshold) * 100 * (Number(mul) || 1)).toFixed(2));
            return 'Setara Cashback Poin ' + String(pct).replace('.', ',') + '%';
        }
        return (Number(mul) || 1) > 1 ? ((Number(mul) || 1) + 'x lebih cepat dari Bronze') : 'Perolehan poin standar';
    },
    formatRupiah(val) {
        return 'Rp ' + Number(val).toLocaleString('id-ID');
    }
}">
    {{-- Page Hero Header (Editorial Style) --}}
    <section class="border-b border-border-default bg-surface-raised py-12 sm:py-16">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-public.breadcrumb :items="[['label' => 'Program Membership']]" />
            <div class="mt-6 flex flex-col lg:flex-row lg:items-end justify-between gap-8">
                <div class="max-w-3xl space-y-3">
                    <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-sm bg-surface-muted border border-border-default text-xs font-bold uppercase tracking-wider text-brand-secondary font-sans">
                        <x-ui.icon name="sparkles" size="xs" class="text-brand-secondary" />
                        <span>Apresiasi Kepercayaan Pasien</span>
                    </div>
                    <h1 class="font-display text-3xl sm:text-4xl lg:text-5xl font-bold text-brand-primary tracking-tight">
                        Setiap Perawatan Anda Kembali Menjadi Potongan Nyata
                    </h1>
                    <p class="text-sm sm:text-base text-text-secondary leading-relaxed font-sans max-w-2xl">
                        Pendaftaran membership gratis tanpa biaya tahunan. Dapatkan poin reward di setiap tindakan medis maupun produk skincare resmi, dan tukarkan langsung sebagai potongan biaya tagihan kasir pada kunjungan Anda berikutnya.
                    </p>
                </div>
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 shrink-0">
                    @auth
                        <x-ui.button
                            variant="primary"
                            size="md"
                            href="{{ route('customer.membership') }}"
                            iconRight="arrow-right"
                            class="min-h-[44px] font-bold px-6 py-2.5 text-xs sm:text-sm"
                        >
                            Lihat Kartu Member Saya
                        </x-ui.button>
                    @else
                        <x-ui.button
                            variant="primary"
                            size="md"
                            href="{{ route('register') }}"
                            class="min-h-[44px] font-bold px-6 py-2.5 text-xs sm:text-sm"
                        >
                            Daftar Member Gratis
                        </x-ui.button>
                        <x-ui.button
                            variant="secondary"
                            size="md"
                            href="{{ route('login') }}"
                            class="min-h-[44px] font-semibold px-5 py-2.5 text-xs sm:text-sm"
                        >
                            Masuk ke Akun
                        </x-ui.button>
                    @endauth
                </div>
            </div>
        </div>
    </section>

    <main class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 pt-10 sm:pt-14 space-y-14 sm:space-y-16">

        {{-- Section 0: Pemisahan Tegas Cara Peroleh Poin vs Nilai Tukar Poin --}}
        <section class="grid grid-cols-1 md:grid-cols-2 gap-6">
            {{-- Kartu A: Cara Memperoleh Poin --}}
            <div class="p-6 rounded-lg border border-border-default bg-surface-raised space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-border-subtle">
                    <span class="text-xs font-bold uppercase tracking-wider text-brand-secondary font-sans block">Cara Memperoleh Poin</span>
                    <span class="text-xs font-mono font-semibold text-text-secondary px-2 py-0.5 rounded-sm bg-surface-muted border border-border-control">Perolehan Reward</span>
                </div>
                <div class="space-y-1">
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl sm:text-3xl font-bold font-mono text-brand-primary tabular-nums">{{ $treatmentPoints }} Poin</span>
                        <span class="text-xs sm:text-sm text-text-secondary">setiap transaksi Rp {{ number_format($treatmentThreshold, 0, ',', '.') }}</span>
                    </div>
                    <p class="text-xs text-text-secondary leading-relaxed font-sans pt-1">
                        Poin otomatis tercatat di akun Anda dari setiap tindakan medis oleh dokter maupun belanja produk skincare di kasir. Tier Silver ({{ $silverMulLabel }}) dan Gold ({{ $goldMulLabel }}) mengumpulkan poin lebih cepat.
                    </p>
                </div>
                <div class="pt-3 border-t border-border-subtle text-xs text-text-primary bg-surface-muted/60 p-3 rounded-md">
                    <strong>Contoh Nyata:</strong> Transaksi perawatan Rp 500.000 menghasilkan <strong>{{ number_format($exampleBasePts, 0, ',', '.') }} Poin</strong> (Member Gold mendapatkan <strong>{{ number_format($exampleGoldPts, 0, ',', '.') }} Poin</strong>).
                </div>
            </div>

            {{-- Kartu B: Nilai Tukar Saat Dipakai --}}
            <div class="p-6 rounded-lg border border-border-default bg-surface-raised space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-border-subtle">
                    <span class="text-xs font-bold uppercase tracking-wider text-brand-secondary font-sans block">Nilai Tukar Saat Ditukarkan</span>
                    <span class="text-xs font-mono font-semibold text-status-success px-2 py-0.5 rounded-sm bg-surface-muted border border-border-control">Potongan Langsung</span>
                </div>
                <div class="space-y-1">
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl sm:text-3xl font-bold font-mono text-brand-primary tabular-nums">1 Poin = Rp {{ number_format($pointRate, 0, ',', '.') }}</span>
                        <span class="text-xs sm:text-sm text-text-secondary">potongan tagihan tunai</span>
                    </div>
                    <p class="text-xs text-text-secondary leading-relaxed font-sans pt-1">
                        Poin langsung memotong total pembayaran kasir klinik hingga {{ $maxDiscountPercent }}% dari biaya perawatan Anda. Tidak ada syarat batas minimum yang rumit (dapat ditukarkan mulai {{ $minRedeem }} poin).
                    </p>
                </div>
                <div class="pt-3 border-t border-border-subtle text-xs text-text-primary bg-surface-muted/60 p-3 rounded-md">
                    <strong>Contoh Nyata:</strong> Saldo 50 Poin langsung memotong tagihan kasir sebesar <strong>Rp {{ number_format(50 * $pointRate, 0, ',', '.') }}</strong>.
                </div>
            </div>
        </section>

        {{-- Section 1: 4 Keuntungan Nyata (Pilar Nilai) --}}
        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($membership['member_benefits'] as $benefit)
                <div class="p-5 rounded-lg border border-border-default bg-surface-raised space-y-2.5">
                    <div class="w-9 h-9 rounded-md bg-surface-muted flex items-center justify-center text-brand-primary">
                        <x-ui.icon name="{{ $benefit['icon'] }}" size="sm" class="text-brand-secondary" />
                    </div>
                    <h3 class="font-sans font-bold text-sm sm:text-base text-brand-primary">{{ $benefit['title'] }}</h3>
                    <p class="text-xs text-text-secondary leading-relaxed font-sans">{{ $benefit['description'] }}</p>
                </div>
            @endforeach
        </section>

        {{-- Section 2: Trio Kartu Tier & Hak Istimewa (Akselerasi Poin Dinamis) --}}
        <section class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-brand-secondary block font-sans">Tingkatan Keanggotaan</span>
                    <h2 class="font-sans text-xl sm:text-2xl font-bold text-brand-primary mt-1">
                        Tingkatan Member &amp; Kecepatan Pengumpulan Poin
                    </h2>
                    <p class="text-xs sm:text-sm text-text-secondary font-sans mt-1 max-w-2xl">
                        Level keanggotaan Anda bertambah dari setiap perawatan dan pembelian skincare. Menukarkan poin untuk berhemat <strong>tidak akan mengurangi level member</strong> Anda.
                        @if(!empty($membership['tier_retention']['enabled']))
                            Status Silver &amp; Gold dievaluasi setiap <strong>{{ $membership['tier_retention']['months'] }} bulan</strong> (minimal belanja Silver Rp {{ number_format($membership['tier_retention']['silver_min_spend'], 0, ',', '.') }} / Gold Rp {{ number_format($membership['tier_retention']['gold_min_spend'], 0, ',', '.') }}).
                        @endif
                    </p>
                </div>
                <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-surface-muted border border-border-default text-xs text-text-secondary shrink-0">
                    <x-ui.icon name="shield-check" size="xs" class="text-brand-secondary" />
                    <span>
                        @if(!empty($membership['tier_retention']['enabled']))
                            Evaluasi Tier: <strong>Tiap {{ $membership['tier_retention']['months'] }} Bulan</strong>
                        @else
                            Privilese Member: <strong>Level Tetap Terjaga</strong>
                        @endif
                    </span>
                </div>
            </div>

            {{-- 3 Columns Tier Cards --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach($membership['tiers'] as $tier)
                    @php
                        $isGold = strtolower($tier['name']) === 'gold';
                        $isSilver = strtolower($tier['name']) === 'silver';
                        $isBronze = strtolower($tier['name']) === 'bronze';
                    @endphp
                    <div class="rounded-lg border {{ $isGold ? 'border-brand-primary/50 bg-surface-raised ring-1 ring-brand-primary/20' : 'border-border-default bg-surface-raised' }} p-6 flex flex-col justify-between space-y-6">
                        <div class="space-y-4">
                            {{-- Header Tier Card --}}
                            <div class="flex items-center justify-between pb-3 border-b border-border-default">
                                <div>
                                    <h3 class="font-sans text-lg font-bold text-brand-primary">{{ $tier['name'] }} Member</h3>
                                    <span class="text-xs text-text-secondary font-mono">{{ $tier['range_label'] }}</span>
                                </div>
                                <span class="text-xs font-mono px-2 py-0.5 rounded-sm font-semibold {{ $isGold ? 'bg-surface-warning text-status-warning border border-border-default' : ($isSilver ? 'bg-surface-muted text-text-primary border border-border-default' : 'bg-surface-muted text-text-secondary border border-border-control') }}">
                                    {{ $tier['badge'] }}
                                </span>
                            </div>

                            {{-- Multiplier Spotlight --}}
                            <div class="p-3.5 rounded-lg {{ $isGold ? 'bg-brand-primary text-on-dark' : ($isSilver ? 'bg-surface-muted border border-border-default text-brand-primary' : 'bg-surface-muted border border-border-subtle text-text-primary') }}">
                                <span class="text-xs uppercase font-bold tracking-wider {{ $isGold ? 'text-on-dark-secondary' : 'text-text-secondary' }} block font-sans">
                                    {{ !empty($tier['cashback_label']) ? 'Cashback Poin Reward' : 'Kecepatan Pengumpulan Poin' }}
                                </span>
                                <div class="flex items-baseline gap-2 mt-0.5">
                                    @if(!empty($tier['cashback_label']))
                                        <span class="text-2xl font-bold font-mono tracking-tight">Cashback {{ $tier['cashback_label'] }}</span>
                                        <span class="text-xs {{ $isGold ? 'text-accent' : 'text-brand-secondary' }} font-bold">
                                            {{ $tier['multiplier'] > 1.0 ? $tier['multiplier_label'] . ' Lebih Cepat' : $tier['multiplier_label'] . ' Standar' }}
                                        </span>
                                    @else
                                        <span class="text-2xl font-bold font-mono tracking-tight">{{ $tier['multiplier_label'] }} Poin</span>
                                        <span class="text-xs {{ $isGold ? 'text-accent' : 'text-brand-secondary' }} font-bold">
                                            {{ $tier['multiplier'] > 1.0 ? 'Lebih Cepat' : 'Standar' }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs {{ $isGold ? 'text-on-dark-secondary' : 'text-text-secondary' }} mt-1">
                                    @if(!empty($tier['cashback_label']))
                                        @if($isGold)
                                            Nikmati Cashback Poin {{ $tier['cashback_label'] }} ({{ $tier['multiplier_label'] }} lebih cepat) di setiap kunjungan dokter &amp; kasir skincare.
                                        @elseif($isSilver)
                                            Nikmati Cashback Poin {{ $tier['cashback_label'] }} ({{ $tier['multiplier_label'] }} lebih cepat) di setiap transaksi.
                                        @else
                                            Nikmati Cashback Poin {{ $tier['cashback_label'] }} ({{ $treatmentPoints }} poin untuk setiap Rp {{ number_format($treatmentThreshold, 0, ',', '.') }} transaksi).
                                        @endif
                                    @else
                                        @if($isGold || $isSilver)
                                            Kumpulkan poin {{ $tier['multiplier_label'] }} lebih cepat di setiap transaksi.
                                        @else
                                            Kumpulkan {{ $tier['multiplier_label'] }} poin dasar di setiap transaksi.
                                        @endif
                                    @endif
                                </p>
                            </div>

                            {{-- Benefits List --}}
                            <div class="space-y-2 pt-2">
                                <span class="text-xs uppercase font-bold tracking-wider text-text-tertiary block font-sans">Hak Istimewa:</span>
                                <ul class="space-y-2 text-xs text-text-primary">
                                    @foreach($tier['benefits'] as $b)
                                        <li class="flex items-start gap-2">
                                            <x-ui.icon name="check" size="xs" class="text-brand-secondary shrink-0 mt-0.5" />
                                            <span class="leading-relaxed">{{ $b }}</span>
                                        </li>
                                    @endforeach
                                    <li class="flex items-start gap-2 text-text-secondary">
                                        <x-ui.icon name="check" size="xs" class="text-brand-secondary shrink-0 mt-0.5" />
                                        <span>Potongan tunai Rp {{ number_format($pointRate, 0, ',', '.') }} per poin</span>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        {{-- Footer Card --}}
                        <div class="pt-4 border-t border-border-default/80">
                            <span class="text-xs text-text-secondary block font-sans">
                                <strong>Syarat:</strong> {{ $tier['short_spend'] }}
                            </span>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Section 3: Kalkulator Simulasi Poin Interaktif (Alpine.js) --}}
        <section class="rounded-lg border border-border-default bg-surface-raised p-6 sm:p-8 space-y-6">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-4 border-b border-border-default">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-brand-secondary block font-sans">Kalkulator Simulasi</span>
                    <h2 class="font-sans text-xl sm:text-2xl font-bold text-brand-primary mt-1">
                        Hitung Poin &amp; Potongan Tunai yang Anda Nikmati
                    </h2>
                    <p class="text-xs sm:text-sm text-text-secondary font-sans mt-1">
                        Geser nominal estimasi perawatan Anda untuk melihat perbandingan keuntungan nyata di setiap jenjang.
                    </p>
                </div>
                <div class="text-left md:text-right">
                    <span class="text-xs text-text-secondary block">Estimasi Belanja:</span>
                    <span class="text-2xl font-bold font-mono text-brand-primary" x-text="formatRupiah(spendAmount)"></span>
                </div>
            </div>

            {{-- Slider Control --}}
            <div class="space-y-2 max-w-2xl">
                <input 
                    type="range" 
                    min="100000" 
                    max="5000000" 
                    step="50000" 
                    x-model.number="spendAmount"
                    class="w-full h-2 bg-surface-muted rounded-lg appearance-none cursor-pointer accent-brand-primary"
                />
                <div class="flex justify-between text-xs text-text-tertiary font-mono">
                    <span>Rp 100.000</span>
                    <span>Rp 2.500.000</span>
                    <span>Rp 5.000.000</span>
                </div>
            </div>

            {{-- Result Cards Comparison --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                {{-- Bronze --}}
                <div class="p-4 rounded-lg border border-border-default bg-surface space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-bold text-text-secondary">Bronze Member</span>
                        <span class="font-mono text-text-tertiary" x-text="bronzeMul + 'x'"></span>
                    </div>
                    <div class="space-y-0.5">
                        <span class="text-xl font-bold font-mono text-brand-primary" x-text="calcPoints(bronzeMul) + ' Poin'"></span>
                        <span class="block text-xs font-mono text-status-success font-semibold" x-text="'Hemat ' + formatRupiah(calcPoints(bronzeMul) * pointRate)"></span>
                    </div>
                    <span class="text-xs text-text-secondary block pt-1 border-t border-border-subtle" x-text="cashbackLabel(bronzeMul)"></span>
                </div>

                {{-- Silver --}}
                <div class="p-4 rounded-lg border border-border-default bg-surface space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-bold text-brand-secondary">Silver Member</span>
                        <span class="font-mono text-brand-secondary font-bold" x-text="silverMul + 'x'"></span>
                    </div>
                    <div class="space-y-0.5">
                        <span class="text-xl font-bold font-mono text-brand-primary" x-text="calcPoints(silverMul) + ' Poin'"></span>
                        <span class="block text-xs font-mono text-status-success font-semibold" x-text="'Hemat ' + formatRupiah(calcPoints(silverMul) * pointRate)"></span>
                    </div>
                    <span class="text-xs text-text-secondary block pt-1 border-t border-border-subtle" x-text="cashbackLabel(silverMul)"></span>
                </div>

                {{-- Gold VIP --}}
                <div class="p-4 rounded-lg border border-brand-accent/60 bg-brand-accent/5 space-y-2">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-bold text-brand-primary">Gold Member</span>
                        <span class="font-mono text-brand-primary font-bold" x-text="goldMul + 'x'"></span>
                    </div>
                    <div class="space-y-0.5">
                        <span class="text-xl font-bold font-mono text-brand-primary" x-text="calcPoints(goldMul) + ' Poin'"></span>
                        <span class="block text-xs font-mono text-status-success font-bold" x-text="'Hemat ' + formatRupiah(calcPoints(goldMul) * pointRate)"></span>
                    </div>
                    <span class="text-xs text-text-primary block font-medium pt-1 border-t border-border-subtle" x-text="cashbackLabel(goldMul)"></span>
                </div>
            </div>
        </section>

        {{-- Section 4: Alur Program (01 - 04 Numbered Hairline) --}}
        <section class="rounded-lg border border-border-default bg-surface-raised p-6 sm:p-8 space-y-6">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-brand-secondary block font-sans">Langkah Mudah</span>
                <h2 class="font-sans text-xl sm:text-2xl font-bold text-brand-primary mt-1">
                    Cara Mendapatkan &amp; Menikmati Potongan Poin
                </h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 pt-2">
                @foreach($membership['how_it_works'] as $step)
                    <div class="border-t border-border-default pt-4 space-y-2">
                        <span class="font-mono text-xl sm:text-2xl font-bold text-brand-secondary tabular-nums block">{{ $step['step'] }}</span>
                        <h3 class="font-sans text-sm sm:text-base font-bold text-brand-primary">{{ $step['title'] }}</h3>
                        <p class="text-xs text-text-secondary leading-relaxed font-sans">{{ $step['desc'] }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Section 5: Pertanyaan Umum (FAQ Edukatif & Objection Handling) --}}
        <section class="rounded-lg border border-border-default bg-surface-raised p-6 sm:p-8 space-y-5" x-data="{ activeFaq: null }">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-brand-secondary block font-sans">Pusat Informasi</span>
                <h2 class="font-sans text-xl sm:text-2xl font-bold text-brand-primary mt-1">
                    Pertanyaan Seputar Membership &amp; Poin
                </h2>
            </div>

            <div class="divide-y divide-border-default border-y border-border-default">
                {{-- FAQ 1 --}}
                <div class="py-4">
                    <button 
                        type="button" 
                        @click="activeFaq = activeFaq === 1 ? null : 1"
                        class="w-full flex items-center justify-between text-left font-sans font-bold text-sm sm:text-base text-brand-primary cursor-pointer"
                    >
                        <span>Apakah ada biaya untuk mendaftar membership?</span>
                        <x-ui.icon name="chevron-down" size="xs" class="text-text-secondary transition-transform duration-200" ::class="activeFaq === 1 ? 'rotate-180' : ''" />
                    </button>
                    <div x-show="activeFaq === 1" x-collapse class="mt-2 text-xs sm:text-sm text-text-secondary leading-relaxed font-sans pr-4">
                        Pendaftaran membership gratis tanpa biaya apa pun. Akun aktif otomatis saat Anda mendaftar di website atau melakukan kunjungan perawatan pertama di klinik.
                    </div>
                </div>

                {{-- FAQ 2 --}}
                <div class="py-4">
                    <button 
                        type="button" 
                        @click="activeFaq = activeFaq === 2 ? null : 2"
                        class="w-full flex items-center justify-between text-left font-sans font-bold text-sm sm:text-base text-brand-primary cursor-pointer"
                    >
                        <span>Bagaimana cara menghitung poin yang saya dapatkan?</span>
                        <x-ui.icon name="chevron-down" size="xs" class="text-text-secondary transition-transform duration-200" ::class="activeFaq === 2 ? 'rotate-180' : ''" />
                    </button>
                    <div x-show="activeFaq === 2" x-collapse class="mt-2 text-xs sm:text-sm text-text-secondary leading-relaxed font-sans pr-4">
                        Setiap transaksi tindakan medis maupun produk skincare resmi menghasilkan {{ $treatmentPoints }} poin per kelipatan Rp {{ number_format($treatmentThreshold, 0, ',', '.') }}. Jika Anda berada di tingkat Silver ({{ $silverMulLabel }}) atau Gold ({{ $goldMulLabel }}), perolehan poin Anda otomatis dikalikan lebih banyak.
                    </div>
                </div>

                {{-- FAQ 3 --}}
                <div class="py-4">
                    <button 
                        type="button" 
                        @click="activeFaq = activeFaq === 3 ? null : 3"
                        class="w-full flex items-center justify-between text-left font-sans font-bold text-sm sm:text-base text-brand-primary cursor-pointer"
                    >
                        <span>Berapa nilai rupiah dari 1 poin reward dan bagaimana cara menukarnya?</span>
                        <x-ui.icon name="chevron-down" size="xs" class="text-text-secondary transition-transform duration-200" ::class="activeFaq === 3 ? 'rotate-180' : ''" />
                    </button>
                    <div x-show="activeFaq === 3" x-collapse class="mt-2 text-xs sm:text-sm text-text-secondary leading-relaxed font-sans pr-4">
                        Setiap <strong>1 Poin bernilai potongan Rp {{ number_format($pointRate, 0, ',', '.') }}</strong> saat pembayaran di kasir. Anda dapat menukarkannya langsung di kasir klinik saat membayar tindakan medis maupun produk skincare. Penukaran dapat memotong tagihan hingga {{ $maxDiscountPercent }}% dari total biaya Anda.
                    </div>
                </div>

                {{-- FAQ 4 --}}
                <div class="py-4">
                    <button 
                        type="button" 
                        @click="activeFaq = activeFaq === 4 ? null : 4"
                        class="w-full flex items-center justify-between text-left font-sans font-bold text-sm sm:text-base text-brand-primary cursor-pointer"
                    >
                        <span>Apakah poin yang saya pakai untuk potongan akan menurunkan level tier saya?</span>
                        <x-ui.icon name="chevron-down" size="xs" class="text-text-secondary transition-transform duration-200" ::class="activeFaq === 4 ? 'rotate-180' : ''" />
                    </button>
                    <div x-show="activeFaq === 4" x-collapse class="mt-2 text-xs sm:text-sm text-text-secondary leading-relaxed font-sans pr-4">
                        Tentu tidak. Poin yang Anda tukarkan hanya digunakan sebagai potongan pembayaran saat itu, sehingga level member yang sudah Anda nikmati tetap aman. Anda bisa bebas menikmati hematnya perawatan tanpa khawatir level Anda berkurang.
                    </div>
                </div>

                {{-- FAQ 5 --}}
                <div class="py-4">
                    <button 
                        type="button" 
                        @click="activeFaq = activeFaq === 5 ? null : 5"
                        class="w-full flex items-center justify-between text-left font-sans font-bold text-sm sm:text-base text-brand-primary cursor-pointer"
                    >
                        <span>Berapa lama masa aktif poin saya?</span>
                        <x-ui.icon name="chevron-down" size="xs" class="text-text-secondary transition-transform duration-200" ::class="activeFaq === 5 ? 'rotate-180' : ''" />
                    </button>
                    <div x-show="activeFaq === 5" x-collapse class="mt-2 text-xs sm:text-sm text-text-secondary leading-relaxed font-sans pr-4">
                        Poin berlaku selama <strong>{{ $expiryMonths }} bulan</strong> sejak transaksi terakhir. Setiap kali Anda melakukan kunjungan treatment medis atau pembelian produk skincare baru di klinik, masa aktif seluruh saldo poin Anda otomatis diperpanjang {{ $expiryMonths }} bulan ke depan.
                    </div>
                </div>
            </div>
        </section>

        {{-- Section 6: CTA Registrasi / Bantuan WhatsApp --}}
        <section class="rounded-lg border border-border-default bg-surface-raised p-8 sm:p-10 flex flex-col md:flex-row items-center justify-between gap-6">
            <div class="space-y-2 text-center md:text-left">
                <h2 class="font-display text-2xl sm:text-3xl font-bold text-brand-primary">Siap Merawat Diri &amp; Mengumpulkan Hadiah?</h2>
                <p class="text-xs sm:text-sm text-text-secondary max-w-xl font-sans">
                    Daftar akun member gratis sekarang untuk mulai mengumpulkan poin di setiap kunjungan perawatan Anda.
                </p>
            </div>
            <div class="flex items-center gap-3 shrink-0">
                @guest
                    <x-ui.button
                        variant="primary"
                        size="md"
                        href="{{ route('register') }}"
                        class="font-bold px-6 py-2.5 text-xs sm:text-sm"
                    >
                        Daftar Akun Member
                    </x-ui.button>
                @endguest
                <x-ui.button
                    variant="whatsapp"
                    size="md"
                    href="{{ $generalWaUrl }}"
                    target="_blank"
                    rel="noopener"
                    iconLeft="whatsapp"
                    class="font-semibold px-5 py-2.5 text-xs sm:text-sm"
                >
                    Konsultasi via WhatsApp
                </x-ui.button>
            </div>
        </section>
    </main>
</div>
@endsection
