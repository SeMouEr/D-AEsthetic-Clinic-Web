@extends('components.layouts.public')

@section('title', "Promo & Pengumuman – " . \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny"))

@section('content')
<div class="min-h-screen bg-surface pb-20">
    {{-- Page Header (Editorial) --}}
    <section class="border-b border-border-subtle bg-surface-raised py-10 sm:py-14">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-public.breadcrumb :items="[['label' => 'Promo & Pengumuman']]" />
            <div class="mt-4 max-w-3xl space-y-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary block">Penawaran Spesial & Informasi Klinik</span>
                <h1 class="font-display text-3xl sm:text-4xl lg:text-5xl font-bold text-brand-primary tracking-tight">
                    Promo & Pengumuman Resmi
                </h1>
                <p class="text-xs sm:text-sm text-text-secondary leading-relaxed max-w-2xl font-sans">
                    Dapatkan informasi penawaran terbatas untuk treatment medis, paket skincare, dan agenda kegiatan resmi klinik.
                </p>
            </div>
        </div>
    </section>

    {{-- Content List --}}
    <main class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 pt-8 sm:pt-10">
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @forelse($events as $event)
                <article class="group flex flex-col justify-between overflow-hidden rounded-lg border border-border-default bg-surface-raised shadow-none hover:border-brand-primary/50 transition-colors">
                    <div>
                        <a href="{{ route('events.show', $event) }}" class="block relative aspect-16/9 w-full overflow-hidden bg-surface-muted">
                            <img 
                                src="{{ $event->image ?: asset('images/placeholder/promo.jpg') }}" 
                                alt="{{ $event->title }}" 
                                class="h-full w-full object-cover" 
                                onerror="this.onerror=null;this.src='{{ asset('images/placeholder/promo.jpg') }}'" loading="lazy" decoding="async"
                            >
                        </a>
                        <div class="p-5 sm:p-6">
                            <div class="flex items-center gap-1.5 text-xs text-text-secondary font-medium">
                                <x-ui.icon name="calendar" size="xs" class="text-brand-secondary shrink-0" />
                                <span>
                                    Periode: <strong class="text-text-primary font-semibold">{{ $event->event_start->translatedFormat('d M Y') }}</strong>
                                    @if($event->event_end)
                                        s.d. <strong class="text-text-primary font-semibold">{{ $event->event_end->translatedFormat('d M Y') }}</strong>
                                    @else
                                        (Terbatas)
                                    @endif
                                </span>
                            </div>

                            <h2 class="mt-2.5 font-sans text-base sm:text-lg font-bold text-text-primary leading-snug">
                                <a href="{{ route('events.show', $event) }}" class="group-hover:text-brand-secondary transition-colors line-clamp-2">
                                    {{ $event->title }}
                                </a>
                            </h2>

                            @if($event->description)
                                <p class="mt-2 line-clamp-2 text-xs leading-relaxed text-text-secondary font-sans">
                                    {{ $event->description }}
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="px-5 sm:px-6 pb-5 pt-3.5 border-t border-border-default flex items-center justify-between gap-3 font-sans">
                        <span class="inline-flex items-center gap-1.5 text-xs font-medium text-text-secondary">
                            <x-ui.icon name="sparkles" size="xs" class="text-brand-primary shrink-0" />
                            <span>Penawaran Resmi</span>
                        </span>
                        <x-ui.button 
                            variant="primary" 
                            size="sm" 
                            href="{{ route('events.show', $event) }}"
                            class="shrink-0 font-semibold px-4 py-2 text-xs gap-1.5 min-h-[38px]"
                        >
                            <span>Lihat Promo</span>
                            <x-ui.icon name="arrow-right" size="xs" />
                        </x-ui.button>
                    </div>
                </article>
            @empty
                <div class="sm:col-span-2 lg:col-span-3 rounded-lg border border-border-default bg-surface-raised p-12 text-center text-sm text-text-muted space-y-4">
                    <x-ui.icon name="sparkles" size="xl" class="mx-auto text-text-muted" />
                    <div>
                        <h3 class="font-sans text-base font-bold text-text-primary">Belum Ada Promo Saat Ini</h3>
                        <p class="text-xs text-text-muted mt-1 max-w-md mx-auto">
                            Saat ini belum ada penawaran promo yang aktif. Anda tetap dapat menjelajahi katalog perawatan reguler kami.
                        </p>
                    </div>
                    <div>
                        <x-ui.button variant="secondary" size="md" href="{{ route('treatments.index') }}">
                            Lihat Katalog Treatment &rarr;
                        </x-ui.button>
                    </div>
                </div>
            @endforelse
        </div>
    </main>
</div>
@endsection
