@php
    $whyUsHeading = (string) \App\Models\Setting::get('why_us_heading', 'Pengalaman Klinik Berbasis Medis yang Menenangkan');
    $whyUsSubheading = (string) \App\Models\Setting::get('why_us_subheading', 'Kami meyakini setiap kondisi kulit memerlukan diagnosis akurat, bukan formula seragam. Setiap tindakan ditangani dengan integritas klinis, peralatan steril, dan ruang perawatan yang privat.');
    $pillars = [
        [
            'num' => '01',
            'title' => (string) \App\Models\Setting::get('why_us_pillar_1_title', 'Bahan & Serum Medis Terdaftar BPOM'),
            'desc' => (string) \App\Models\Setting::get('why_us_pillar_1_desc', 'Seluruh sediaan obat, serum injeksi, dan skincare yang digunakan terdaftar resmi di BPOM, higienis, dan teruji klinis untuk keamanan jangka panjang.'),
        ],
        [
            'num' => '02',
            'title' => (string) \App\Models\Setting::get('why_us_pillar_2_title', 'Ruang Tindakan Steril & Tenang'),
            'desc' => (string) \App\Models\Setting::get('why_us_pillar_2_desc', 'Setiap sesi perawatan berlangsung di ruangan berstandar medis yang tenang dan bersih, memberikan kenyamanan dan privasi penuh selama tindakan.'),
        ],
        [
            'num' => '03',
            'title' => (string) \App\Models\Setting::get('why_us_pillar_3_title', 'Konsultasi & Diagnosis Personal'),
            'desc' => (string) \App\Models\Setting::get('why_us_pillar_3_desc', 'Rencana perawatan disusun langsung setelah evaluasi mendalam oleh dokter, memastikan tindakan tepat sasaran tanpa tindakan berlebih yang tidak diperlukan.'),
        ],
    ];
@endphp

<section data-lazy-section id="why-us" class="py-14 sm:py-16 lg:py-20 bg-surface-muted/50 border-b border-border-subtle scroll-mt-20">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
            {{-- Left Editorial Headline (5 cols) --}}
            <div class="lg:col-span-5 space-y-4">
                <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary block">Standar & Komitmen</span>
                <h2 class="font-display font-bold text-2xl sm:text-3xl lg:text-4xl text-brand-primary leading-tight">
                    {{ $whyUsHeading }}
                </h2>
                <p class="text-xs sm:text-sm text-text-secondary leading-relaxed">
                    {{ $whyUsSubheading }}
                </p>
                <div class="pt-2">
                    <x-ui.button variant="primary" size="md" href="{{ route('booking') }}" iconRight="arrow-right">
                        Konsultasikan Kulit Anda
                    </x-ui.button>
                </div>
            </div>

            {{-- Right Editorial Pillars (7 cols) - Row list with hairline separators --}}
            <div class="lg:col-span-7 divide-y divide-border-default border-y border-border-default">

                @foreach($pillars as $p)
                    <div class="py-5 sm:py-6 flex items-start gap-4 sm:gap-6">
                        <span class="font-mono text-xs sm:text-sm font-bold text-brand-secondary shrink-0 pt-0.5 tabular-nums">
                            {{ $p['num'] }}
                        </span>
                        <div class="space-y-1 min-w-0">
                            <h3 class="text-sm sm:text-base font-semibold text-text-primary">
                                {{ $p['title'] }}
                            </h3>
                            <p class="text-xs sm:text-sm text-text-secondary leading-relaxed">
                                {{ $p['desc'] }}
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
