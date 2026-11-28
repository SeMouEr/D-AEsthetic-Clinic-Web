@extends('layouts.customer')

@section('page')
<div class="space-y-6 sm:space-y-8">
    <!-- Page Header Title -->
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 pb-2 border-b border-border-subtle">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-text-muted">Katalog Medis &bull; D'AEsthetic Clinic</p>
            <h1 class="mt-1 font-sans text-2xl sm:text-3xl font-bold text-text-primary tracking-tight">Jelajah Layanan &amp; Produk</h1>
            <p class="mt-1 text-xs sm:text-sm text-text-secondary max-w-2xl font-sans">
                Temukan rangkaian perawatan estetika medis terpercaya, skincare teruji dermatologis, serta penawaran promo eksklusif klinik.
            </p>
        </div>
        <div class="shrink-0 flex items-center gap-2">
            <x-ui.button 
                variant="primary" 
                size="sm" 
                href="{{ route('booking') }}" 
                iconLeft="calendar"
                class="min-h-[44px] w-full sm:w-auto font-semibold"
            >
                Buat Booking Sekarang
            </x-ui.button>
        </div>
    </div>

    <!-- Notification Alert -->
    @if(session('success'))
        <div class="flex items-center gap-3 rounded-md border border-success/30 bg-success-subtle p-4 text-xs text-success">
            <x-ui.icon name="check-circle" size="xs" class="shrink-0" />
            <span class="font-medium">{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="flex items-center gap-3 rounded-md border border-danger/30 bg-danger-subtle p-4 text-xs text-danger">
            <x-ui.icon name="alert-triangle" size="xs" class="shrink-0" />
            <span class="font-medium">{{ session('error') }}</span>
        </div>
    @endif

    <!-- Search Bar & Filters Form -->
    <form method="GET" action="{{ route('customer.catalog') }}" class="space-y-4">
        <input type="hidden" name="type" value="{{ $type }}">
        
        <div class="flex flex-col sm:flex-row gap-2.5">
            <div class="relative min-w-0 flex-1">
                <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-text-muted">
                    <x-ui.icon name="search" size="xs" />
                </span>
                <input 
                    type="search"
                    name="search" 
                    value="{{ $search }}" 
                    placeholder="Cari nama treatment, produk skincare, atau promo..." 
                    class="w-full rounded-md border border-border-default bg-surface-raised pl-10 pr-4 py-2.5 text-base sm:text-sm text-text-primary placeholder:text-text-muted transition focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-secondary min-h-[44px]"
                >
            </div>
            
            <div class="flex items-center gap-2">
                <select 
                    name="category" 
                    class="rounded-md border border-border-default bg-surface-raised px-3.5 py-2.5 text-base sm:text-sm text-text-secondary transition focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-secondary min-h-[44px] cursor-pointer flex-1 sm:flex-initial"
                >
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $itemCategory)
                        <option value="{{ $itemCategory }}" @selected($category === $itemCategory)>{{ $itemCategory }}</option>
                    @endforeach
                </select>

                <button 
                    type="submit" 
                    class="min-h-[44px] px-5 py-2.5 rounded-md bg-brand-primary text-text-inverse hover:bg-brand-primary/90 text-sm font-semibold transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary flex items-center justify-center gap-1.5 touch-manipulation"
                >
                    <x-ui.icon name="search" size="xs" />
                    <span>Cari</span>
                </button>

                @if($search || $category)
                    <a 
                        href="{{ route('customer.catalog', ['type' => $type]) }}" 
                        class="min-h-[44px] px-4 py-2.5 rounded-md border border-border-default bg-surface hover:bg-surface-muted text-sm font-medium text-text-secondary transition-colors flex items-center justify-center touch-manipulation"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </div>

        <!-- Category Filter Chips (D7) -->
        @if($categories->isNotEmpty())
            <div class="flex items-center gap-2 overflow-x-auto scrollbar-none py-1 -mx-4 px-4 sm:mx-0 sm:px-0">
                <a 
                    href="{{ route('customer.catalog', array_filter(['type' => $type, 'search' => $search])) }}"
                    class="min-h-[44px] px-3.5 py-2 rounded-md text-xs font-medium whitespace-nowrap transition-colors flex items-center gap-1.5 cursor-pointer touch-manipulation {{ empty($category) ? 'bg-brand-primary text-text-inverse font-semibold' : 'bg-surface border border-border-default text-text-secondary hover:text-text-primary hover:bg-surface-muted' }}"
                >
                    Semua Kategori
                </a>
                @foreach($categories as $cat)
                    <a 
                        href="{{ route('customer.catalog', array_filter(['type' => $type, 'search' => $search, 'category' => $cat])) }}"
                        class="min-h-[44px] px-3.5 py-2 rounded-md text-xs font-medium whitespace-nowrap transition-colors flex items-center gap-1.5 cursor-pointer touch-manipulation {{ $category === $cat ? 'bg-brand-primary text-text-inverse font-semibold' : 'bg-surface border border-border-default text-text-secondary hover:text-text-primary hover:bg-surface-muted' }}"
                    >
                        {{ $cat }}
                    </a>
                @endforeach
            </div>
        @endif
    </form>

    <!-- Navigation Filter Tabs (D8 Underline Format) -->
    <div class="border-b border-border-default -mx-4 px-4 sm:mx-0 sm:px-0">
        <nav role="tablist" aria-label="Tab jenis katalog" class="flex items-center gap-1 sm:gap-2 overflow-x-auto scrollbar-none">
            @foreach([
                'all' => ['label' => 'Semua Katalog', 'count' => ($treatments->count() + $products->count() + $events->count())], 
                'treatment' => ['label' => 'Treatment Estetika', 'count' => $treatments->count()], 
                'product' => ['label' => 'Produk Skincare', 'count' => $products->count()], 
                'promo' => ['label' => 'Promo & Penawaran', 'count' => $events->count()]
            ] as $value => $meta)
                @php($isActive = ($type === $value || ($value === 'promo' && $type === 'event')))
                <a 
                    href="{{ route('customer.catalog', array_filter(['type' => $value, 'search' => $search, 'category' => $category])) }}" 
                    role="tab"
                    aria-selected="{{ $isActive ? 'true' : 'false' }}"
                    class="min-h-[44px] px-3.5 sm:px-4 py-2.5 border-b-2 transition-colors whitespace-nowrap flex items-center gap-2 text-xs sm:text-sm cursor-pointer rounded-t-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary {{ $isActive ? 'border-brand-primary text-text-primary font-semibold' : 'border-transparent text-text-secondary hover:text-text-primary hover:border-border-subtle font-medium' }}"
                >
                    <span>{{ $meta['label'] }}</span>
                    @if($meta['count'] > 0)
                        <span class="px-1.5 py-0.5 rounded-sm text-xs font-mono tabular-nums leading-none {{ $isActive ? 'bg-brand-primary text-text-inverse' : 'bg-surface-muted text-text-muted' }}">
                            {{ $meta['count'] }}
                        </span>
                    @endif
                </a>
            @endforeach
        </nav>
    </div>

    <!-- SECTION: Promo & Penawaran (Tampil saat tab filter Promo atau Semua) -->
    @if(($type === 'promo' || $type === 'event' || $type === 'all') && $events->isNotEmpty())
        <section data-lazy-section class="space-y-4">
            <div class="flex items-center justify-between border-b border-border-subtle pb-3">
                <div>
                    <h2 class="font-sans text-lg sm:text-xl font-bold text-text-primary flex items-center gap-2">
                        <span>Promo &amp; Penawaran Eksklusif</span>
                        <span class="rounded-sm bg-brand-primary/10 px-2 py-0.5 text-xs font-bold text-brand-primary uppercase">
                            {{ $events->count() }} Penawaran
                        </span>
                    </h2>
                    <p class="text-xs text-text-secondary mt-0.5 font-sans">Penawaran diskon perawatan dan skincare hemat di klinik.</p>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($events as $event)
                    <article class="overflow-hidden rounded-lg border border-border-default bg-surface-raised shadow-none flex flex-col justify-between transition-colors hover:border-brand-primary/50">
                        <div>
                            <div class="relative aspect-[16/9] w-full overflow-hidden bg-surface-muted">
                                <img 
                                    src="{{ $event->image ?: asset('images/placeholder/promo.jpg') }}" 
                                    alt="{{ $event->title }}" 
                                    class="h-full w-full object-cover object-center" 
                                    loading="lazy"
                                    decoding="async"
                                    onerror="this.onerror=null;this.src='{{ asset('images/placeholder/promo.jpg') }}'"
                                >
                                @if($event->is_featured)
                                    <span class="absolute top-2.5 left-2.5 rounded-sm bg-accent text-brand-primary px-2 py-0.5 text-xs font-bold uppercase tracking-wider">
                                        Unggulan
                                    </span>
                                @endif

                                <div class="absolute bottom-2.5 left-2.5 right-2.5 flex items-center justify-between text-xs text-text-inverse">
                                    <span class="rounded-sm bg-brand-primary/80 px-2 py-0.5 text-xs font-medium ">
                                        Periode: {{ $event->event_start->translatedFormat('d M') }}{{ $event->event_end ? ' – '.$event->event_end->translatedFormat('d M Y') : ' (Terbatas)' }}
                                    </span>
                                    <span class="rounded-sm bg-success px-2 py-0.5 text-xs font-bold text-text-inverse">
                                        Aktif
                                    </span>
                                </div>
                            </div>

                            <div class="p-4 sm:p-5 space-y-2">
                                <h3 class="font-sans text-base font-bold text-text-primary leading-snug">
                                    {{ $event->title }}
                                </h3>

                                @if($event->description)
                                    <p class="text-xs leading-relaxed text-text-secondary line-clamp-2 font-sans">
                                        {{ $event->description }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        <!-- Action footer -->
                        <div class="p-4 pt-0">
                            <x-ui.button 
                                variant="secondary" 
                                size="sm" 
                                href="{{ route('events.show', $event->slug) }}" 
                                class="w-full justify-center min-h-[44px] font-semibold"
                            >
                                Lihat Detail Promo &rarr;
                            </x-ui.button>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <!-- SECTION: Treatments -->
    @if($type !== 'product' && $type !== 'event' && $type !== 'promo')
        <section data-lazy-section class="space-y-4">
            <div class="flex items-center justify-between border-b border-border-subtle pb-3">
                <div>
                    <h2 class="font-sans text-lg sm:text-xl font-bold text-text-primary">Treatment Medis &amp; Estetika</h2>
                    <p class="text-xs text-text-secondary mt-0.5 font-sans">Perawatan klinis oleh dokter dan praktisi berlisensi.</p>
                </div>
                @if($type === 'all' && $treatments->count() > 4)
                    <a href="{{ route('customer.catalog', ['type' => 'treatment']) }}" class="text-xs font-semibold text-text-secondary hover:text-text-primary transition-colors min-h-[44px] inline-flex items-center">
                        Lihat Semua Treatment &rarr;
                    </a>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @forelse($treatments as $treatment)
                    <article class="overflow-hidden rounded-lg border border-border-default bg-surface-raised flex flex-col justify-between transition-colors hover:border-border-strong">
                        <div class="flex flex-col">
                            <div class="relative aspect-4/3 w-full overflow-hidden bg-surface-muted">
                                <img 
                                    src="{{ $treatment->image ?: asset('images/placeholder/treatment.jpg') }}" 
                                    alt="{{ $treatment->name }}" 
                                    class="h-full w-full object-cover" 
                                    loading="lazy"
                                    decoding="async"
                                    onerror="this.onerror=null;this.src='{{ asset('images/placeholder/treatment.jpg') }}'"
                                >
                                @if($treatment->hasActivePromo())
                                    <span class="absolute top-2.5 left-2.5 rounded-sm bg-accent text-brand-primary px-2 py-0.5 text-xs font-bold uppercase tracking-wider">
                                        Promo
                                    </span>
                                @elseif($treatment->is_featured)
                                    <span class="absolute top-2.5 left-2.5 rounded-sm bg-brand-primary text-text-inverse px-2 py-0.5 text-xs font-bold uppercase tracking-wider">
                                        Unggulan
                                    </span>
                                @endif
                                @if($treatment->duration_minutes)
                                    <span class="absolute bottom-2.5 right-2.5 rounded-sm bg-surface/90 px-2 py-0.5 text-xs font-medium text-text-primary ">
                                        {{ $treatment->duration_minutes }} menit
                                    </span>
                                @endif
                            </div>

                            <div class="p-4 space-y-1.5 flex-1">
                                <p class="text-xs font-semibold uppercase tracking-wider text-text-muted">
                                    {{ $treatment->category_name ?? 'Treatment' }}
                                </p>
                                <h3 class="font-sans text-base font-bold text-text-primary leading-snug">
                                    <a href="{{ route('treatments.show', $treatment->slug) }}" class="hover:underline">
                                        {{ $treatment->name }}
                                    </a>
                                </h3>
                                @if($treatment->short_description)
                                    <p class="text-xs text-text-secondary line-clamp-2 font-sans">
                                        {{ $treatment->short_description }}
                                    </p>
                                @endif
                                <div class="pt-2">
                                    @if($treatment->hasActivePromo())
                                        <p class="text-xs text-text-muted line-through tabular-nums">
                                            Rp {{ number_format($treatment->normal_price, 0, ',', '.') }}
                                        </p>
                                    @endif
                                    <p class="text-base font-bold text-text-primary tabular-nums">
                                        Rp {{ number_format($treatment->effective_price, 0, ',', '.') }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="p-4 pt-0 flex gap-2">
                            <x-ui.button 
                                variant="primary" 
                                size="sm" 
                                href="{{ route('booking', ['treatment' => $treatment->slug]) }}" 
                                class="flex-1 justify-center min-h-[44px] font-semibold"
                            >
                                Booking Ini
                            </x-ui.button>
                            <x-ui.button 
                                variant="secondary" 
                                size="sm" 
                                href="{{ route('treatments.show', $treatment->slug) }}" 
                                class="min-h-[44px] px-3"
                                title="Lihat detail"
                            >
                                Info
                            </x-ui.button>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full rounded-lg border border-border-default bg-surface-raised p-8 text-center text-xs text-text-secondary">
                        Tidak ada treatment yang sesuai dengan pencarian Anda.
                    </div>
                @endforelse
            </div>
        </section>
    @endif

    <!-- SECTION: Skincare Products -->
    @if($type !== 'treatment' && $type !== 'event' && $type !== 'promo')
        <section data-lazy-section class="space-y-4">
            <div class="flex items-center justify-between border-b border-border-subtle pb-3">
                <div>
                    <h2 class="font-sans text-lg sm:text-xl font-bold text-text-primary">Produk Skincare Medis</h2>
                    <p class="text-xs text-text-secondary mt-0.5 font-sans">Perawatan lanjutan di rumah dengan formulasi dermatologis teruji.</p>
                </div>
                @if($type === 'all' && $products->count() > 4)
                    <a href="{{ route('customer.catalog', ['type' => 'product']) }}" class="text-xs font-semibold text-text-secondary hover:text-text-primary transition-colors min-h-[44px] inline-flex items-center">
                        Lihat Semua Produk &rarr;
                    </a>
                @endif
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @forelse($products as $product)
                    <article class="overflow-hidden rounded-lg border border-border-default bg-surface-raised flex flex-col justify-between transition-colors hover:border-border-strong">
                        <div class="flex flex-col">
                            <div class="relative aspect-square w-full overflow-hidden bg-surface-muted">
                                <img 
                                    src="{{ $product->image ?: asset('images/placeholder/product.jpg') }}" 
                                    alt="{{ $product->name }}" 
                                    class="h-full w-full object-cover" 
                                    loading="lazy"
                                    decoding="async"
                                    onerror="this.onerror=null;this.src='{{ asset('images/placeholder/product.jpg') }}'"
                                >
                                @if($product->hasActivePromo())
                                    <span class="absolute top-2.5 left-2.5 rounded-sm bg-accent text-brand-primary px-2 py-0.5 text-xs font-bold uppercase tracking-wider">
                                        Promo
                                    </span>
                                @elseif($product->is_featured)
                                    <span class="absolute top-2.5 left-2.5 rounded-sm bg-brand-primary text-text-inverse px-2 py-0.5 text-xs font-bold uppercase tracking-wider">
                                        Unggulan
                                    </span>
                                @endif
                            </div>

                            <div class="p-4 space-y-1.5 flex-1">
                                <p class="text-xs font-semibold uppercase tracking-wider text-text-muted">
                                    {{ $product->category_name ?? 'Skincare' }}
                                </p>
                                <h3 class="font-sans text-sm font-bold text-text-primary leading-snug">
                                    <a href="{{ route('products.show', $product->slug) }}" class="hover:underline">
                                        {{ $product->name }}
                                    </a>
                                </h3>
                                <div class="pt-2">
                                    @if($product->hasActivePromo())
                                        <p class="text-xs text-text-muted line-through tabular-nums">
                                            Rp {{ number_format($product->normal_price, 0, ',', '.') }}
                                        </p>
                                    @endif
                                    <p class="text-sm font-bold text-text-primary tabular-nums">
                                        Rp {{ number_format($product->effective_price, 0, ',', '.') }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="p-4 pt-0">
                            <x-ui.button 
                                variant="whatsapp" 
                                size="sm" 
                                href="{{ \App\Support\WhatsAppHelper::productOrderUrl($product) }}" 
                                target="_blank" 
                                rel="noopener noreferrer" 
                                iconLeft="whatsapp"
                                class="w-full justify-center min-h-[44px] font-semibold text-xs"
                            >
                                Tanya / Beli via WA
                            </x-ui.button>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full rounded-lg border border-border-default bg-surface-raised p-8 text-center text-xs text-text-secondary">
                        Tidak ada produk skincare yang sesuai dengan pencarian Anda.
                    </div>
                @endforelse
            </div>
        </section>
    @endif
</div>
@endsection
