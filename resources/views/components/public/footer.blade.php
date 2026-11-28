<footer class="public-footer bg-surface-inverse text-on-dark pt-8 sm:pt-11 border-t border-border-on-dark/30 w-full shrink-0" data-surface="dark">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-2 gap-x-5 gap-y-7 sm:grid-cols-2 sm:gap-8 xl:grid-cols-4">
            <!-- Brand Info -->
            <div class="col-span-2 min-w-0 space-y-3.5 xl:col-span-1">
                <div class="flex items-center gap-2.5">
                    <img src="{{ $clinicContact['logo_url'] ?? asset("images/logo/Logo D'AEsthetic Clinic - Icon Only.png") }}" alt="{{ $clinicContact['full_name'] ?? $clinicContact['name'] ?? "D'AEsthetic Clinic" }}" class="h-8 w-8 sm:h-9 sm:w-9 object-contain shrink-0" loading="lazy" decoding="async">
                    <div class="flex flex-col whitespace-nowrap">
                        <span class="font-display font-bold text-base sm:text-lg text-on-dark tracking-tight leading-none">{{ $clinicContact['brand_name'] ?? "D'AEsthetic Clinic" }}</span>
                        <span class="text-xs font-semibold tracking-wider text-accent leading-tight mt-0.5">{{ $clinicContact['tagline'] ?? 'by dr. Eny' }}</span>
                    </div>
                </div>
                <p class="text-xs text-on-dark-secondary leading-relaxed max-w-xs">
                    {{ $clinicContact['short_description'] ?? 'Klinik kecantikan medis modern yang mengutamakan keamanan, kualitas perawatan terbaik, dan hasil alami.' }}
                </p>
                @php
                    $hasSocial = !empty($clinicLinks['instagram'] ?? null) || !empty($clinicLinks['tiktok'] ?? null) || !empty($clinicLinks['facebook'] ?? null) || !empty($clinicLinks['youtube'] ?? null);
                @endphp
                @if($hasSocial)
                    <div class="pt-1">
                        <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-on-dark-secondary">Ikuti Kami</p>
                        <x-public.social-links variant="footer" size="xs" />
                    </div>
                @endif
            </div>

            <!-- Treatment Unggulan -->
            <div class="min-w-0">
                <h5 class="font-display text-xs sm:text-sm font-bold text-on-dark uppercase tracking-wider mb-2">Treatment Unggulan</h5>
                <ul class="space-y-1.5 text-xs text-on-dark-secondary">
                    @forelse($featuredTreatments->take(5) as $treatment)
                        <li><a href="{{ route('treatments.show', $treatment->slug) }}" class="block truncate transition-colors hover:text-on-dark hover:underline underline-offset-4">{{ $treatment->name }}</a></li>
                    @empty
                        <li class="text-on-dark-tertiary">Belum ada treatment unggulan.</li>
                    @endforelse
                </ul>
            </div>

            <!-- Jam Operasional -->
            <div class="min-w-0">
                <h5 class="font-display text-xs sm:text-sm font-bold text-on-dark uppercase tracking-wider mb-2">Jam Operasional</h5>
                <div class="space-y-1.5 text-xs text-on-dark-secondary">
                    <div>
                        <span class="block">{{ $clinicContact['operating_days'] ?? 'Senin - Minggu' }}</span>
                        <span class="block whitespace-nowrap font-semibold text-on-dark">{{ $operatingHours['open'] }} - {{ $operatingHours['close'] }} WIB</span>
                    </div>
                </div>
            </div>

            <!-- Kontak & Lokasi -->
            <div class="col-span-2 min-w-0 xl:col-span-1">
                <h5 class="font-display text-xs sm:text-sm font-bold text-on-dark uppercase tracking-wider mb-2">Kontak & Lokasi</h5>
                <div class="grid grid-cols-2 gap-2 text-xs text-on-dark-secondary">
                    <a href="{{ \App\Support\WhatsAppHelper::generalInquiryUrl() }}" target="_blank" rel="noopener" class="col-span-2 flex min-w-0 items-center gap-2 rounded-lg border border-border-on-dark bg-surface-inverse px-2.5 py-2 text-on-dark transition hover:border-accent hover:bg-surface-raised/10 hover:text-accent group">
                        <x-ui.icon name="whatsapp" size="xs" class="text-whatsapp transition-colors group-hover:text-whatsapp-hover shrink-0" />
                        <span class="min-w-0 truncate font-medium">WhatsApp Layanan Pasien</span>
                    </a>
                    <div class="col-span-2">
                        <a href="{{ $clinicLinks['google_maps'] }}" target="_blank" rel="noopener" class="flex items-start gap-2 rounded-lg border border-border-on-dark bg-surface-inverse px-2.5 py-2 text-on-dark transition hover:border-accent hover:bg-surface-raised/10 group">
                            <x-ui.icon name="map-pin" size="xs" class="mt-0.5 shrink-0 text-accent" />
                            <span class="min-w-0">
                                <span class="block text-xs font-semibold uppercase tracking-wide text-accent">Alamat Klinik</span>
                                <span class="block leading-relaxed text-on-dark-secondary mt-0.5">{{ $clinicContact['address'] }}</span>
                            </span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom Copyright & Safe Area Padding -->
        <div class="public-footer-bottom mt-7 border-t border-border-on-dark/30 pt-5 flex flex-col lg:flex-row items-center justify-between gap-3 text-center lg:text-left text-xs text-on-dark-secondary">
            <p class="min-w-0 leading-relaxed">&copy; {{ date('Y') }} {{ $clinicContact['full_name'] ?? $clinicContact['name'] ?? "D'AEsthetic Clinic by dr. Eny" }}. All Rights Reserved.</p>
            <nav aria-label="Informasi klinik" class="flex flex-wrap items-center justify-center gap-2 sm:gap-4 lg:shrink-0">
                <a href="{{ route('about.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-md px-2 py-1 hover:text-on-dark hover:underline underline-offset-4 transition-colors">Tentang Kami</a>
                <span aria-hidden="true" class="text-on-dark-tertiary">&bull;</span>
                <a href="{{ route('gallery.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-md px-2 py-1 hover:text-on-dark hover:underline underline-offset-4 transition-colors">Galeri</a>
                <span aria-hidden="true" class="text-on-dark-tertiary">&bull;</span>
                <a href="{{ route('faq.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-md px-2 py-1 hover:text-on-dark hover:underline underline-offset-4 transition-colors">FAQ</a>
                <span aria-hidden="true" class="text-on-dark-tertiary">&bull;</span>
                <a href="{{ route('home') }}#location" class="inline-flex min-h-11 items-center justify-center rounded-md px-2 py-1 hover:text-on-dark hover:underline underline-offset-4 transition-colors">Lokasi</a>
            </nav>
        </div>
    </div>
</footer>
