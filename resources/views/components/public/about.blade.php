@php
    $clinicName = $clinicContact['name'] ?? (string) \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny");
    $aboutTitle = (string) \App\Models\Setting::get('about_title', 'Pendekatan Personal untuk Kesehatan & Kecantikan Kulit Alami');
    $aboutText = (string) \App\Models\Setting::get('about_description', \App\Models\Setting::get('about_text', "Di {$clinicName}, kami mengombinasikan keahlian dokter estetika profesional, teknologi perawatan higienis, dan pendekatan personal untuk memastikan kesehatan dan kecantikan kulit alami Anda."));
    $p1Title = (string) \App\Models\Setting::get('about_pillar_1_title', 'Diagnosis & Konsultasi Mendalam');
    $p1Desc = (string) \App\Models\Setting::get('about_pillar_1_desc', 'Evaluasi menyeluruh kondisi kulit sebelum menentukan rencana perawatan medis.');
    $p2Title = (string) \App\Models\Setting::get('about_pillar_2_title', 'Protokol Sterilisasi Klinis');
    $p2Desc = (string) \App\Models\Setting::get('about_pillar_2_desc', 'Seluruh instrumen medis disterilkan secara ketat untuk menjamin keamanan tindakan.');

    $facilityGalleryIds = collect(json_decode((string) \App\Models\Setting::get('about_facility_gallery_ids', '[]'), true))->filter()->values();
    $facilityItems = collect();

    if ($facilityGalleryIds->isNotEmpty()) {
        $facilityItems = \App\Models\GalleryItem::query()
            ->published()
            ->whereIn('id', $facilityGalleryIds)
            ->get()
            ->sortBy(fn($item) => $facilityGalleryIds->search($item->id))
            ->values();
    }

    // Fallback otomatis ke fasilitas aktif di database jika pilihan kosong atau kurang dari 3
    if ($facilityItems->count() < 3) {
        $existingIds = $facilityItems->pluck('id')->all();
        $fallbackFacilities = \App\Models\GalleryItem::query()
            ->published()
            ->whereIn('category', ['Fasilitas Klinik', 'Ruang Tindakan', 'Clinic Atmosphere'])
            ->when(!empty($existingIds), fn($q) => $q->whereNotIn('id', $existingIds))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->take(3 - $facilityItems->count())
            ->get();
        $facilityItems = $facilityItems->concat($fallbackFacilities)->values();
    }

    $aboutImages = $facilityItems->map(function ($item) {
        $img = $item->image_url;
        return ($img && !str_starts_with($img, 'http://') && !str_starts_with($img, 'https://')) ? asset('storage/' . ltrim($img, '/')) : $img;
    })->values();

    $img1 = $aboutImages[0] ?? asset('images/placeholder/gallery.jpg');
    $img2 = $aboutImages[1] ?? asset('images/placeholder/gallery.jpg');
    $img3 = $aboutImages[2] ?? asset('images/placeholder/gallery.jpg');
    $img1Alt = $facilityItems[0]->title ?? "Interior {$clinicName}";
    $img2Alt = $facilityItems[1]->title ?? "Ruang Tindakan Medis";
    $img3Alt = $facilityItems[2]->title ?? "Fasilitas Konsultasi";
@endphp

<section data-lazy-section id="about" class="py-14 sm:py-16 lg:py-20 bg-surface-raised border-b border-border-subtle scroll-mt-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
        <!-- Left Image Composition (5 cols) -->
        <div class="lg:col-span-5 relative">
            <div class="aspect-[4/3] w-full rounded-lg overflow-hidden border border-border-default bg-surface-muted">
                <img 
                    src="{{ $img1 }}" 
                    alt="{{ $img1Alt }}" 
                    class="w-full h-full object-cover"
                    loading="lazy"
                    onerror="this.onerror=null;this.src='/images/placeholder/gallery.jpg'" decoding="async" />
            </div>
            <div class="mt-3 grid grid-cols-2 gap-3">
                <div class="aspect-[16/10] rounded-lg overflow-hidden border border-border-default bg-surface-muted">
                    <img 
                        src="{{ $img2 }}" 
                        alt="{{ $img2Alt }}" 
                        class="w-full h-full object-cover"
                        loading="lazy"
                        onerror="this.onerror=null;this.src='/images/placeholder/gallery.jpg'" decoding="async" />
                </div>
                <div class="aspect-[16/10] rounded-lg overflow-hidden border border-border-default bg-surface-muted">
                    <img 
                        src="{{ $img3 }}" 
                        alt="{{ $img3Alt }}" 
                        class="w-full h-full object-cover"
                        loading="lazy"
                        onerror="this.onerror=null;this.src='/images/placeholder/gallery.jpg'" decoding="async" />
                </div>
            </div>
        </div>

        <!-- Right Content Text (7 cols) -->
        <div class="lg:col-span-7 space-y-5">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary block">Tentang Klinik Kami</span>
                <h2 class="font-display font-bold text-2xl sm:text-3xl lg:text-4xl text-brand-primary mt-1 leading-tight">
                    {{ $aboutTitle }}
                </h2>
            </div>

            <p class="text-xs sm:text-sm text-text-secondary leading-relaxed">
                {{ $aboutText }}
            </p>

            <div class="space-y-3 pt-1">
                @if(!empty($p1Title))
                    <div class="p-3.5 rounded-lg bg-surface-muted/50 border border-border-subtle flex items-start gap-3">
                        <div class="w-7 h-7 rounded-md bg-surface-raised text-brand-primary border border-border-control flex items-center justify-center shrink-0 mt-0.5">
                            <x-ui.icon name="user" size="xs" />
                        </div>
                        <div>
                            <h4 class="font-semibold text-xs sm:text-sm text-text-primary">{{ $p1Title }}</h4>
                            <p class="text-xs text-text-secondary mt-0.5">{{ $p1Desc }}</p>
                        </div>
                    </div>
                @endif

                @if(!empty($p2Title))
                    <div class="p-3.5 rounded-lg bg-surface-muted/50 border border-border-subtle flex items-start gap-3">
                        <div class="w-7 h-7 rounded-md bg-surface-raised text-brand-primary border border-border-control flex items-center justify-center shrink-0 mt-0.5">
                            <x-ui.icon name="shield-check" size="xs" />
                        </div>
                        <div>
                            <h4 class="font-semibold text-xs sm:text-sm text-text-primary">{{ $p2Title }}</h4>
                            <p class="text-xs text-text-secondary mt-0.5">{{ $p2Desc }}</p>
                        </div>
                    </div>
                @endif
            </div>

            <div class="pt-2 flex flex-wrap items-center gap-2.5">
                <x-ui.button variant="primary" size="sm" href="{{ route('about.index') }}" iconRight="arrow-right">
                    Profil Lengkap Klinik & Tim
                </x-ui.button>
                <x-ui.button variant="secondary" size="sm" href="{{ route('booking') }}">
                    Reservasi Jadwal
                </x-ui.button>
            </div>
        </div>
    </div>
</section>
