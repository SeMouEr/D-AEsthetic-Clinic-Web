@extends('components.layouts.public')

@section('title', $treatment['name'] . " – " . \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny"))

@section('content')
@php
    $relatedTreatments = $relatedTreatments ?? [];
    $mainImage = !empty($treatment['images'][0]) ? $treatment['images'][0] : (!empty($treatment['image']) ? $treatment['image'] : asset('images/placeholder/treatment.jpg'));
    $doctorName = \App\Models\Setting::get('doctor_in_charge', 'dr. Ummi Hani');
    $clinicName = $clinicContact['name'] ?? \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny");
    $clinicAddress = $clinicContact['address'] ?? \App\Models\Setting::get('clinic_address', 'Ruko Orchard Park, Batam Centre');
    $whatsappUrl = \App\Support\WhatsAppHelper::treatmentConsultUrl($treatment['name']);
    $bookingUrl = route('booking', ['treatment' => $treatment['slug']]);
    $hasPromo = !empty($treatment['price_original']) && $treatment['price_original'] > $treatment['price'];
    $goldMultiplier = $goldMultiplier ?? \App\Models\Setting::getTierMultiplier('Gold');
    $pointExchangeRate = $pointExchangeRate ?? \App\Models\Setting::getPointExchangeRate();
@endphp

<div class="min-h-screen bg-surface pb-24 md:pb-20">
    {{-- Breadcrumb Navigation --}}
    <div class="border-b border-border-default bg-surface-raised py-3.5 shadow-none">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-public.breadcrumb :items="[
                ['label' => 'Katalog Treatment', 'url' => route('treatments.index')],
                ['label' => $treatment['name']]
            ]" />
        </div>
    </div>

    <main class="mx-auto max-w-7xl px-4 pt-4 sm:px-6 sm:pt-6 lg:px-8 space-y-8">
        {{-- Section 1: Unified Treatment Showcase (Shopee Style Hero Card) --}}
        <div class="rounded-lg border border-border-default bg-surface-raised p-5 sm:p-7 lg:p-8 shadow-none">
            <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-12 lg:gap-10">
                
                {{-- Left: 1:1 Pure Treatment Photo --}}
                <div class="lg:col-span-5">
                    <div class="overflow-hidden rounded-lg border border-border-default bg-surface-raised shadow-none w-full">
                        <div class="relative aspect-square w-full overflow-hidden bg-surface-raised">
                            <img 
                                src="{{ $mainImage }}" 
                                alt="{{ $treatment['name'] }}" 
                                class="h-full w-full object-cover"
                                onerror="this.onerror=null;this.src='{{ asset('images/placeholder/treatment.jpg') }}';"
                             loading="eager" fetchpriority="high" decoding="async" />
                        </div>
                    </div>
                </div>

                {{-- Right: Clinical & Commercial Info Hub --}}
                <div class="lg:col-span-7 space-y-5">
                    {{-- Category, Status & Title --}}
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="rounded-sm border border-border-default bg-surface px-2.5 py-1 text-xs font-semibold text-text-secondary">
                                {{ $treatment['category'] }}
                            </span>
                            @if($hasPromo)
                                <span class="rounded-sm bg-brand-accent/20 border border-brand-accent px-2.5 py-1 text-xs font-bold text-brand-primary">
                                    Diskon Spesial
                                </span>
                            @endif
                            <span class="inline-flex items-center gap-1 rounded-sm bg-success-subtle border border-success/30 px-2.5 py-1 text-xs font-semibold text-success">
                                <x-ui.icon name="check-circle" size="xs" />
                                Konsultasi Dokter Termasuk
                            </span>
                        </div>

                        <h1 class="mt-3 font-display text-2xl sm:text-3xl font-bold leading-tight text-text-primary">
                            {{ $treatment['name'] }}
                        </h1>
                        
                        <p class="mt-2 text-xs sm:text-sm leading-relaxed text-text-secondary font-sans">
                            {{ $treatment['short_description'] ?? 'Layanan perawatan kulit medis terstandarisasi untuk hasil optimal, alami, dan aman.' }}
                        </p>
                    </div>

                    {{-- Shopee-style Highlight Price Banner --}}
                    <div class="rounded-lg border border-border-default bg-surface-muted/60 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-none">
                        <div>
                            <span class="block text-xs font-semibold uppercase tracking-wider text-text-muted">Biaya Layanan Medis</span>
                            <div class="mt-1 flex items-baseline gap-3 flex-wrap">
                                <span class="font-sans text-2xl sm:text-3xl font-bold text-brand-primary tabular-nums tracking-tight">
                                    Rp {{ number_format($treatment['price'], 0, ',', '.') }}
                                </span>
                                @if($hasPromo)
                                    <span class="font-sans text-sm text-text-muted line-through tabular-nums">
                                        Rp {{ number_format($treatment['price_original'], 0, ',', '.') }}
                                    </span>
                                    <span class="rounded-sm bg-danger-subtle text-danger text-xs font-bold px-1.5 py-0.5">
                                        Hemat {{ round((($treatment['price_original'] - $treatment['price']) / $treatment['price_original']) * 100) }}%
                                    </span>
                                @endif
                            </div>
                        </div>

                        @if(($treatment['points'] ?? 0) > 0)
                            @php
                                $goldMul = \App\Models\Setting::getTierMultiplier('Gold');
                                $exchangeRate = \App\Models\Setting::getPointExchangeRate();
                                $maxPts = round($treatment['points'] * $goldMul);
                            @endphp
                            <div class="sm:text-right shrink-0 space-y-1">
                                <span class="inline-flex items-center gap-1.5 rounded-md border border-brand-accent/40 bg-brand-accent/15 px-3 py-1.5 text-xs font-bold text-brand-primary">
                                    <x-ui.icon name="gift" size="xs" />
                                    +{{ $treatment['points'] }} Poin @if($goldMul > 1.0) (Hingga {{ $maxPts }} Poin Member Gold) @endif
                                </span>
                                <span class="block text-xs text-text-muted">Potongan tunai Rp {{ number_format($treatment['points'] * $exchangeRate, 0, ',', '.') }} @if($goldMul > 1.0) s/d Rp {{ number_format($maxPts * $exchangeRate, 0, ',', '.') }} @endif</span>
                            </div>
                        @endif
                    </div>

                    {{-- Shopee-style Treatment Attributes Table --}}
                    <div class="space-y-3 border-y border-border-default py-4 text-xs sm:text-sm">
                        <div class="grid grid-cols-12 gap-2 items-center">
                            <span class="col-span-4 sm:col-span-3 text-text-muted font-medium">Estimasi Durasi</span>
                            <div class="col-span-8 sm:col-span-9 flex items-center gap-2">
                                <span class="rounded-md border border-brand-primary/40 bg-surface-raised px-3 py-1 font-semibold text-brand-primary shadow-none">
                                    {{ $treatment['duration'] }}
                                </span>
                            </div>
                        </div>

                        <div class="grid grid-cols-12 gap-2 items-center">
                            <span class="col-span-4 sm:col-span-3 text-text-muted font-medium">Tenaga Medis</span>
                            <div class="col-span-8 sm:col-span-9 text-text-secondary">
                                <span class="font-medium text-text-primary">{{ $doctorName }}</span> & Paramedis Bersertifikat
                            </div>
                        </div>

                        <div class="grid grid-cols-12 gap-2 items-center">
                            <span class="col-span-4 sm:col-span-3 text-text-muted font-medium">Sesi Konsultasi</span>
                            <div class="col-span-8 sm:col-span-9 text-text-secondary flex items-center gap-1.5">
                                <x-ui.icon name="check" size="xs" class="text-brand-primary" />
                                <span>Pemeriksaan kulit & analisis medis sebelum prosedur</span>
                            </div>
                        </div>
                    </div>

                    {{-- Action Buttons --}}
                    <div class="flex flex-col sm:flex-row items-center gap-3 pt-1">
                        <x-ui.button
                            variant="accent"
                            size="lg"
                            href="{{ $bookingUrl }}"
                            iconLeft="calendar"
                            class="w-full sm:flex-1 justify-center text-sm font-bold py-3 text-brand-primary bg-brand-accent hover:bg-brand-accent/90 shadow-none"
                        >
                            Reservasi Jadwal Sekarang
                        </x-ui.button>

                        <x-ui.button
                            variant="whatsapp"
                            size="lg"
                            href="{{ $whatsappUrl }}"
                            target="_blank"
                            rel="noopener"
                            iconLeft="whatsapp"
                            class="w-full sm:w-auto justify-center text-xs font-semibold py-3"
                        >
                            Konsultasi WhatsApp
                        </x-ui.button>
                    </div>

                    {{-- Shopee Guarantee Style Clinic Trust Strip --}}
                    <div class="grid grid-cols-3 gap-2 pt-3 border-t border-border-default text-xs text-text-muted">
                        <div class="flex items-center gap-1.5">
                            <x-ui.icon name="shield-check" size="xs" class="text-brand-primary shrink-0" />
                            <span>Instrumen Steril Medis</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <x-ui.icon name="user-check" size="xs" class="text-brand-primary shrink-0" />
                            <span>Dokter Bersertifikat</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <x-ui.icon name="map-pin" size="xs" class="text-brand-primary shrink-0" />
                            <span>Klinik Batam Centre</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Section 2: Detailed Clinical Specifications & Procedures (Full Width Card Below) --}}
        <div class="rounded-lg border border-border-default bg-surface-raised p-6 sm:p-8 space-y-8 shadow-none">
            {{-- Clinical Description --}}
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-brand-primary">Deskripsi Klinis</span>
                <h2 class="mt-1 font-sans text-xl sm:text-2xl font-bold text-text-primary tracking-tight">
                    Tentang {{ $treatment['name'] }}
                </h2>
                <div class="mt-4 text-sm sm:text-base leading-relaxed text-text-secondary whitespace-pre-line space-y-3 font-sans max-w-4xl">
                    {{ $treatment['details'] ?? $treatment['description'] ?? $treatment['short_description'] ?? 'Layanan perawatan medis profesional yang dirancang khusus untuk mengoptimalkan kesehatan dan estetika kulit Anda dengan standar keselamatan tinggi.' }}
                </div>
            </div>

            {{-- Clinical Benefits --}}
            @if(!empty($treatment['benefits']) && count($treatment['benefits']) > 0)
                <div class="border-t border-border-default pt-6">
                    <h3 class="font-sans text-base sm:text-lg font-bold text-text-primary mb-4">
                        Manfaat & Hasil Perawatan
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach($treatment['benefits'] as $benefit)
                            <div class="flex items-start gap-3 rounded-lg border border-border-default bg-surface p-4 text-xs sm:text-sm text-text-primary shadow-none">
                                <div class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-sm bg-brand-primary text-white">
                                    <x-ui.icon name="check" size="xs" />
                                </div>
                                <span class="leading-relaxed font-medium">{{ $benefit }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Clinical Specification Table --}}
            <div class="border-t border-border-default pt-6">
                <h3 class="font-sans text-base sm:text-lg font-bold text-text-primary mb-4">
                    Informasi Klinis & Pemulihan
                </h3>
                <div class="overflow-hidden rounded-lg border border-border-default bg-surface-raised shadow-none">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <tbody class="divide-y divide-border-default">
                            <tr class="bg-surface/50">
                                <th scope="row" class="w-1/3 py-3.5 px-4 font-semibold text-text-primary">Indikasi / Cocok Untuk</th>
                                <td class="py-3.5 px-4 text-text-secondary">{{ $treatment['suitable_for'] ?? 'Semua jenis kulit' }}</td>
                            </tr>
                            <tr class="bg-surface-raised">
                                <th scope="row" class="py-3.5 px-4 font-semibold text-text-primary">Masa Pemulihan (Downtime)</th>
                                <td class="py-3.5 px-4 text-text-secondary">{{ $treatment['downtime'] ?? 'Minimal / Bisa langsung beraktivitas' }}</td>
                            </tr>
                            <tr class="bg-surface/50">
                                <th scope="row" class="py-3.5 px-4 font-semibold text-text-primary">Durasi Tindakan</th>
                                <td class="py-3.5 px-4 text-text-secondary">{{ $treatment['duration'] }}</td>
                            </tr>
                            <tr class="bg-surface-raised">
                                <th scope="row" class="py-3.5 px-4 font-semibold text-text-primary">Anjuran Frekuensi</th>
                                <td class="py-3.5 px-4 text-text-secondary">{{ $treatment['frequency'] ?? 'Sesuai rekomendasi dokter saat konsultasi' }}</td>
                            </tr>
                            @if(($treatment['points'] ?? 0) > 0)
                                <tr class="bg-surface/50">
                                    <th scope="row" class="py-3.5 px-4 font-semibold text-text-primary">Poin Loyalty Member</th>
                                    <td class="py-3.5 px-4 font-bold text-brand-primary tabular-nums">+{{ $treatment['points'] }} Poin</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Procedure Steps & Standards --}}
            <div class="border-t border-border-default pt-6">
                <div>
                    <span class="text-xs font-semibold uppercase tracking-wider text-brand-primary">Alur Pelayanan</span>
                    <h3 class="mt-1 font-sans text-base sm:text-lg font-bold text-text-primary mb-4">
                        Tahapan Prosedur di Klinik
                    </h3>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="rounded-lg border border-border-default bg-surface p-4 text-xs sm:text-sm text-text-secondary shadow-none">
                        <span class="flex h-7 w-7 items-center justify-center rounded-sm bg-brand-primary text-xs font-bold text-white tabular-nums mb-3 font-mono">01</span>
                        <strong class="text-text-primary block font-semibold text-sm mb-1 font-sans">Konsultasi & Evaluasi Kulit</strong>
                        <span class="leading-relaxed font-sans">Pemeriksaan kondisi kulit mendalam oleh dokter sebelum tindakan untuk memastikan keamanan.</span>
                    </div>
                    <div class="rounded-lg border border-border-default bg-surface p-4 text-xs sm:text-sm text-text-secondary shadow-none">
                        <span class="flex h-7 w-7 items-center justify-center rounded-sm bg-brand-primary text-xs font-bold text-white tabular-nums mb-3 font-mono">02</span>
                        <strong class="text-text-primary block font-semibold text-sm mb-1 font-sans">Tindakan Steril & Presisi</strong>
                        <span class="leading-relaxed font-sans">Prosedur dilakukan dalam ruangan medis higienis menggunakan instrumen medis berlisensi resmi Kemenkes.</span>
                    </div>
                    <div class="rounded-lg border border-border-default bg-surface p-4 text-xs sm:text-sm text-text-secondary shadow-none">
                        <span class="flex h-7 w-7 items-center justify-center rounded-sm bg-brand-primary text-xs font-bold text-white tabular-nums mb-3 font-mono">03</span>
                        <strong class="text-text-primary block font-semibold text-sm mb-1 font-sans">Aftercare & Edukasi Kulit</strong>
                        <span class="leading-relaxed font-sans">Penjelasan instruksi pasca tindakan dan panduan perawatan lanjutan di rumah untuk hasil maksimal.</span>
                    </div>
                </div>
            </div>

            {{-- Clinic Credentials / Guarantees --}}
            <div class="border-t border-border-default pt-6">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs text-text-secondary">
                    <div class="rounded-lg border border-border-default bg-surface p-4 shadow-none">
                        <span class="font-bold text-text-primary block text-sm font-sans">Bahan & Serum Medis</span>
                        <span class="text-xs text-text-muted mt-1 block font-sans">Resmi terdaftar BPOM & teruji klinis</span>
                    </div>
                    <div class="rounded-lg border border-border-default bg-surface p-4 shadow-none">
                        <span class="font-bold text-text-primary block text-sm font-sans">Dokter Penanggung Jawab</span>
                        <span class="text-xs text-text-muted mt-1 block font-sans">{{ $doctorName }} & Tim Medis</span>
                    </div>
                    <div class="rounded-lg border border-border-default bg-surface p-4 shadow-none">
                        <span class="font-bold text-text-primary block text-sm font-sans">Lokasi Klinik</span>
                        <span class="text-xs text-text-muted mt-1 block font-sans">{{ $clinicAddress }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Section: Related Treatments (1:1 Ratio, Clean White Cards) --}}
        @if(count($relatedTreatments) > 0)
            <section class="mt-16 border-t border-border-default pt-12">
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <span class="text-xs font-semibold uppercase tracking-wider text-brand-primary">Rekomendasi Terkait</span>
                        <h2 class="mt-1 font-sans text-lg sm:text-xl font-bold text-text-primary">Perawatan Lain yang Relevan</h2>
                    </div>
                    <a href="{{ route('treatments.index') }}" class="text-xs font-semibold text-brand-primary hover:underline font-sans">
                        Lihat Semua Treatment &rarr;
                    </a>
                </div>

                <div class="grid grid-cols-2 gap-4 sm:gap-6 md:grid-cols-3 lg:grid-cols-4">
                    @foreach($relatedTreatments as $related)
                        @php
                            $relImg = !empty($related['images'][0]) ? $related['images'][0] : (!empty($related['image']) ? $related['image'] : asset('images/placeholder/treatment.jpg'));
                            $relHasPromo = !empty($related['price_original']) && $related['price_original'] > $related['price'];
                        @endphp
                        <article class="flex flex-col justify-between overflow-hidden rounded-lg border border-border-default bg-surface-raised shadow-none hover:border-brand-primary transition-all group">
                            <div>
                                <a href="{{ route('treatments.show', $related['slug']) }}" class="block relative aspect-square w-full overflow-hidden bg-surface-raised border-b border-border-subtle">
                                    <img 
                                        src="{{ $relImg }}" 
                                        alt="{{ $related['name'] }}" 
                                        class="h-full w-full object-cover transition-transform duration-300"
                                        loading="lazy"
                                        onerror="this.onerror=null;this.src='{{ asset('images/placeholder/treatment.jpg') }}';" decoding="async" />
                                    <div class="absolute top-2 left-2 flex items-center gap-1 flex-wrap max-w-[85%]">
                                        <span class="rounded-sm bg-brand-primary/85 px-2 py-0.5 text-xs font-semibold text-white uppercase shadow-none">
                                            {{ $related['category'] }}
                                        </span>
                                        @if($relHasPromo)
                                            <span class="rounded-sm bg-brand-accent px-2 py-0.5 text-xs font-bold text-brand-primary shadow-none">
                                                Promo
                                            </span>
                                        @endif
                                    </div>

                                    <div class="absolute bottom-2 left-2 right-2 flex items-center justify-between text-white text-xs">
                                        @if(!empty($related['duration']))
                                            <span class="flex items-center gap-1 rounded-sm bg-surface-inverse/85 px-2 py-0.5 font-medium">
                                                <x-ui.icon name="clock" size="xs" />
                                                <span>{{ $related['duration'] }}</span>
                                            </span>
                                        @endif
                                        @if(!empty($related['points']) && $related['points'] > 0)
                                            <span 
                                                class="rounded-sm bg-surface-raised text-brand-primary px-1.5 py-0.5 font-mono font-bold shadow-none flex items-center gap-1 ml-auto"
                                                title="Poin reward: {{ $related['points'] }} Poin. Hingga {{ round($related['points'] * $goldMultiplier) }} Poin untuk Member Gold"
                                            >
                                                <span>+{{ $related['points'] }} Poin</span>
                                                @if($goldMultiplier > 1.0)
                                                    <span class="text-xs font-sans font-semibold text-brand-secondary hidden sm:inline">
                                                        (Hingga {{ rtrim(rtrim(number_format((float) $goldMultiplier, 1, '.', ''), '0'), '.') }}x)
                                                    </span>
                                                @endif
                                            </span>
                                        @endif
                                    </div>
                                </a>

                                <div class="p-3.5 sm:p-4 space-y-1">
                                    <a href="{{ route('treatments.show', $related['slug']) }}" class="block group">
                                        <h3 class="font-sans text-xs sm:text-sm font-bold text-text-primary leading-snug line-clamp-2 group-hover:text-brand-secondary transition-colors">
                                            {{ $related['name'] }}
                                        </h3>
                                    </a>
                                    <p class="line-clamp-2 text-xs text-text-muted leading-relaxed font-sans">
                                        {{ $related['short_description'] ?? 'Perawatan medis teruji klinis rekomendasi dr. Eny.' }}
                                    </p>
                                </div>
                            </div>

                            <div class="p-3.5 sm:p-4 pt-0">
                                <div class="pt-3 border-t border-border-subtle flex flex-col gap-2.5">
                                    <div class="flex items-baseline justify-between gap-2 flex-wrap">
                                        <div class="flex items-baseline gap-2 flex-wrap">
                                            <span class="text-sm font-bold font-mono text-brand-primary tabular-nums">
                                                Rp {{ number_format($related['price'], 0, ',', '.') }}
                                            </span>
                                            @if($relHasPromo)
                                                <span class="text-xs font-mono text-text-tertiary line-through tabular-nums">
                                                    Rp {{ number_format($related['price_original'], 0, ',', '.') }}
                                                </span>
                                            @endif
                                        </div>
                                        @if(!empty($related['points']) && $related['points'] > 0)
                                            <span class="text-xs font-mono text-text-tertiary" title="Dapatkan {{ $related['points'] }} poin (setara potongan Rp {{ number_format($related['points'] * $pointExchangeRate, 0, ',', '.') }})">
                                                <span class="text-status-success font-semibold">+{{ $related['points'] }} Poin</span>
                                            </span>
                                        @endif
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <a 
                                            href="{{ route('treatments.show', $related['slug']) }}" 
                                            class="flex-1 min-h-[44px] flex items-center justify-center rounded-md border border-border-control bg-transparent text-center text-xs sm:text-sm font-medium text-text-primary hover:bg-surface-muted transition-colors touch-manipulation px-2 cursor-pointer"
                                        >
                                            Detail
                                        </a>
                                        <a 
                                            href="{{ route('booking', ['treatment' => $related['slug']]) }}" 
                                            class="flex-1 min-h-[44px] flex items-center justify-center rounded-md bg-brand-primary text-center text-xs sm:text-sm font-medium text-text-inverse hover:bg-brand-primary-hover transition-colors touch-manipulation px-2 cursor-pointer"
                                        >
                                            Reservasi
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </main>

    {{-- Mobile Sticky Bottom Action Bar --}}
    <div class="fixed bottom-0 inset-x-0 z-40 border-t border-border-default bg-surface-raised px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom,0px))] md:hidden shadow-none">
        <div class="mx-auto flex max-w-lg items-center justify-between gap-3">
            <div>
                <span class="block text-xs uppercase font-semibold text-text-muted">Biaya Layanan</span>
                <span class="font-mono text-base font-bold text-brand-primary tabular-nums">
                    Rp {{ number_format($treatment['price'], 0, ',', '.') }}
                </span>
            </div>
            <div class="flex items-center gap-2">
                <a
                    href="{{ $whatsappUrl }}"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-md border border-border-default bg-surface-raised text-success hover:bg-surface touch-manipulation cursor-pointer shadow-none"
                    aria-label="Konsultasi WhatsApp"
                >
                    <x-ui.icon name="whatsapp" size="sm" />
                </a>
                <x-ui.button
                    variant="accent"
                    size="md"
                    href="{{ $bookingUrl }}"
                    class="min-h-[44px] font-bold text-sm px-4 py-2.5 text-brand-primary bg-brand-accent hover:bg-brand-accent/90 touch-manipulation cursor-pointer shadow-none"
                >
                    Reservasi Jadwal
                </x-ui.button>
            </div>
        </div>
    </div>
</div>
@endsection
