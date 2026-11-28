@extends('layouts.customer')

@section('page')
    <div class="space-y-6 sm:space-y-8">
        {{-- 1. Editorial Header & Greeting (B-01 §6, §11) --}}
        <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-border-subtle pb-4 sm:pb-5">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary block mb-1">
                    Portal Pasien &bull; {{ $clinicContact['name'] ?? "D'AEsthetic Clinic" }}
                </span>
                <h1 class="font-sans text-2xl sm:text-3xl font-bold text-text-primary tracking-tight">
                    Selamat datang kembali, {{ $customer->firstName }}
                </h1>
                <p class="text-sm text-text-secondary mt-1">
                    Lihat jadwal perawatan, saldo poin, dan status member Anda.
                </p>
            </div>

            <div class="shrink-0 flex items-center gap-2.5">
                <x-ui.button
                    variant="accent"
                    size="md"
                    :href="route('booking')"
                    iconLeft="calendar"
                    class="w-full sm:w-auto min-h-[44px]"
                >
                    Buat Booking Baru
                </x-ui.button>
            </div>
        </header>

        {{-- 2. Responsive Dashboard Grid (Mobile-first priority via contents + order-*, Desktop 2 kolom 7:5) --}}
        @php
            $hasActiveBooking = ! empty($upcomingBooking);
        @endphp
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">
            
            {{-- Left Column (Lg: 7 cols): Janji Terdekat, Promo & Pengumuman, Riwayat Perawatan --}}
            <div class="contents lg:block lg:col-span-7 lg:space-y-8">
                
                {{-- (A) Upcoming Booking --}}
                <section aria-labelledby="upcoming-booking-title" class="{{ $hasActiveBooking ? 'order-1' : 'order-2' }} lg:order-none space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 id="upcoming-booking-title" class="text-sm sm:text-base font-semibold text-text-primary flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-brand-primary shrink-0" aria-hidden="true"></span>
                            <span>Jadwal Kunjungan Terdekat</span>
                        </h2>
                        <a href="{{ route('customer.bookings') }}" class="min-h-[44px] inline-flex items-center text-xs font-medium text-text-link hover:underline focus-visible:outline-none focus-visible:underline">
                            Semua Booking &rarr;
                        </a>
                    </div>

                    @if($upcomingBooking)
                        <x-ui.booking-card
                            :booking="$upcomingBooking"
                            variant="upcoming"
                        />
                    @else
                        {{-- Compact Clean Empty State (tidak memakan banyak tinggi di layar mobile) --}}
                        <div class="p-4 sm:p-5 bg-surface-raised border border-border-default rounded-lg flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="flex items-start gap-3">
                                <div class="w-10 h-10 rounded-md bg-surface-muted text-text-secondary border border-border-subtle flex items-center justify-center shrink-0" aria-hidden="true">
                                    <x-ui.icon name="calendar" size="md" />
                                </div>
                                <div>
                                    <h3 class="text-sm font-semibold text-text-primary">Belum ada jadwal aktif</h3>
                                    <p class="text-xs text-text-secondary mt-0.5 leading-relaxed">
                                        Pilih treatment dan jadwal dokter yang cocok untuk kunjungan Anda berikutnya.
                                    </p>
                                </div>
                            </div>
                            <x-ui.button
                                variant="primary"
                                size="sm"
                                :href="route('booking')"
                                iconLeft="plus"
                                class="w-full sm:w-auto min-h-[44px] shrink-0"
                            >
                                Pilih Jadwal
                            </x-ui.button>
                        </div>
                    @endif
                </section>

                {{-- (B) Promo & Pengumuman Klinik --}}
                @if(isset($featuredEvents) && $featuredEvents->isNotEmpty())
                    <section aria-labelledby="featured-promos-title" class="order-4 lg:order-none space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary block">Info Klinik</span>
                                <h2 id="featured-promos-title" class="text-sm sm:text-base font-semibold text-text-primary">
                                    Promo &amp; Pengumuman
                                </h2>
                            </div>
                            <a href="{{ route('customer.events') }}" class="min-h-[44px] inline-flex items-center text-xs font-medium text-text-link hover:underline focus-visible:outline-none focus-visible:underline">
                                Lihat Semua &rarr;
                            </a>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                            @foreach($featuredEvents->take(2) as $promo)
                                @php
                                    $promoPeriod = $promo->event_start->translatedFormat('d M Y') . ($promo->event_end ? ' – ' . $promo->event_end->translatedFormat('d M Y') : ' (Terbatas)');
                                @endphp
                                <x-ui.promo-card
                                    :title="$promo->title"
                                    :period="$promoPeriod"
                                    :description="$promo->description"
                                    :image="$promo->image ? asset($promo->image) : null"
                                    :href="route('events.show', $promo->slug)"
                                />
                            @endforeach
                        </div>
                    </section>
                @endif

                {{-- (C) Riwayat Perawatan Terakhir --}}
                <section aria-labelledby="recent-treatments-title" class="order-5 lg:order-none bg-surface-raised border border-border-default rounded-lg overflow-hidden">
                    <div class="p-4 sm:p-5 border-b border-border-subtle bg-surface-muted/30 flex items-center justify-between gap-2">
                        <div>
                            <h2 id="recent-treatments-title" class="text-sm sm:text-base font-semibold text-text-primary">
                                Perawatan Terakhir
                            </h2>
                            <p class="text-xs text-text-secondary mt-0.5">Catatan treatment yang sudah Anda selesaikan.</p>
                        </div>
                        <a href="{{ route('customer.bookings', ['tab' => 'history']) }}" class="min-h-[44px] inline-flex items-center text-xs font-medium text-text-link hover:underline focus-visible:outline-none focus-visible:underline shrink-0">
                            Riwayat Lengkap &rarr;
                        </a>
                    </div>

                    <div class="divide-y divide-border-subtle text-xs sm:text-sm">
                        @forelse($recentTreatments as $item)
                            <div class="p-4 flex items-center justify-between gap-3 hover:bg-surface-muted/40 transition-colors">
                                <div class="min-w-0 flex-1">
                                    <p class="font-medium text-text-primary truncate">{{ $item->treatment }}</p>
                                    <p class="text-xs text-text-secondary font-mono mt-0.5">{{ $item->date }}</p>
                                </div>
                                <div class="text-right shrink-0">
                                    <x-ui.badge variant="success" size="sm">Selesai</x-ui.badge>
                                    @if(!empty($item->pointsEarned) && $item->pointsEarned > 0)
                                        <p class="text-xs text-text-secondary font-mono mt-1 tabular-nums">+{{ $item->pointsEarned }} Poin</p>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="p-6 text-center text-xs text-text-secondary">
                                Belum ada riwayat perawatan medis estetika yang tercatat.
                            </div>
                        @endforelse
                    </div>
                </section>

            </div>

            {{-- Right Column (Lg: 5 cols): Hub Keanggotaan & Poin, Aksi Layanan Pasien, Referral --}}
            <div class="contents lg:block lg:col-span-5 lg:space-y-8">
                
                {{-- (A) Hub Terpadu Keanggotaan, Nilai Poin & Progres Level --}}
                @php
                    $rate = \App\Models\Setting::getPointExchangeRate();
                    $totalRupiah = (int) $customer->availablePoints * $rate;
                    $hasUpgrade = ! empty($tierProgress['next_tier']);
                    $hasRetention = ! empty($tierRetention['applicable']);
                    $defaultTierTab = ($hasRetention && (! $hasUpgrade || ! empty($tierRetention['is_expiring_soon']))) ? 'retain' : 'upgrade';
                @endphp
                <section aria-labelledby="membership-card-heading" class="{{ $hasActiveBooking ? 'order-2' : 'order-1' }} lg:order-none space-y-3">
                    <div class="flex items-center justify-between gap-2 px-1">
                        <h2 id="membership-card-heading" class="text-xs font-semibold uppercase tracking-wider text-text-secondary">
                            Keanggotaan &amp; Poin Anda
                        </h2>
                        <a href="{{ route('customer.membership') }}" class="min-h-[44px] inline-flex items-center text-xs font-medium text-text-link hover:underline focus-visible:outline-none focus-visible:underline">
                            Detail Level &rarr;
                        </a>
                    </div>

                    <x-ui.membership-card :customer="$customer" />

                    <div class="bg-surface-raised border border-border-default rounded-lg overflow-hidden divide-y divide-border-subtle">
                        {{-- Block 1: Nilai Poin (Uang Potongan) --}}
                        <div class="p-4 sm:p-5 space-y-1.5">
                            <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary block">Nilai Poin Anda</span>
                            <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
                                <span class="text-2xl font-bold font-mono text-brand-primary tabular-nums">
                                    Rp {{ number_format($totalRupiah, 0, ',', '.') }}
                                </span>
                                <span class="text-xs text-text-secondary font-mono tabular-nums">
                                    ({{ number_format($customer->availablePoints, 0, ',', '.') }} Poin)
                                </span>
                            </div>
                            <p class="text-xs text-text-secondary leading-relaxed">
                                1 Poin = Rp {{ number_format($rate, 0, ',', '.') }} potongan langsung saat bayar.
                            </p>
                        </div>

                        {{-- Block 2: Progres Level & Retensi --}}
                        @if($hasUpgrade || $hasRetention || !empty($tierProgress))
                            <div
                                @if($hasUpgrade && $hasRetention)
                                    x-data="{ tab: @js($defaultTierTab) }"
                                @endif
                                class="p-4 sm:p-5 space-y-3"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h3 id="home-tier-progress-heading" class="text-sm font-semibold text-text-primary">
                                        Progres Tier {{ $customer->tier }}
                                    </h3>
                                    @if(!$hasUpgrade && !$hasRetention)
                                        <x-ui.badge variant="success" size="sm">Level Tertinggi ({{ $customer->tier }})</x-ui.badge>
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
                                            class="min-h-[44px] px-2.5 py-1.5 rounded-sm text-xs transition-colors cursor-pointer flex items-center justify-center text-center"
                                        >
                                            Naik ke {{ $tierProgress['next_tier'] }}
                                        </button>
                                        <button
                                            type="button"
                                            role="tab"
                                            @click="tab = 'retain'"
                                            :aria-selected="(tab === 'retain').toString()"
                                            :class="tab === 'retain' ? 'bg-surface-raised text-text-primary font-semibold border border-border-subtle' : 'text-text-secondary hover:text-text-primary font-medium border border-transparent'"
                                            class="min-h-[44px] px-2.5 py-2 rounded-sm text-xs transition-colors cursor-pointer flex items-center justify-center gap-1.5 text-center whitespace-nowrap"
                                        >
                                            <span>Jaga {{ $customer->tier }}</span>
                                            @if(!empty($tierRetention['is_expiring_soon']))
                                                <span class="w-2 h-2 rounded-full bg-warning shrink-0" aria-hidden="true"></span>
                                            @endif
                                        </button>
                                    </div>
                                @endif

                                @if($hasUpgrade)
                                    <div
                                        @if($hasUpgrade && $hasRetention) x-show="tab === 'upgrade'" x-cloak @endif
                                        class="space-y-2"
                                    >
                                        <div class="flex flex-wrap items-baseline justify-between gap-2 text-xs">
                                            <span class="text-text-secondary font-medium">Menuju <strong class="text-text-primary">{{ $tierProgress['next_tier'] }}</strong></span>
                                            <span class="font-mono font-semibold text-text-secondary tabular-nums">{{ $tierProgress['percentage'] }}%</span>
                                        </div>
                                        <div class="flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5 font-mono tabular-nums">
                                            <span class="text-base font-bold text-text-primary">{{ number_format($tierProgress['current_points']) }}</span>
                                            <span class="text-xs text-text-secondary">dari {{ number_format($tierProgress['next_threshold']) }} poin</span>
                                        </div>
                                        <div class="w-full bg-surface-muted rounded-full h-2.5 overflow-hidden p-0.5 border border-border-default">
                                            <div class="bg-brand-primary h-1.5 rounded-full transition-all duration-500" style="width: {{ $tierProgress['percentage'] }}%"></div>
                                        </div>
                                        <p class="text-xs text-text-secondary leading-relaxed">
                                            Kumpulkan <strong class="text-text-primary font-mono tabular-nums">{{ number_format($tierProgress['points_needed']) }} poin</strong> lagi untuk naik ke level {{ $tierProgress['next_tier'] }}.
                                        </p>
                                    </div>
                                @elseif(!$hasRetention)
                                    <p class="text-xs text-text-secondary leading-relaxed">
                                        Level member tertinggi sudah tercapai.
                                    </p>
                                @endif

                                @if($hasRetention)
                                    <div @if($hasUpgrade && $hasRetention) x-show="tab === 'retain'" x-cloak @endif>
                                        <x-customer.retention-quest
                                            :tierRetention="$tierRetention"
                                            :tierName="$customer->tier"
                                        />
                                    </div>
                                @endif
                            </div>
                        @endif

                        {{-- Block 3: 2 Tautan Aksi Sejajar --}}
                        <div class="grid grid-cols-2 divide-x divide-border-subtle bg-surface-muted/30">
                            <a href="{{ route('customer.points') }}" class="min-h-[44px] px-3 py-2.5 flex items-center justify-center gap-1.5 text-xs font-semibold text-text-link hover:bg-surface-muted transition-colors focus-visible:outline-none focus-visible:bg-surface-muted">
                                <span>Riwayat Poin</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                            <a href="{{ route('customer.membership') }}" class="min-h-[44px] px-3 py-2.5 flex items-center justify-center gap-1.5 text-xs font-semibold text-text-link hover:bg-surface-muted transition-colors focus-visible:outline-none focus-visible:bg-surface-muted">
                                <span>Keuntungan Level</span>
                                <span aria-hidden="true">&rarr;</span>
                            </a>
                        </div>
                    </div>
                </section>

                {{-- (C) Aksi & Layanan Pasien --}}
                <nav aria-label="Aksi & Layanan Pasien" class="order-3 lg:order-none bg-surface-raised border border-border-default rounded-lg overflow-hidden">
                    <div class="px-4 py-3 border-b border-border-subtle bg-surface-muted/30">
                        <h2 class="text-xs font-semibold uppercase tracking-wider text-text-secondary">Aksi & Layanan Pasien</h2>
                    </div>

                    <div class="divide-y divide-border-subtle text-xs sm:text-sm">
                        <a href="{{ route('customer.catalog') }}" class="p-3.5 sm:p-4 min-h-[56px] flex items-center justify-between hover:bg-surface-muted/50 transition-colors group focus-visible:outline-none focus-visible:bg-surface-muted">
                            <div class="flex items-center gap-3">
                                <span class="w-9 h-9 rounded-sm bg-surface-muted flex items-center justify-center text-text-secondary group-hover:text-brand-primary transition-colors shrink-0" aria-hidden="true">
                                    <x-ui.icon name="sparkles" size="xs" />
                                </span>
                                <div>
                                    <p class="font-medium text-text-primary">Jelajah Treatment & Skincare</p>
                                    <p class="text-xs text-text-secondary">Katalog perawatan medis dan harga promo</p>
                                </div>
                            </div>
                            <span class="text-text-tertiary group-hover:text-text-primary transition-colors" aria-hidden="true">&rarr;</span>
                        </a>

                        <a href="{{ route('booking') }}" class="p-3.5 sm:p-4 min-h-[56px] flex items-center justify-between hover:bg-surface-muted/50 transition-colors group focus-visible:outline-none focus-visible:bg-surface-muted">
                            <div class="flex items-center gap-3">
                                <span class="w-9 h-9 rounded-sm bg-surface-muted flex items-center justify-center text-text-secondary group-hover:text-brand-primary transition-colors shrink-0" aria-hidden="true">
                                    <x-ui.icon name="calendar" size="xs" />
                                </span>
                                <div>
                                    <p class="font-medium text-text-primary">Reservasi Jadwal Baru</p>
                                    <p class="text-xs text-text-secondary">Pilih tanggal dan jam dokter</p>
                                </div>
                            </div>
                            <span class="text-text-tertiary group-hover:text-text-primary transition-colors" aria-hidden="true">&rarr;</span>
                        </a>

                        <a href="{{ route('customer.bookings') }}" class="p-3.5 sm:p-4 min-h-[56px] flex items-center justify-between hover:bg-surface-muted/50 transition-colors group focus-visible:outline-none focus-visible:bg-surface-muted">
                            <div class="flex items-center gap-3">
                                <span class="w-9 h-9 rounded-sm bg-surface-muted flex items-center justify-center text-text-secondary group-hover:text-brand-primary transition-colors shrink-0" aria-hidden="true">
                                    <x-ui.icon name="clock" size="xs" />
                                </span>
                                <div>
                                    <p class="font-medium text-text-primary">Semua Janji & Riwayat</p>
                                    <p class="text-xs text-text-secondary">Daftar booking aktif dan riwayat kunjungan</p>
                                </div>
                            </div>
                            <span class="text-text-tertiary group-hover:text-text-primary transition-colors" aria-hidden="true">&rarr;</span>
                        </a>

                        @php
                            $waLink = \App\Support\WhatsAppHelper::generalInquiryUrl();
                        @endphp
                        <a href="{{ $waLink }}" target="_blank" rel="noopener noreferrer" class="p-3.5 sm:p-4 min-h-[56px] flex items-center justify-between hover:bg-surface-muted/50 transition-colors group focus-visible:outline-none focus-visible:bg-surface-muted">
                            <div class="flex items-center gap-3">
                                <span class="w-8 h-8 rounded-sm bg-success-subtle flex items-center justify-center text-success" aria-hidden="true">
                                    <x-ui.icon name="whatsapp" size="xs" />
                                </span>
                                <div>
                                    <p class="font-medium text-text-primary">Konsultasi via WhatsApp</p>
                                    <p class="text-xs text-text-secondary">Hubungi tim admin klinik resmi</p>
                                </div>
                            </div>
                            <span class="text-text-tertiary group-hover:text-text-primary transition-colors" aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                </nav>

                {{-- (D) Kartu Referral (B-01 §6: Mengundang Teman & Poin Tambahan) --}}
                @if(isset($customer) && !empty($customer->referralCode))
                    @php
                        $referralShareUrl = \App\Support\WhatsAppHelper::referralShareUrl($customer->referralCode, $customer->fullName ?? $customer->name ?? null);
                        $referralPoints = (int) ($customer->referralPoints ?? ($customer->user?->referral_points_earned ?? 0));
                        $referralNominal = (int) ($customer->referralNominal ?? ($customer->user?->referral_nominal_earned ?? ($referralPoints * \App\Models\Setting::getPointExchangeRate())));
                    @endphp
                    <div class="order-6 lg:order-none p-4 sm:p-5 bg-surface-raised border border-border-default rounded-lg space-y-3 sm:space-y-4"
                         x-data="{
                             copied: false,
                             copyCode() {
                                 navigator.clipboard?.writeText('{{ $customer->referralCode }}');
                                 this.copied = true;
                                 setTimeout(() => { this.copied = false; }, 2000);
                             }
                         }">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0 w-full">
                                <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary block">Undang Teman</span>
                                <h3 class="text-sm font-semibold text-text-primary mt-0.5">Dapat Poin Tambahan</h3>
                                <p class="text-xs text-text-secondary mt-0.5 leading-relaxed">Bagikan kode Anda ke teman. Saat teman selesai perawatan pertama, Anda dapat bonus poin.</p>
                                
                                {{-- Statistik Referral: Teman Terdaftar & Total Nominal Didapatkan --}}
                                <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                                    <div class="p-3 rounded-md bg-surface-muted border border-border-control">
                                        <span class="text-xs font-semibold text-text-secondary block">Teman Terdaftar:</span>
                                        <span class="font-bold text-sm text-brand-primary font-mono tabular-nums mt-0.5 block">
                                            {{ isset($customer->referrals) ? $customer->referrals->count() : 0 }} Orang
                                        </span>
                                    </div>
                                    <div class="p-3 rounded-md bg-accent-subtle/50 border border-border-default">
                                        <span class="text-xs font-semibold text-brand-primary block">Bonus Didapat:</span>
                                        <span class="font-bold text-sm text-brand-primary font-mono tabular-nums mt-0.5 block">
                                            Rp {{ number_format($referralNominal, 0, ',', '.') }}
                                        </span>
                                        <span class="text-xs text-text-secondary font-mono tabular-nums block">
                                            +{{ number_format($referralPoints, 0, ',', '.') }} Poin
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-2.5 pt-2 border-t border-border-subtle">
                            <div class="flex items-center justify-between gap-2 px-3.5 py-1.5 rounded-md bg-surface-muted border border-border-control min-h-[44px]">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="text-xs text-text-secondary shrink-0">Kode:</span>
                                    <span class="font-mono font-bold text-sm text-brand-primary tracking-wider truncate select-all">
                                        {{ $customer->referralCode }}
                                    </span>
                                </div>
                                <button type="button"
                                        @click="copyCode()"
                                        class="inline-flex items-center gap-1.5 px-3 min-h-[40px] text-xs font-semibold text-brand-secondary hover:text-brand-primary hover:bg-surface-raised rounded transition-colors focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-brand-secondary cursor-pointer shrink-0"
                                        :title="copied ? 'Tersalin' : 'Salin Kode'"
                                        aria-label="Salin kode referral">
                                    <span x-show="!copied" class="inline-flex items-center gap-1.5">
                                        <x-ui.icon name="copy" size="xs" />
                                        <span>Salin</span>
                                    </span>
                                    <span x-show="copied" x-cloak class="inline-flex items-center gap-1.5 text-success font-semibold">
                                        <x-ui.icon name="check" size="xs" />
                                        <span>Tersalin</span>
                                    </span>
                                </button>
                            </div>

                            <x-ui.button 
                                variant="whatsapp" 
                                size="md" 
                                :href="$referralShareUrl" 
                                target="_blank" 
                                rel="noopener noreferrer" 
                                iconLeft="whatsapp"
                                class="w-full min-h-[44px] justify-center whitespace-nowrap shadow-none">
                                Bagikan ke WhatsApp
                            </x-ui.button>
                        </div>
                    </div>
                @endif

            </div>
        </div>
    </div>
@endsection
