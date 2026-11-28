@extends('components.layouts.public')

@section('title', "Pusat Bantuan & Pertanyaan Umum (FAQ) – " . \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny"))

@section('content')
@php
    $errors = $errors ?? new \Illuminate\Support\ViewErrorBag();
    $clinicName = \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny");
    $generalWaUrl = \App\Support\WhatsAppHelper::generalInquiryUrl();
@endphp

<div x-data="{ 
    activeCategory: 'Semua',
    searchQuery: '',
    matchesFaq(item) {
        const matchesCategory = this.activeCategory === 'Semua' || item.category === this.activeCategory;
        const matchesSearch = !this.searchQuery || 
            (item.question && item.question.toLowerCase().includes(this.searchQuery.toLowerCase())) ||
            (item.answer && item.answer.toLowerCase().includes(this.searchQuery.toLowerCase()));
        return matchesCategory && matchesSearch;
    }
}" class="min-h-screen bg-surface pb-20">

    {{-- Page Header (Editorial) --}}
    <section class="border-b border-border-subtle bg-surface-raised py-10 sm:py-14">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <x-public.breadcrumb :items="[['label' => 'Pusat Bantuan & FAQ']]" />
            <div class="mt-4 max-w-3xl space-y-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary block">Pusat Informasi & Bantuan Pasien</span>
                <h1 class="font-display text-3xl sm:text-4xl lg:text-5xl font-bold text-brand-primary tracking-tight">
                    Pertanyaan yang Sering Diajukan
                </h1>
                <p class="text-xs sm:text-sm text-text-secondary leading-relaxed max-w-2xl font-sans">
                    Informasi penting seputar prosedur reservasi treatment, konsultasi dokter, transparansi biaya, dan ketentuan keanggotaan klinik.
                </p>
            </div>
        </div>
    </section>

    {{-- Filter Toolbar (Sticky) --}}
    <section class="sticky top-16 sm:top-20 z-30 border-b border-border-default bg-surface-raised/95 py-3 shadow-none">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                {{-- Search Bar --}}
                <div class="relative flex-1 max-w-md">
                    <x-ui.icon name="search" size="xs" class="absolute left-3.5 top-3.5 sm:top-2.5 text-text-tertiary pointer-events-none" />
                    <input 
                        type="search" 
                        x-model="searchQuery" 
                        placeholder="Cari pertanyaan, reservasi, dll..." 
                        class="w-full rounded-md border border-border-control bg-surface py-2.5 sm:py-2 pl-9 pr-3 min-h-[44px] sm:min-h-0 text-base sm:text-xs text-text-primary placeholder:text-text-tertiary focus:border-border-strong focus:outline-none focus:ring-1 focus:ring-focus transition-colors"
                    />
                </div>

                {{-- Category Chips Filter --}}
                <div class="flex items-center gap-2 overflow-x-auto scrollbar-none touch-pan-x">
                    <button 
                        type="button" 
                        @click="activeCategory = 'Semua'"
                        :class="activeCategory === 'Semua' ? 'bg-brand-primary text-white font-semibold' : 'bg-surface text-text-secondary border border-border-default hover:bg-surface-muted'"
                        class="whitespace-nowrap rounded-md px-3.5 py-2 min-h-[44px] sm:min-h-0 flex items-center justify-center text-base sm:text-xs font-medium transition-colors cursor-pointer touch-manipulation"
                    >
                        Semua Kategori
                    </button>
                    @foreach($categories as $cat)
                        <button 
                            type="button" 
                            @click="activeCategory = '{{ $cat }}'"
                            :class="activeCategory === '{{ $cat }}' ? 'bg-brand-primary text-white font-semibold' : 'bg-surface text-text-secondary border border-border-default hover:bg-surface-muted'"
                            class="whitespace-nowrap rounded-md px-3.5 py-2 min-h-[44px] sm:min-h-0 flex items-center justify-center text-base sm:text-xs font-medium transition-colors cursor-pointer touch-manipulation"
                        >
                            {{ $cat }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Main Accordion List (A-10: Max 680–800px Column) --}}
    <main class="mx-auto max-w-3xl px-4 sm:px-6 pt-10 sm:pt-12 space-y-8">
        
        <div class="space-y-3">
            @foreach($faqs as $idx => $f)
                @php
                    $qText = $f->title ?? $f->question;
                    $aText = $f->body ?? $f->answer;
                    $category = $f->category;
                @endphp
                <div 
                    x-data="{ 
                        expanded: false,
                        itemData: {
                            question: @js($qText),
                            answer: @js($aText),
                            category: @js($category)
                        }
                    }"
                    x-show="matchesFaq(itemData)"
                    class="rounded-lg border border-border-default bg-surface-raised transition-colors"
                >
                    <button
                        type="button"
                        @click="expanded = !expanded"
                        :aria-expanded="expanded"
                        class="w-full flex items-center justify-between p-4 sm:p-5 text-left font-sans font-semibold text-sm sm:text-base text-text-primary gap-4 focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-primary rounded-lg cursor-pointer"
                    >
                        <div class="space-y-1">
                            <span class="block text-xs font-semibold uppercase tracking-wider text-text-secondary">
                                {{ $category }}
                            </span>
                            <span>{{ $qText }}</span>
                        </div>
                        <div class="shrink-0 text-text-muted transition-transform duration-200" :class="{ 'rotate-180': expanded }">
                            <x-ui.icon name="chevron-down" size="sm" />
                        </div>
                    </button>

                    <div 
                        x-show="expanded" 
                        x-collapse 
                        class="border-t border-border-default px-4 sm:px-5 py-4 text-xs sm:text-sm text-text-secondary leading-relaxed font-sans"
                    >
                        {!! nl2br(e($aText)) !!}
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Form: Ajukan Pertanyaan --}}
        <section class="rounded-lg border border-border-default bg-surface-raised p-6 sm:p-8 space-y-4">
            <div class="text-center max-w-xl mx-auto">
                <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary">Layanan Pertanyaan Pasien</span>
                <h2 class="mt-1 font-sans text-lg sm:text-xl font-bold text-text-primary">Ajukan Pertanyaan Baru</h2>
                <p class="mt-1.5 text-xs sm:text-sm text-text-secondary font-sans">
                    Pertanyaan Anda akan ditinjau oleh tim medis klinik dan dapat dipublikasikan untuk membantu pasien lainnya.
                </p>
            </div>

            @if(session('faq_question_success'))
                <div role="status" class="rounded-md border border-border-default bg-surface-muted p-4 text-xs font-medium text-text-primary">
                    {{ session('faq_question_success') }}
                </div>
            @endif

            <form action="{{ route('faq.questions.store') }}" method="POST" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="faq-question-category" class="mb-1 block text-xs font-semibold text-text-primary">Kategori Pertanyaan</label>
                    <select
                        id="faq-question-category"
                        name="category"
                        required
                        class="w-full rounded-md border border-border-default bg-surface px-3 py-2 text-xs sm:text-sm text-text-primary focus:border-border-default focus:outline-none focus:ring-1 focus:ring-focus"
                    >
                        <option value="">Pilih topik pertanyaan...</option>
                        @foreach($questionCategories as $category)
                            <option value="{{ $category }}" @selected(old('category') === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                    @error('category')
                        <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="faq-question" class="mb-1 block text-xs font-semibold text-text-primary">Pertanyaan Anda</label>
                    <textarea
                        id="faq-question"
                        name="question"
                        rows="3"
                        minlength="5"
                        maxlength="1000"
                        required
                        placeholder="Tuliskan pertanyaan seputar layanan, keluhan kulit, produk, atau jadwal reservasi..."
                        class="w-full rounded-md border border-border-default bg-surface px-3 py-2 text-xs sm:text-sm text-text-primary placeholder:text-text-muted focus:border-border-default focus:outline-none focus:ring-1 focus:ring-focus leading-relaxed"
                    >{{ old('question') }}</textarea>
                    @error('question')
                        <p class="mt-1 text-xs text-danger">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-2 border-t border-border-default">
                    <p class="text-xs text-text-muted">Jawaban akan diverifikasi terlebih dahulu sebelum diterbitkan.</p>
                    <x-ui.button type="submit" variant="primary" size="sm">
                        Kirim Pertanyaan
                    </x-ui.button>
                </div>
            </form>
        </section>

        {{-- Still Have Questions CTA --}}
        <section class="rounded-lg border border-border-default bg-surface-raised p-6 sm:p-8 text-center space-y-3">
            <h3 class="font-sans text-base sm:text-lg font-bold text-text-primary">Masih Membutuhkan Bantuan Langsung?</h3>
            <p class="text-xs sm:text-sm text-text-secondary max-w-md mx-auto font-sans">
                Tim admin kami siap menjawab pertanyaan Anda secara langsung melalui sambungan WhatsApp.
            </p>
            <div class="pt-2">
                <x-ui.button 
                    variant="whatsapp" 
                    size="md" 
                    href="{{ $generalWaUrl }}" 
                    target="_blank" 
                    rel="noopener"
                    iconLeft="whatsapp"
                    class="font-semibold text-xs sm:text-sm px-5 py-2.5"
                >
                    Chat Admin via WhatsApp
                </x-ui.button>
            </div>
        </section>
    </main>
</div>
@endsection
