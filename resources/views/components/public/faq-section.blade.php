@props(['faqs' => []])

@php
    $clinicName = (string) \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny");
    if (empty($faqs)) {
        $faqs = [
            ['q' => 'Bagaimana cara melakukan reservasi perawatan?', 'a' => 'Anda dapat memilih jadwal dan tindakan secara mandiri melalui website di menu Booking, atau menghubungi tim reservasi via WhatsApp resmi kami.'],
            ['q' => 'Apakah konsultasi dokter dilakukan sebelum tindakan?', 'a' => "Ya, setiap tindakan medis diawali dengan konsultasi dan evaluasi kulit langsung oleh dokter di {$clinicName}."],
            ['q' => 'Berapa durasi tindakan medis rata-rata?', 'a' => 'Durasi tindakan bervariasi antara 30 hingga 90 menit tergantung jenis perawatan yang diambil.'],
            ['q' => 'Bagaimana sistem poin membership bekerja?', 'a' => 'Poin dihitung otomatis dari setiap transaksi treatment yang diselesaikan dan dapat langsung digunakan sebagai potongan biaya pada kunjungan berikutnya.'],
        ];
    }
@endphp

<section data-lazy-section id="faq" class="py-14 sm:py-16 lg:py-20 bg-surface-raised border-b border-border-subtle scroll-mt-20">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-6 border-b border-border-subtle text-left">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary block">Tanya Jawab</span>
                <h2 class="font-display font-bold text-2xl sm:text-3xl text-brand-primary mt-1">Pertanyaan yang Sering Diajukan</h2>
                <p class="text-xs sm:text-sm text-text-secondary mt-1">Jawaban cepat seputar jadwal perawatan, konsultasi dokter, dan layanan klinik.</p>
            </div>
            <div class="shrink-0">
                <x-ui.button variant="secondary" size="sm" href="{{ route('faq.index') }}" iconRight="arrow-right">
                    Semua FAQ
                </x-ui.button>
            </div>
        </div>

        <div class="mt-8 divide-y divide-border-default border-y border-border-default">
            @foreach($faqs as $index => $faq)
                <div 
                    x-data="{ open: {{ $index === 0 ? 'true' : 'false' }} }" 
                    class="py-4 sm:py-5"
                >
                    <button 
                        type="button" 
                        @click="open = !open" 
                        :aria-expanded="open.toString()"
                        class="w-full flex items-center justify-between text-left gap-4 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-focus rounded"
                    >
                        <span class="text-sm sm:text-base font-semibold text-text-primary">
                            {{ $faq['q'] }}
                        </span>
                        <span 
                            class="text-text-tertiary transition-transform duration-fast shrink-0" 
                            :class="open ? 'rotate-180 text-brand-primary' : ''"
                        >
                            <x-ui.icon name="chevron-down" size="xs" />
                        </span>
                    </button>
                    <div 
                        x-show="open" 
                        x-collapse 
                        x-cloak 
                        class="pt-3 pr-6 text-xs sm:text-sm text-text-secondary leading-relaxed"
                    >
                        {!! nl2br(e($faq['a'])) !!}
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
