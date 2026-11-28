@extends('components.layouts.public')

@section('title', $event->title . " – " . \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny"))

@section('content')
@php
    $whatsappNumber = \App\Support\WhatsAppHelper::clinicWhatsApp();
    $clinicName = $clinicContact['name'] ?? \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny");
@endphp

<div class="min-h-screen bg-surface-muted pb-20">
    <div class="border-b border-border-default bg-surface py-3">
        <div class="mx-auto max-w-4xl px-4 sm:px-6">
            <x-public.breadcrumb :items="[
                ['label' => 'Promo & Pengumuman', 'url' => route('events.index')],
                ['label' => $event->title]
            ]" />
        </div>
    </div>

    <main class="mx-auto max-w-4xl px-4 sm:px-6 pt-8 sm:pt-10">
        <article class="overflow-hidden rounded-lg border border-border-default bg-surface-raised shadow-none">
            {{-- Image Banner (Real 16:9 Landscape Scale Without Cropping) --}}
            <div class="relative aspect-16/9 w-full overflow-hidden bg-brand-primary">
                <img 
                    src="{{ $event->image ?: asset('images/placeholder/promo.jpg') }}" 
                    alt="{{ $event->title }}" 
                    class="h-full w-full object-cover object-center"
                    onerror="this.onerror=null;this.src='{{ asset('images/placeholder/promo.jpg') }}'" loading="lazy" decoding="async"
                >
                @if($event->isFinished())
                    <div class="absolute top-4 left-4">
                        <span class="rounded-sm bg-brand-primary/85 px-2.5 py-1 text-xs font-semibold text-white">
                            Promo Berakhir
                        </span>
                    </div>
                @else
                    <span class="sr-only">Promo Aktif</span>
                @endif
            </div>

            <div class="p-6 sm:p-8 space-y-6">
                {{-- Validity Badge & Quick Info --}}
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="inline-flex items-center gap-2 rounded-md bg-surface-muted border border-border-default px-3 py-1.5 text-xs font-semibold text-text-primary">
                        <x-ui.icon name="calendar" size="xs" class="text-brand-secondary shrink-0" />
                        <span>
                            Periode: <strong>{{ $event->event_start->translatedFormat('d F Y') }}</strong>
                            @if($event->event_end)
                                s.d. <strong>{{ $event->event_end->translatedFormat('d F Y') }}</strong>
                            @else
                                (Penawaran Terbatas)
                            @endif
                        </span>
                    </div>
                    <a href="{{ route('events.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-brand-primary hover:underline">
                        <span>&larr; Kembali ke Semua Promo</span>
                    </a>
                </div>

                <div>
                    <h1 class="font-display text-2xl sm:text-3xl font-bold text-text-primary leading-tight">
                        {{ $event->title }}
                    </h1>

                    @if($event->description)
                        <div class="mt-4 text-sm sm:text-base leading-relaxed text-text-secondary whitespace-pre-line space-y-3 font-sans">
                            {!! nl2br(e($event->description)) !!}
                        </div>
                    @endif

                    {{-- Quick Action CTA Buttons --}}
                    @php
                        $promoWaMsg = "Halo Admin {$clinicName}, saya tertarik dengan penawaran promo: {$event->title}. Apakah penawarannya masih berlaku?";
                        $promoWaUrl = \App\Support\WhatsAppHelper::makeUrl($whatsappNumber, $promoWaMsg);
                    @endphp
                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <x-ui.button 
                            variant="accent" 
                            size="md"
                            href="{{ route('booking') }}"
                            class="font-bold text-brand-primary min-h-[44px] px-5 py-2.5"
                        >
                            <span>Reservasi Jadwal Promo</span>
                            <x-ui.icon name="arrow-right" size="sm" />
                        </x-ui.button>
                        <x-ui.button 
                            variant="whatsapp" 
                            size="md"
                            href="{{ $promoWaUrl }}"
                            target="_blank"
                            rel="noopener"
                            iconLeft="whatsapp"
                            class="font-semibold min-h-[44px] px-4 py-2.5"
                        >
                            Tanya Promo via WA
                        </x-ui.button>
                    </div>
                </div>

                {{-- Rules / Terms --}}
                @if (filled($event->rules))
                    <section class="rounded-lg border border-border-default bg-surface p-5 space-y-3">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-text-primary flex items-center gap-2">
                            <x-ui.icon name="file-text" size="xs" class="text-text-primary" />
                            <span>Syarat & Ketentuan Penawaran</span>
                        </h2>
                        <ol class="list-decimal space-y-1.5 pl-5 text-xs sm:text-sm leading-relaxed text-text-secondary">
                            @foreach (preg_split('/\r\n|\r|\n/', $event->rules) ?: [] as $rule)
                                @if (filled(trim($rule)))
                                    <li>{{ trim($rule) }}</li>
                                @endif
                            @endforeach
                        </ol>
                    </section>
                @endif

                {{-- General Catalog CTA --}}
                <div class="pt-6 border-t border-border-default flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h3 class="text-sm font-bold text-text-primary">Jelajahi Seluruh Perawatan Klinik</h3>
                        <p class="text-xs text-text-secondary mt-0.5">Lihat daftar lengkap treatment estetika medis dan produk perawatan kulit resmi klinik dr. Eny.</p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <x-ui.button 
                            variant="secondary" 
                            size="sm"
                            href="{{ route('treatments.index') }}" 
                        >
                            Katalog Treatment &rarr;
                        </x-ui.button>
                        <x-ui.button 
                            variant="ghost" 
                            size="sm"
                            href="{{ route('products.index') }}" 
                        >
                            Katalog Skincare &rarr;
                        </x-ui.button>
                    </div>
                </div>
            </div>
        </article>
    </main>
</div>
@endsection
