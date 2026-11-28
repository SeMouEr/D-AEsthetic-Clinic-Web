@php
    $address = $clinicContact['address'] ?? (string) \App\Models\Setting::get('clinic_address');
    $mapsUrl = $clinicLinks['google_maps'] ?? (string) \App\Models\Setting::get('google_maps_url');
    $embedUrl = $clinicContact['google_maps_embed'] ?? (string) \App\Models\Setting::get('google_maps_embed_url');
    $openTime = $operatingHours['open'] ?? (string) \App\Models\Setting::get('opening_hour', '10:00');
    $closeTime = $operatingHours['close'] ?? (string) \App\Models\Setting::get('closing_hour', '18:00');
    $operatingDays = $clinicContact['operating_days'] ?? (string) \App\Models\Setting::get('operating_days', 'Senin - Minggu');
    $instagram = $clinicLinks['instagram'] ?? (string) \App\Models\Setting::get('instagram_url');
    $tiktok = $clinicLinks['tiktok'] ?? (string) \App\Models\Setting::get('tiktok_url');
    $facebook = $clinicLinks['facebook'] ?? (string) \App\Models\Setting::get('facebook_url');
    $waInquiry = \App\Support\WhatsAppHelper::generalInquiryUrl();
@endphp

<section data-lazy-section id="location" class="py-14 sm:py-16 lg:py-20 bg-surface border-b border-border-subtle scroll-mt-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-6 border-b border-border-subtle">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary block">Akses & Lokasi</span>
                <h2 class="font-display font-bold text-2xl sm:text-3xl text-brand-primary mt-1">Kunjungi Klinik Kami</h2>
                <p class="text-xs sm:text-sm text-text-secondary mt-1 max-w-2xl">Lokasi mudah dijangkau dengan ruang perawatan privat dan area parkir yang nyaman.</p>
            </div>
            <div class="shrink-0 flex items-center gap-2">
                <x-ui.button variant="secondary" size="sm" :href="$mapsUrl" target="_blank" rel="noopener noreferrer" iconLeft="map-pin">
                    Petunjuk Arah
                </x-ui.button>
                <x-ui.button variant="whatsapp" size="sm" :href="$waInquiry" target="_blank" rel="noopener noreferrer" iconLeft="whatsapp">
                    Tanya Admin
                </x-ui.button>
            </div>
        </div>

        <div class="mt-8 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
            {{-- Contact Cards (5 cols) --}}
            <div class="lg:col-span-5 space-y-4">
                {{-- Alamat --}}
                <div class="p-4 rounded-lg bg-surface-raised border border-border-default flex items-start gap-3.5">
                    <div class="w-9 h-9 rounded-md bg-surface-muted text-brand-primary border border-border-control flex items-center justify-center shrink-0">
                        <x-ui.icon name="map-pin" size="xs" />
                    </div>
                    <div class="space-y-0.5 min-w-0">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-text-secondary">Alamat Resmi</h3>
                        <p class="text-xs sm:text-sm font-medium text-text-primary leading-relaxed">{{ $address }}</p>
                    </div>
                </div>

                {{-- Jam Operasional --}}
                <div class="p-4 rounded-lg bg-surface-raised border border-border-default flex items-start gap-3.5">
                    <div class="w-9 h-9 rounded-md bg-surface-muted text-brand-primary border border-border-control flex items-center justify-center shrink-0">
                        <x-ui.icon name="clock" size="xs" />
                    </div>
                    <div class="space-y-0.5 min-w-0">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-text-secondary">Jam Operasional</h3>
                        <p class="text-xs sm:text-sm font-medium text-text-primary font-mono tabular-nums">
                            {{ $operatingDays }}: {{ $openTime }} &ndash; {{ $closeTime }} WIB
                        </p>
                        <p class="text-xs text-text-tertiary">Disarankan melakukan reservasi sebelum kedatangan.</p>
                    </div>
                </div>

                {{-- Media Sosial --}}
                @php
                    $hasSocial = !empty($clinicLinks['instagram'] ?? null) || !empty($clinicLinks['tiktok'] ?? null) || !empty($clinicLinks['facebook'] ?? null) || !empty($clinicLinks['youtube'] ?? null);
                @endphp
                @if($hasSocial)
                    <div class="p-4 rounded-lg bg-surface-raised border border-border-default space-y-2.5">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-text-secondary">Media Sosial Klinik</h3>
                        <x-public.social-links variant="cards" size="xs" />
                    </div>
                @endif
            </div>

            {{-- Map Frame (7 cols) --}}
            <div class="lg:col-span-7">
                <div class="w-full aspect-[16/10] sm:aspect-[16/9] rounded-lg overflow-hidden border border-border-default bg-surface-muted relative">
                    <iframe
                        title="Lokasi {{ $clinicContact['name'] ?? "D'AEsthetic Clinic by dr. Eny" }}"
                        src="{{ $embedUrl }}"
                        class="w-full h-full border-0"
                        allowfullscreen=""
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                    ></iframe>
                </div>
            </div>
        </div>
    </div>
</section>
