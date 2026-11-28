@extends('layouts.customer')

@section('page')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-text-primary">Portal Pasien</p>
            <h1 class="mt-1 font-sans text-2xl font-bold text-text-primary">Promo & Penawaran</h1>
            <p class="mt-1 text-xs sm:text-sm text-text-secondary">Temukan penawaran eksklusif, diskon perawatan estetika, dan promo skincare terbaik untukmu.</p>
        </div>
        <a href="{{ route('customer.catalog') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-text-primary hover:text-text-primary transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus rounded-sm">
            <span>Buka Katalog Layanan →</span>
        </a>
    </div>

    @if(session('success'))
        <div class="rounded-md border border-success/30 bg-success-subtle px-4 py-3 text-xs text-success">
            {{ session('success') }}
        </div>
    @endif

    <div class="grid gap-5 sm:grid-cols-2">
        @forelse($events as $event)
            <article class="flex flex-col justify-between overflow-hidden rounded-lg border border-border-default bg-surface-raised shadow-none hover:border-brand-primary/50 transition-colors">
                <div>
                    <div class="relative aspect-[16/9] w-full overflow-hidden bg-brand-primary">
                        <img 
                            src="{{ $event->image ?: asset('images/placeholder/promo.jpg') }}" 
                            alt="{{ $event->title }}" 
                            class="h-full w-full object-cover object-center" 
                            onerror="this.onerror=null;this.src='{{ asset('images/placeholder/promo.jpg') }}'" loading="lazy" decoding="async"
                        >
                    </div>

                    <div class="p-5">
                        <div class="flex items-center gap-1.5 text-xs text-text-secondary font-medium">
                            <x-ui.icon name="calendar" size="xs" class="text-brand-secondary shrink-0" />
                            <span>
                                Periode: <strong class="text-text-primary font-semibold">{{ $event->event_start->translatedFormat('d M Y') }}</strong>
                                @if($event->event_end)
                                    s.d. <strong class="text-text-primary font-semibold">{{ $event->event_end->translatedFormat('d M Y') }}</strong>
                                @else
                                    (Periode Terbatas)
                                @endif
                            </span>
                        </div>

                        <h2 class="mt-2 text-base font-bold text-text-primary leading-snug">
                            {{ $event->title }}
                        </h2>

                        @if($event->description)
                            <p class="mt-2 line-clamp-2 text-xs leading-relaxed text-text-secondary">
                                {{ $event->description }}
                            </p>
                        @endif
                    </div>
                </div>

                <div class="p-5 pt-0">
                    <x-ui.button 
                        variant="primary" 
                        size="sm" 
                        href="{{ route('events.show', $event->slug) }}" 
                        class="w-full font-semibold gap-1.5"
                    >
                        <span>Lihat Promo & Penawaran</span>
                        <x-ui.icon name="arrow-right" size="xs" />
                    </x-ui.button>
                </div>
            </article>
        @empty
            <div class="rounded-lg border border-dashed border-border-strong bg-surface p-10 text-center text-sm text-text-muted sm:col-span-2">
                Belum ada penawaran promo saat ini.
            </div>
        @endforelse
    </div>
</div>
@endsection
