@extends('components.layouts.public')

@section('title', "Tentang " . \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny") . " – Profil & Standar Medis")

@section('content')
@php
    $clinicName = $clinicContact['name'] ?? \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny");
    $clinicAddress = $clinicContact['address'] ?? \App\Models\Setting::get('clinic_address', 'Ruko Orchard Park, Batam Centre');
    $instagram = $clinicLinks['instagram'] ?? \App\Models\Setting::get('clinic_instagram');
    $tiktok = $clinicLinks['tiktok'] ?? \App\Models\Setting::get('clinic_tiktok');
    $facebook = $clinicLinks['facebook'] ?? \App\Models\Setting::get('clinic_facebook');
    $mapsUrl = $clinicLinks['google_maps'] ?? \App\Models\Setting::get('maps_url');
    $embedUrl = $clinicContact['google_maps_embed'] ?? (string) \App\Models\Setting::get('google_maps_embed_url');
    $generalWaUrl = \App\Support\WhatsAppHelper::generalInquiryUrl();
    $doctorImage = !empty($about['doctor']['image']) ? $about['doctor']['image'] : asset('images/team/dr-eny.jpg');
@endphp

<div class="min-h-screen bg-surface pb-20">
    {{-- Page Header (Editorial) --}}
    <section class="border-b border-border-subtle bg-surface-raised py-10 sm:py-14">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-public.breadcrumb :items="[['label' => 'Tentang Kami']]" />
            <div class="mt-4 max-w-3xl space-y-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary block">
                    {{ $aboutContent['badge'] ?? 'Klinik Kecantikan Medis Berizin Resmi' }}
                </span>
                <h1 class="font-display text-3xl sm:text-4xl lg:text-5xl font-bold text-brand-primary tracking-tight">
                    {{ $aboutContent['title'] ?? "Mengenal {$clinicName}" }}
                </h1>
                <p class="text-xs sm:text-sm text-text-secondary leading-relaxed max-w-2xl font-sans">
                    {{ $aboutContent['description'] ?? 'Klinik kecantikan medis terpercaya yang menggabungkan keahlian dokter berlisensi, teknologi higienis terstandarisasi, dan pelayanan yang mengutamakan keamanan serta kenyamanan pasien.' }}
                </p>
            </div>
        </div>
    </section>

    <main class="mx-auto max-w-7xl px-4 pt-10 sm:pt-14 space-y-14 sm:space-y-16 lg:px-8">
        
        {{-- Section 1: Doctor Profile (Editorial Split 5/7) --}}
        <section class="rounded-lg border border-border-default bg-surface-raised p-6 sm:p-10">
            <div class="grid grid-cols-1 items-center gap-8 lg:grid-cols-12 lg:gap-12">
                {{-- Doctor Photo Showcase --}}
                <div class="lg:col-span-5">
                    <div class="overflow-hidden rounded-md border border-border-default bg-surface-muted aspect-4/5 w-full max-w-md mx-auto">
                        <img 
                            src="{{ $doctorImage }}" 
                            alt="{{ $about['doctor']['name'] }}" 
                            class="h-full w-full object-cover"
                            onerror="this.onerror=null;this.src='{{ asset('images/team/dr-eny.jpg') }}';"
                         loading="lazy" decoding="async" />
                    </div>
                </div>

                {{-- Doctor Bio & Credentials --}}
                <div class="space-y-5 lg:col-span-7">
                    <div>
                        <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary">
                            {{ $aboutContent['doctorEyebrow'] ?? 'Dokter Penanggung Jawab & Tim Medis' }}
                        </span>
                        @if(!empty($aboutContent['doctorHeading']))
                            <h2 class="mt-1 font-sans text-xl sm:text-2xl font-bold text-text-primary leading-tight">
                                {{ $aboutContent['doctorHeading'] }}
                            </h2>
                        @endif
                        <h3 class="mt-2 font-sans text-2xl sm:text-3xl font-bold text-text-primary leading-tight">
                            {{ $about['doctor']['name'] }}
                        </h3>
                        <p class="text-xs sm:text-sm font-medium text-text-primary mt-1">
                            {{ $about['doctor']['title'] }}
                        </p>
                    </div>

                    <div class="text-xs sm:text-sm text-text-secondary leading-relaxed space-y-3 font-sans">
                        <p>{{ $about['doctor']['bio'] }}</p>
                    </div>

                    @if(!empty($about['doctor']['credentials']))
                        <div class="border-t border-border-default pt-4 space-y-2.5">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-text-secondary">
                                {{ $aboutContent['credentialsHeading'] ?? 'Kualifikasi & Kompetensi Medis' }}
                            </h3>
                            <ul class="space-y-2 text-xs sm:text-sm text-text-secondary">
                                @foreach($about['doctor']['credentials'] as $credential)
                                    <li class="flex items-start gap-2.5">
                                        <x-ui.icon name="check" size="xs" class="text-text-primary mt-0.5 shrink-0" />
                                        <span>{{ $credential }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="pt-2 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                        <x-ui.button 
                            variant="accent" 
                            size="md" 
                            href="{{ route('booking') }}" 
                            iconRight="arrow-right"
                            class="w-full sm:w-auto min-h-[44px] font-bold text-text-primary bg-brand-accent hover:bg-brand-accent touch-manipulation cursor-pointer"
                        >
                            {{ str_replace('{doctor}', $about['doctor']['name'], $aboutContent['doctorCta'] ?? 'Jadwalkan Konsultasi') }}
                        </x-ui.button>
                        <x-ui.button 
                            variant="whatsapp" 
                            size="md" 
                            href="{{ $generalWaUrl }}" 
                            target="_blank" 
                            rel="noopener"
                            iconLeft="whatsapp"
                            class="w-full sm:w-auto min-h-[44px] touch-manipulation cursor-pointer"
                        >
                            Tanya via WhatsApp
                        </x-ui.button>
                    </div>
                </div>
            </div>
        </section>

        {{-- Section 2: Beauty Therapists & Paramedic Team --}}
        <section class="space-y-6">
            <div class="text-center max-w-2xl mx-auto">
                <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary">
                    {{ $aboutContent['beauticianEyebrow'] ?? 'Tim Pelaksana' }}
                </span>
                <h2 class="mt-1 font-sans text-xl sm:text-2xl font-bold text-text-primary">
                    {{ $aboutContent['beauticianTitle'] ?? 'Beautician & Terapis Bersertifikasi' }}
                </h2>
                <p class="mt-2 text-xs sm:text-sm text-text-secondary font-sans">
                    {{ $aboutContent['beauticianDescription'] ?? 'Didukung oleh beautician profesional yang berdedikasi menjaga kenyamanan, sterilitas, dan kualitas setiap sesi perawatan Anda.' }}
                </p>
            </div>

            @if($beauticians->isNotEmpty())
                <div class="grid grid-cols-2 gap-4 sm:gap-6 md:grid-cols-3 lg:grid-cols-4">
                    @foreach($beauticians as $beautician)
                        <article class="overflow-hidden rounded-lg border border-border-default bg-surface-raised flex flex-col justify-between">
                            <div>
                                <div class="aspect-3/4 w-full overflow-hidden bg-surface-muted">
                                    <img 
                                        src="{{ $beautician->photo_url ?: asset('images/placeholder/doctor.jpg') }}" 
                                        alt="{{ $beautician->name }}" 
                                        class="h-full w-full object-cover" 
                                        loading="lazy"
                                        decoding="async"
                                        onerror="this.onerror=null;this.src='{{ asset('images/placeholder/doctor.jpg') }}';"
                                    >
                                </div>
                                <div class="p-3 sm:p-4">
                                    <h3 class="font-sans text-xs sm:text-sm font-semibold text-text-primary line-clamp-1">
                                        {{ $beautician->name }}
                                    </h3>
                                    <p class="text-xs font-medium text-text-primary mt-0.5">{{ $beautician->role }}</p>
                                    @if($beautician->bio)
                                        <p class="hidden sm:block text-xs text-text-muted mt-1.5 line-clamp-2 leading-relaxed font-sans">
                                            {{ $beautician->bio }}
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="text-center py-8 rounded-lg border border-border-default bg-surface-raised p-6">
                    <p class="text-xs sm:text-sm text-text-muted font-sans">
                        {{ $aboutContent['emptyBeautician'] ?? 'Profil beautician segera hadir kembali.' }}
                    </p>
                </div>
            @endif
        </section>

        {{-- Section 3: Vision & Mission (Lined Panels) --}}
        <section class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="rounded-lg border border-border-default bg-surface-raised p-6 sm:p-8 space-y-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-sm bg-surface-muted border border-border-default text-text-primary">
                        <x-ui.icon name="award" size="xs" />
                    </span>
                    <h3 class="font-sans text-lg sm:text-xl font-bold text-text-primary">
                        {{ $aboutContent['visionTitle'] ?? 'Visi Pelayanan' }}
                    </h3>
                </div>
                <div class="text-xs sm:text-sm text-text-secondary leading-relaxed font-sans pt-1">
                    @if(count($about['vision']) > 1)
                        <ul class="space-y-2 list-disc pl-5">
                            @foreach($about['vision'] as $point)
                                <li>{{ $point }}</li>
                            @endforeach
                        </ul>
                    @else
                        <p>{{ $about['vision'][0] ?? 'Menjadi klinik estetika medis terpercaya dengan hasil perawatan yang aman dan terukur.' }}</p>
                    @endif
                </div>
            </div>

            <div class="rounded-lg border border-border-default bg-surface-raised p-6 sm:p-8 space-y-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-sm bg-surface-muted border border-border-default text-text-primary">
                        <x-ui.icon name="shield-check" size="xs" />
                    </span>
                    <h3 class="font-sans text-lg sm:text-xl font-bold text-text-primary">
                        {{ $aboutContent['missionTitle'] ?? 'Misi & Prinsip Kerja' }}
                    </h3>
                </div>
                <ol class="list-decimal space-y-2 pl-5 text-xs sm:text-sm text-text-secondary leading-relaxed font-sans pt-1">
                    @foreach($about['mission'] as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ol>
            </div>
        </section>

        {{-- Section 4: Facilities Tour --}}
        @if(!empty($about['facilities']) && count($about['facilities']) > 0)
            <section class="space-y-6">
                <div class="text-center max-w-xl mx-auto">
                    <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary">Kenyamanan & Keamanan</span>
                    <h2 class="mt-1 font-sans text-xl sm:text-2xl font-bold text-text-primary">
                        {{ $aboutContent['facilitiesTitle'] ?? 'Fasilitas & Suasana Klinik' }}
                    </h2>
                    <p class="text-xs sm:text-sm text-text-secondary mt-1 font-sans">
                        {{ $aboutContent['facilitiesDescription'] ?? 'Ruang tindakan steril dan area konsultasi yang dirancang nyaman untuk setiap kunjungan Anda.' }}
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($about['facilities'] as $facility)
                        <div class="overflow-hidden rounded-lg border border-border-default bg-surface-raised">
                            <div class="aspect-16/10 w-full overflow-hidden bg-surface-muted">
                                <img src="{{ $facility['image'] }}" alt="{{ $facility['title'] }}" class="w-full h-full object-cover" loading="lazy" decoding="async">
                            </div>
                            <div class="p-5 space-y-1.5">
                                <h3 class="font-sans text-sm sm:text-base font-bold text-text-primary">{{ $facility['title'] }}</h3>
                                <p class="text-xs text-text-secondary leading-relaxed font-sans">{{ $facility['desc'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Section 5: Location, Schedule & Socials --}}
        <section class="rounded-lg border border-border-default bg-surface-raised p-6 sm:p-10">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <div class="lg:col-span-6 space-y-5">
                    <div>
                        <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary">
                            {{ $aboutContent['locationEyebrow'] ?? 'Lokasi & Kunjungan' }}
                        </span>
                        <h2 class="mt-1 font-sans text-xl sm:text-2xl font-bold text-text-primary">
                            {{ $aboutContent['locationTitle'] ?? $clinicAddress }}
                        </h2>
                        <p class="text-xs sm:text-sm text-text-secondary mt-2 leading-relaxed font-sans">
                            {{ $aboutContent['locationDescription'] ?? 'Klinik kami berlokasi di area strategis Batam Centre dengan parkir luas dan akses yang nyaman.' }}
                        </p>
                    </div>

                    {{-- Social Media Links --}}
                    @php
                        $hasSocial = !empty($clinicLinks['instagram'] ?? null) || !empty($clinicLinks['tiktok'] ?? null) || !empty($clinicLinks['facebook'] ?? null) || !empty($clinicLinks['youtube'] ?? null);
                    @endphp
                    @if($hasSocial)
                        <div class="space-y-2 border-t border-border-default pt-4">
                            <span class="text-xs font-bold uppercase tracking-wider text-text-muted">{{ $aboutContent['socialLabel'] ?? 'Kanal Informasi Resmi' }}</span>
                            <x-public.social-links variant="badges" size="xs" />
                        </div>
                    @endif

                    <div class="pt-2 flex flex-wrap gap-3">
                        <x-ui.button variant="primary" size="md" href="{{ route('booking') }}" iconRight="arrow-right">
                            {{ $aboutContent['reservationCta'] ?? 'Reservasi Sekarang' }}
                        </x-ui.button>
                        <x-ui.button variant="whatsapp" size="md" href="{{ $generalWaUrl }}" target="_blank" rel="noopener" iconLeft="whatsapp">
                            {{ $aboutContent['whatsappCta'] ?? 'Tanya via WhatsApp' }}
                        </x-ui.button>
                    </div>
                </div>

                {{-- Map Embed --}}
                <div class="lg:col-span-6 relative aspect-16/10 lg:aspect-auto lg:h-80 w-full overflow-hidden rounded-md border border-border-default bg-surface-muted">
                    <iframe
                        title="Peta Lokasi {{ $clinicName }}"
                        src="{{ $embedUrl }}"
                        class="w-full h-full border-0"
                        allowfullscreen=""
                        loading="lazy"
                    ></iframe>
                    <div class="absolute bottom-3 right-3">
                        <a href="{{ $mapsUrl }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-text-primary bg-surface shadow-none rounded-md border border-border-default hover:bg-surface-muted transition">
                            <span>Buka Google Maps</span>
                            <x-ui.icon name="external-link" size="xs" />
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </main>
</div>
@endsection
