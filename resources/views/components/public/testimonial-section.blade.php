@props(['testimonials' => []])

@if(!empty($testimonials) && count($testimonials) > 0 || session('testimonial_success') || session('testimonial_submitted'))
<section data-lazy-section
    id="testimonials"
    x-data="{
        showModal: false,
        treatmentSearch: '',
        treatmentOptions: [],
        selectedTreatmentId: '',
        treatmentDropdownOpen: false,
        treatmentLoading: false,
        treatmentSearchTimer: null,
        searchTreatments() {
            clearTimeout(this.treatmentSearchTimer);
            this.selectedTreatmentId = '';
            this.treatmentDropdownOpen = true;

            if (this.treatmentSearch.trim().length < 1) {
                this.treatmentOptions = [];
                return;
            }

            this.treatmentLoading = true;
            this.treatmentSearchTimer = setTimeout(async () => {
                try {
                    const response = await fetch('{{ route('testimonials.treatments.search') }}?q=' + encodeURIComponent(this.treatmentSearch), {
                        headers: { Accept: 'application/json' }
                    });
                    this.treatmentOptions = response.ok ? await response.json() : [];
                } catch (error) {
                    this.treatmentOptions = [];
                } finally {
                    this.treatmentLoading = false;
                }
            }, 250);
        },
        chooseTreatment(treatment) {
            this.treatmentSearch = treatment.name;
            this.selectedTreatmentId = treatment.id;
            this.treatmentDropdownOpen = false;
        }
    }"
    class="py-14 sm:py-16 lg:py-20 bg-surface-raised border-b border-border-subtle scroll-mt-20"
>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-6 border-b border-border-subtle">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-text-secondary block">Bukti Sosial Nyata</span>
                <h2 class="font-display font-bold text-2xl sm:text-3xl text-brand-primary mt-1">Ulasan & Pengalaman Pasien</h2>
                <p class="text-xs sm:text-sm text-text-secondary mt-1 max-w-2xl">Cerita langsung dari pasien yang telah menjalani perawatan medis di klinik kami.</p>
            </div>
            <div class="shrink-0">
                <x-ui.button variant="secondary" size="sm" @click="showModal = true" iconLeft="sparkles" class="min-h-[44px] sm:min-h-0 w-full sm:w-auto">
                    Tulis Ulasan Perawatan
                </x-ui.button>
            </div>
        </div>

        @if(session('testimonial_success'))
            <div class="mt-6 rounded-md bg-success-subtle border border-success/30 p-4 text-success text-xs sm:text-sm flex items-center gap-3">
                <x-ui.icon name="check" size="sm" class="text-success shrink-0" />
                <p>{{ session('testimonial_success') }}</p>
            </div>
        @endif

        @if(session('testimonial_submitted'))
            @php
                $submittedTestimonial = session('testimonial_submitted');
            @endphp
            <div class="mt-4 rounded-lg border border-border-default bg-surface-raised p-4 sm:p-5">
                <div class="flex items-start gap-3">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-success-subtle text-success">
                        <x-ui.icon name="check" size="xs" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-semibold text-text-primary">Preview ulasan yang dikirim</p>
                        <p class="mt-0.5 text-xs text-text-secondary">Ulasan ini akan ditinjau dan ditampilkan setelah verifikasi klinik.</p>

                        <div class="mt-3 rounded-md border border-border-subtle bg-surface-muted/40 p-3.5 space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <p class="text-xs font-bold text-text-primary">{{ $submittedTestimonial['name'] }}</p>
                                    <p class="text-xs text-text-secondary">{{ $submittedTestimonial['treatment'] }}</p>
                                </div>
                                <div class="flex items-center gap-0.5 text-warning" aria-label="Rating {{ $submittedTestimonial['rating'] }} dari 5">
                                    @for($i = 1; $i <= 5; $i++)
                                        <x-ui.icon name="star" size="xs" :solid="$i <= $submittedTestimonial['rating']" />
                                    @endfor
                                </div>
                            </div>
                            <p class="text-xs text-text-secondary italic">“{{ $submittedTestimonial['review'] }}”</p>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="mt-8 grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-5">
            @foreach($testimonials as $testimonial)
            @php
                $rating = (float)($testimonial['rating'] ?? 5);
                $reviewText = $testimonial['review'] ?? 'Pelayanan sangat profesional dan hasilnya nyata terasa.';
                $isLongReview = mb_strlen($reviewText) > 75;
            @endphp
            <div 
                x-data="{ expanded: false }"
                class="rounded-lg p-3 sm:p-5 flex flex-col justify-between gap-3 sm:gap-4 transition-all duration-200"
                :class="expanded 
                    ? 'bg-surface-raised border border-brand-primary/50 ring-1 ring-brand-primary/20 shadow-none' 
                    : 'bg-surface-raised border border-border-default hover:border-border-strong'"
            >
                <div class="space-y-2 sm:space-y-2.5">
                    <div class="flex items-center justify-between gap-1.5 flex-wrap">
                        <div class="flex items-center gap-0.5 text-warning">
                            @for($i = 0; $i < 5; $i++)
                                <x-ui.icon 
                                    name="star" 
                                    size="xs" 
                                    :solid="$i < $rating" 
                                />
                            @endfor
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span 
                                x-show="expanded" 
                                x-cloak 
                                class="inline-flex items-center px-1 py-0.5 rounded text-xs font-semibold bg-brand-primary/10 text-brand-primary border border-brand-primary/20 leading-none"
                            >
                                Terbuka
                            </span>
                            <span class="font-mono text-xs font-semibold text-text-secondary tabular-nums">
                                {{ number_format($rating, 1) }}
                            </span>
                        </div>
                    </div>

                    <div>
                        <blockquote 
                            :class="expanded ? '' : 'line-clamp-4 sm:line-clamp-5'"
                            class="text-xs sm:text-sm text-text-secondary leading-relaxed italic transition-all"
                        >
                            “{{ $reviewText }}”
                        </blockquote>
                        @if($isLongReview)
                        <div class="mt-1.5 flex items-center">
                            <button 
                                type="button" 
                                @click="expanded = !expanded"
                                style="font-size: 11px; line-height: 1;"
                                class="inline-flex items-center gap-1 text-xs font-medium transition-colors cursor-pointer focus:outline-none select-none hover:underline"
                                :class="expanded 
                                    ? 'text-brand-primary font-semibold' 
                                    : 'text-brand-primary/85 hover:text-brand-primary'"
                            >
                                <span x-text="expanded ? 'Tutup ulasan' : 'Selengkapnya'"></span>
                                <svg 
                                    class="w-2.5 h-2.5 transition-transform duration-200" 
                                    style="width: 10px; height: 10px;"
                                    :class="expanded ? 'rotate-180 text-brand-primary' : 'text-brand-primary/70'" 
                                    fill="none" 
                                    stroke="currentColor" 
                                    viewBox="0 0 24 24"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                        </div>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-2.5 pt-2.5 sm:pt-3 border-t border-border-subtle">
                    <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-selection text-brand-primary font-bold text-xs flex items-center justify-center shrink-0">
                        {{ strtoupper(substr($testimonial['name'] ?? 'P', 0, 1)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-1 flex-wrap">
                            <p class="text-xs sm:text-[13px] font-semibold text-text-primary truncate">{{ $testimonial['name'] ?? 'Pasien' }}</p>
                            @if(!empty($testimonial['date']))
                                <span class="text-xs text-text-tertiary font-mono shrink-0 hidden min-[360px]:inline">{{ $testimonial['date'] }}</span>
                            @endif
                        </div>
                        @if(!empty($testimonial['treatment']))
                            <p class="text-xs text-text-secondary truncate">{{ $testimonial['treatment'] }}</p>
                        @endif
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        {{-- Call to action to submit review (padded for mobile floating buttons) --}}
        <div class="mt-10 sm:mt-12 text-center pb-4">
            <button 
                type="button" 
                @click="showModal = true"
                class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-lg text-xs sm:text-sm font-bold bg-surface-raised border border-border-default text-text-primary hover:bg-surface-muted shadow-none transition-colors cursor-pointer min-h-[44px]"
            >
                <x-ui.icon name="edit-3" size="xs" class="text-brand-accent" />
                <span>Bagikan Pengalaman Perawatan Anda</span>
            </button>
        </div>
    </div>

    {{-- Testimonial Submission Modal (Responsive Bottom Sheet on Mobile) --}}
    <div 
        x-show="showModal" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-text-primary/40 flex items-end sm:items-center justify-center p-0 sm:p-4"
    >
        <div 
            @click.outside="showModal = false"
            class="bg-surface-raised rounded-t-lg sm:rounded-lg max-w-lg w-full p-5 sm:p-8 shadow-overlay border border-border-default space-y-4 sm:space-y-5 text-left max-h-[90dvh] overflow-y-auto"
        >
            <div class="flex items-center justify-between border-b border-border-default pb-3">
                <div>
                    <h3 class="font-display text-lg font-bold text-text-primary">Kirim Ulasan Pasien</h3>
                    <p class="text-xs text-text-secondary">Ceritakan pengalaman Anda merawat kulit bersama {{ $clinicContact['owner'] }}.</p>
                </div>
                <button type="button" @click="showModal = false" class="p-1.5 rounded-lg text-text-secondary hover:bg-surface-muted transition-colors min-h-[44px] min-w-[44px] flex items-center justify-center" aria-label="Tutup modal">
                    <x-ui.icon name="x" size="xs" />
                </button>
            </div>

            <form action="{{ route('testimonials.store') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Nama Lengkap *</label>
                    <input 
                        type="text" 
                        name="name" 
                        required 
                        value="{{ auth()->check() ? auth()->user()->name : '' }}" 
                        placeholder="Contoh: Nadia Putri" 
                        class="w-full rounded-lg border border-border-control bg-surface p-2.5 text-base sm:text-xs text-text-primary focus:outline-none focus:border-brand-primary min-h-[44px] sm:min-h-0" 
                    />
                </div>

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Perawatan yang Dijalani</label>
                    <div class="relative">
                        <input
                            type="text"
                            name="treatment"
                            x-model="treatmentSearch"
                            @input="searchTreatments()"
                            @focus="treatmentDropdownOpen = treatmentSearch.length > 0"
                            @keydown.escape="treatmentDropdownOpen = false"
                            autocomplete="off"
                            placeholder="Ketik nama treatment..."
                            class="w-full rounded-lg border border-border-control bg-surface p-2.5 text-base sm:text-xs text-text-primary focus:outline-none focus:border-brand-primary min-h-[44px] sm:min-h-0"
                        />
                        <input type="hidden" name="treatment_id" x-model="selectedTreatmentId" />

                        <div
                            x-show="treatmentDropdownOpen"
                            x-cloak
                            @click.outside="treatmentDropdownOpen = false"
                            class="absolute left-0 right-0 top-full z-10 mt-1 max-h-48 overflow-y-auto rounded-lg border border-border-default bg-surface-raised shadow-overlay"
                        >
                            <div x-show="treatmentLoading" class="px-3 py-2.5 text-xs text-text-secondary">Mencari treatment...</div>
                            <template x-for="treatment in treatmentOptions" :key="treatment.id">
                                <button
                                    type="button"
                                    @click="chooseTreatment(treatment)"
                                    class="block w-full px-3 py-2.5 text-left text-xs sm:text-sm text-text-secondary hover:bg-surface-muted min-h-[44px] flex items-center"
                                    x-text="treatment.name"
                                ></button>
                            </template>
                            <div x-show="!treatmentLoading && treatmentSearch.length > 0 && treatmentOptions.length === 0" class="px-3 py-2.5 text-xs text-text-secondary">
                                Treatment tidak ditemukan.
                            </div>
                        </div>
                    </div>
                    <p class="mt-1 text-xs text-text-secondary">Pilih treatment dari daftar yang terdaftar di klinik.</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Rating Kepuasan *</label>
                    <select name="rating" required class="w-full rounded-lg border border-border-control bg-surface p-2.5 text-base sm:text-xs text-text-primary focus:outline-none focus:border-brand-primary min-h-[44px] sm:min-h-0">
                        <option value="5">5 Bintang (Sangat Memuaskan)</option>
                        <option value="4">4 Bintang (Puas)</option>
                        <option value="3">3 Bintang (Cukup)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Ulasan / Testimoni Anda *</label>
                    <textarea 
                        name="review" 
                        required 
                        rows="4" 
                        placeholder="Bagaimana pelayanan dokter, kenyamanan klinik, dan hasil pada kulit Anda?" 
                        class="w-full rounded-lg border border-border-control bg-surface p-2.5 text-base sm:text-xs text-text-primary focus:outline-none focus:border-brand-primary"
                    ></textarea>
                </div>

                <p class="text-xs text-text-secondary">
                    * Ulasan Anda akan ditinjau oleh tim kami terlebih dahulu sebelum ditampilkan di halaman publik.
                </p>

                <div class="flex flex-col-reverse sm:flex-row justify-end gap-2.5 pt-3 border-t border-border-default">
                    <button type="button" @click="showModal = false" class="w-full sm:w-auto px-4 py-2.5 rounded-lg text-xs sm:text-sm font-semibold text-text-secondary hover:bg-surface-muted min-h-[44px] flex items-center justify-center">Batal</button>
                    <button type="submit" class="w-full sm:w-auto px-5 py-2.5 rounded-lg text-xs sm:text-sm font-semibold bg-brand-primary text-white hover:bg-brand-primary-hover shadow-none min-h-[44px] flex items-center justify-center cursor-pointer">Kirim Ulasan</button>
                </div>
            </form>
        </div>
    </div>
</section>
@endif
