@php
    $waUrl = \App\Support\WhatsAppHelper::generalInquiryUrl();
    $homeCtaHeading = (string) \App\Models\Setting::get('home_cta_heading', 'Konsultasikan Kondisi Kulit Anda Bersama Tim Dokter');
    $homeCtaDescription = (string) \App\Models\Setting::get('home_cta_description', 'Dapatkan evaluasi medis yang akurat dan perawatan yang disesuaikan secara personal di ruang klinik yang tenang dan privat.');
@endphp

<section data-lazy-section id="booking-cta" class="py-16 lg:py-20 bg-surface-inverse text-on-dark relative" data-surface="dark">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 text-center space-y-4">
        <span class="text-xs font-semibold uppercase tracking-wider text-accent block">Langkah Awal Perawatan Kulit</span>
        <h2 class="font-display text-2xl sm:text-3xl lg:text-4xl font-bold text-on-dark leading-tight">
            {{ $homeCtaHeading }}
        </h2>
        <p class="text-xs sm:text-sm text-on-dark-secondary max-w-lg mx-auto leading-relaxed">
            {{ $homeCtaDescription }}
        </p>

        <div class="pt-4 flex flex-col sm:flex-row items-stretch sm:items-center justify-center gap-3 max-w-md sm:max-w-none mx-auto">
            <x-ui.button variant="accent" size="lg" iconRight="arrow-right" href="{{ route('booking') }}" class="w-full sm:w-auto">
                Reservasi Jadwal Sekarang
            </x-ui.button>
            <x-ui.button variant="secondary-inverse" size="lg" :href="$waUrl" target="_blank" rel="noopener noreferrer" iconLeft="whatsapp" class="w-full sm:w-auto">
                Konsultasi WhatsApp
            </x-ui.button>
        </div>
    </div>
</section>
