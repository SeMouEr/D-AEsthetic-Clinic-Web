<div 
    x-data="{
        open: false,
        treatment: '',
        treatmentId: '',
        bookingCode: '',
        rating: 5,
        hoverRating: 0,
        review: '',
        name: '{{ auth()->user()?->name ?? 'Pasien Setia' }}',
        isAnonymous: false,
        isSubmitting: false,
        submitted: false,
        errorMessage: '',
        successMessage: '',
        tags: [
            'Pelayanan Ramah & Hangat',
            'Dokter Sangat Detail & Teliti',
            'Klinik Nyaman & Bersih',
            'Hasil Kulit Tampak Glowing',
            'Tindakan Tanpa Rasa Sakit',
            'Edukasi Skincare Sangat Jelas'
        ],
        selectedTags: [],

        openModal(detail = {}) {
            this.treatment = detail.treatment || 'Treatment Medis D\'AEsthetic';
            this.treatmentId = detail.treatment_id || '';
            this.bookingCode = detail.booking_code || '';
            this.rating = 5;
            this.hoverRating = 0;
            this.review = '';
            this.selectedTags = [];
            this.isAnonymous = false;
            this.isSubmitting = false;
            this.submitted = false;
            this.errorMessage = '';
            this.successMessage = '';
            this.open = true;
        },

        toggleTag(tag) {
            const index = this.selectedTags.indexOf(tag);
            if (index > -1) {
                this.selectedTags.splice(index, 1);
            } else {
                this.selectedTags.push(tag);
                // Optionally append tag to review if review is short
                if (this.review.trim() === '') {
                    this.review = tag + '. ';
                } else if (!this.review.includes(tag)) {
                    this.review = this.review.trim() + ' ' + tag + '. ';
                }
            }
            if (this.review.trim().length >= 5) {
                this.errorMessage = '';
            }
        },

        get ratingText() {
            const r = this.hoverRating || this.rating;
            switch(r) {
                case 5: return 'Sangat Puas & Hasil Berkilau (5/5)';
                case 4: return 'Puas & Pelayanan Nyaman (4/5)';
                case 3: return 'Cukup Baik & Sesuai Ekspektasi (3/5)';
                case 2: return 'Kurang Memuaskan (2/5)';
                case 1: return 'Perlu Evaluasi (1/5)';
                default: return 'Pilih Rating Bintang';
            }
        },

        async submitTestimonial() {
            if (!this.review || this.review.trim().length < 5) {
                this.errorMessage = 'Mohon tulis ulasan pengalaman Anda minimal 5 karakter.';
                return;
            }

            this.isSubmitting = true;
            this.errorMessage = '';

            try {
                const response = await fetch('{{ route('testimonials.store') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        name: this.name,
                        treatment: this.treatment,
                        treatment_id: this.treatmentId || null,
                        booking_code: this.bookingCode || null,
                        rating: this.rating,
                        review: this.review,
                        is_anonymous: this.isAnonymous
                    })
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    this.submitted = true;
                    this.successMessage = data.message || 'Ulasan Anda berhasil dikirim!';
                } else {
                    this.errorMessage = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Terjadi kendala saat mengirim ulasan. Silakan coba lagi.');
                }
            } catch (err) {
                // If fetch fails or network error, fallback to native submit
                this.$refs.testimonialForm.submit();
                return;
            } finally {
                this.isSubmitting = false;
            }
        }
    }"
    @open-testimonial.window="openModal($event.detail)"
    @keydown.escape.window="if(!isSubmitting) open = false"
    x-cloak
>
    <!-- Modal Backdrop with Luxury Blur -->
    <div 
        x-show="open" 
        class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-5 bg-text-primary/40 overflow-y-auto"
        x-transition:enter="ease-out duration-300"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
    >
        <!-- Modal Card Container -->
        <div 
            x-show="open"
            @click.outside="if(!isSubmitting) open = false"
            role="dialog"
            aria-modal="true"
            aria-labelledby="testimonial-modal-title"
            @keydown.tab="
                const f = $el.querySelectorAll('button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex=\'-1\'])');
                if (!f.length) return;
                const first = f[0], last = f[f.length - 1];
                if ($event.shiftKey && document.activeElement === first) { last.focus(); $event.preventDefault(); }
                else if (!$event.shiftKey && document.activeElement === last) { first.focus(); $event.preventDefault(); }
            "
            class="relative bg-surface-raised rounded-lg max-w-lg w-full overflow-hidden shadow-overlay border border-border-default my-auto text-left"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0 scale-95 translate-y-3"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 translate-y-3"
        >
            <!-- Top Header with D'AEsthetic Branding -->
            <div class="relative bg-brand-primary px-6 py-5 text-white overflow-hidden">
                <div class="relative z-10 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-white/10 border border-white/20 flex items-center justify-center text-accent shadow-none">
                            <x-ui.icon name="star" size="sm" class="text-accent fill-current" />
                        </div>
                        <div>
                            <span class="text-xs font-bold tracking-widest uppercase text-accent block">D'AEsthetic Privilege</span>
                            <h3 class="text-base sm:text-lg font-sans font-bold text-white tracking-tight">Beri Ulasan Perawatan</h3>
                        </div>
                    </div>

                    <button 
                        type="button" 
                        @click="open = false" 
                        class="p-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white/80 hover:text-white flex items-center justify-center transition-colors cursor-pointer"
                        title="Tutup Popup"
                        aria-label="Tutup"
                    >
                        <x-ui.icon name="x" size="xs" />
                    </button>
                </div>
            </div>

            <!-- SUCCESS STATE SCREEN -->
            <div x-show="submitted" class="p-8 text-center space-y-5" style="display: none;">
                <div class="w-16 h-16 rounded-full bg-success-subtle text-success border border-success/30 mx-auto flex items-center justify-center shadow-none">
                    <x-ui.icon name="check-circle" size="lg" class="text-success" />
                </div>

                <div class="space-y-1.5">
                    <h4 class="text-lg font-sans font-bold text-text-primary">Terima Kasih Banyak!</h4>
                    <p class="text-xs text-text-secondary max-w-sm mx-auto leading-relaxed" x-text="successMessage">
                        Ulasan dan apresiasi Anda sangat berarti bagi pengembangan kualitas layanan klinik kami.
                    </p>
                </div>

                <div class="p-4 rounded-lg bg-surface border border-border-default text-xs text-text-secondary max-w-sm mx-auto space-y-1">
                    <div class="flex items-center justify-center gap-1 text-warning mb-1">
                        <template x-for="i in rating" :key="i">
                            <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                            </svg>
                        </template>
                    </div>
                    <p class="font-semibold text-text-primary" x-text="treatment"></p>
                    <p class="text-text-secondary italic text-xs line-clamp-2" x-text="'&ldquo;' + review + '&rdquo;'"></p>
                </div>

                <div class="pt-2">
                    <button 
                        type="button" 
                        @click="open = false" 
                        class="px-6 py-2.5 rounded-lg text-xs font-semibold bg-brand-primary hover:bg-brand-primary-hover text-white shadow-none transition-colors cursor-pointer"
                    >
                        Tutup & Kembali
                    </button>
                </div>
            </div>

            <!-- FORM INPUT BODY -->
            <div x-show="!submitted" class="p-6 sm:p-7 space-y-5">
                <!-- Verified Treatment Pill -->
                <div class="p-3.5 rounded-lg bg-surface border border-border-default flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-brand-primary/10 text-brand-primary flex items-center justify-center shrink-0">
                            <x-ui.icon name="sparkles" size="xs" class="text-brand-primary" />
                        </div>
                        <div class="min-w-0">
                            <span class="text-xs uppercase font-bold tracking-wider text-text-secondary block">Layanan Treatment</span>
                            <h4 class="text-xs font-bold text-text-primary truncate" x-text="treatment"></h4>
                        </div>
                    </div>
                    <span class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1 rounded-sm text-xs font-semibold bg-success-subtle text-success border border-success/30">
                        <x-ui.icon name="check-circle" size="xs" class="text-success" />
                        <span>Terverifikasi</span>
                    </span>
                </div>

                <!-- Fallback Native Form for safety -->
                <form 
                    x-ref="testimonialForm" 
                    method="POST" 
                    action="{{ route('testimonials.store') }}" 
                    @submit.prevent="submitTestimonial()"
                    class="space-y-4 text-xs"
                >
                    @csrf
                    <input type="hidden" name="name" :value="name">
                    <input type="hidden" name="treatment" :value="treatment">
                    <input type="hidden" name="treatment_id" :value="treatmentId">
                    <input type="hidden" name="booking_code" :value="bookingCode">
                    <input type="hidden" name="rating" :value="rating">
                    <input type="hidden" name="is_anonymous" :value="isAnonymous ? 1 : 0">

                    <!-- 1. Star Rating Interactive Section -->
                    <div class="text-center py-2 bg-surface rounded-lg border border-border-default p-4 space-y-2">
                        <label class="block text-xs font-bold text-text-primary">
                            Tingkat Kepuasan Treatment Anda <span class="text-danger">*</span>
                        </label>
                        
                        <!-- 5 Gold Stars with Hover Micro-Animations -->
                        <div class="flex items-center justify-center gap-1.5 sm:gap-2">
                            <template x-for="star in [1, 2, 3, 4, 5]" :key="star">
                                <button
                                    type="button"
                                    @click="rating = star"
                                    @mouseenter="hoverRating = star"
                                    @mouseleave="hoverRating = 0"
                                    class="p-1 transition-all duration-150 transform focus:outline-none cursor-pointer"
                                    :title="star + ' Bintang'"
                                >
                                    <svg 
                                        class="w-8 h-8 sm:w-9 sm:h-9 transition-colors duration-150"
                                        :class="(hoverRating ? star <= hoverRating : star <= rating) ? 'text-warning drop-shadow-none' : 'text-border-control'"
                                        fill="currentColor" 
                                        viewBox="0 0 20 20"
                                    >
                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                    </svg>
                                </button>
                            </template>
                        </div>

                        <!-- Dynamic Rating Label -->
                        <div class="h-5">
                            <span 
                                class="text-xs font-semibold text-brand-primary transition-all inline-block"
                                x-text="ratingText"
                            ></span>
                        </div>
                    </div>

                    <!-- 2. Preset Impression Tags (Quick Feedback) -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-text-secondary">
                            Apa yang paling Anda sukai? <span class="text-text-muted font-normal">(Sentuh untuk memilih)</span>
                        </label>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="tag in tags" :key="tag">
                                <button
                                    type="button"
                                    @click="toggleTag(tag)"
                                    class="px-2.5 py-1 rounded-lg text-xs font-medium transition-all cursor-pointer border"
                                    :class="selectedTags.includes(tag) 
                                        ? 'bg-brand-primary text-text-inverse border-brand-primary shadow-none font-semibold' 
                                        : 'bg-surface text-text-secondary border-border-default hover:bg-surface-muted hover:border-border-default'"
                                >
                                    <span class="inline-flex items-center gap-1">
                                        <template x-if="selectedTags.includes(tag)">
                                            <x-ui.icon name="check" size="2xs" class="text-text-inverse" />
                                        </template>
                                        <template x-if="!selectedTags.includes(tag)">
                                            <x-ui.icon name="plus" size="2xs" class="text-text-secondary" />
                                        </template>
                                        <span x-text="tag"></span>
                                    </span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <!-- 3. Review Textarea -->
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-bold text-text-primary">
                                Pengalaman & Testimoni Anda <span class="text-danger">*</span>
                            </label>
                            <span class="text-xs text-text-muted" x-text="review.length + '/1000 karakter'"></span>
                        </div>
                        <textarea 
                            name="review" 
                            x-model="review"
                            @input="if (review.trim().length >= 5) errorMessage = ''"
                            required 
                            rows="4" 
                            maxlength="1000"
                            placeholder="Ceritakan bagaimana kenyamanan perawatan, keramahan dokter & terapis, serta perubahan baik yang Anda rasakan pada kulit Anda..."
                            class="w-full rounded-lg border border-border-control bg-surface p-3 text-xs text-text-primary focus:outline-none focus:border-brand-primary placeholder:text-text-muted leading-relaxed shadow-none"
                        ></textarea>
                    </div>

                    <!-- 4. Anonymous Toggle & Customer Info -->
                    <div class="p-3 rounded-lg bg-surface-muted/60 border border-border-default flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-full bg-brand-primary text-brand-accent flex items-center justify-center font-bold text-xs font-sans shrink-0">
                                {{ strtoupper(substr(auth()->user()?->name ?? 'P', 0, 1)) }}
                            </div>
                            <div>
                                <span class="text-xs font-semibold text-text-primary block" x-text="isAnonymous ? (name.charAt(0).toUpperCase() + '*** (Member)') : name"></span>
                                <span class="text-xs text-text-secondary">Privilege Member D'AEsthetic</span>
                            </div>
                        </div>

                        <label class="flex items-center gap-2 cursor-pointer select-none">
                            <input 
                                type="checkbox" 
                                x-model="isAnonymous" 
                                class="w-4 h-4 rounded text-text-primary border-border-default focus:ring-brand-primary cursor-pointer"
                            >
                            <span class="text-xs text-text-secondary font-medium">Samarkan Nama</span>
                        </label>
                    </div>

                    <!-- Error Alert tepat di atas tombol kirim ulasan -->
                    <div x-show="errorMessage" x-cloak role="alert" class="p-3 bg-danger-subtle border border-danger/30 text-danger rounded-lg text-xs flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <x-ui.icon name="alert-triangle" size="xs" class="text-danger shrink-0" />
                            <span class="font-medium leading-snug" x-text="errorMessage"></span>
                        </div>
                        <button type="button" @click="errorMessage = ''" class="text-danger/70 hover:text-danger text-base leading-none cursor-pointer px-1" aria-label="Tutup pesan">&times;</button>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-border-subtle">
                        <button 
                            type="button" 
                            @click="open = false" 
                            :disabled="isSubmitting"
                            class="px-4 py-2.5 rounded-lg text-xs font-semibold text-text-secondary hover:bg-surface-muted transition-colors cursor-pointer"
                        >
                            Batal
                        </button>
                        <button 
                            type="submit" 
                            :disabled="isSubmitting"
                            class="px-5 py-2.5 rounded-lg text-xs font-semibold bg-brand-primary hover:bg-brand-primary-hover disabled:opacity-50 text-white shadow-none hover:shadow transition-all inline-flex items-center gap-2 cursor-pointer"
                        >
                            <template x-if="isSubmitting">
                                <svg class="animate-spin w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                            </template>
                            <svg x-show="!isSubmitting" class="w-3.5 h-3.5 text-warning" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M10.894 2.553a1 1 0 00-1.788 0l-7 14a1 1 0 001.169 1.409l5-1.429A1 1 0 009 15.571V11a1 1 0 112 0v4.571a1 1 0 00.725.962l5 1.428a1 1 0 001.17-1.408l-7-14z"/>
                            </svg>
                            <span x-text="isSubmitting ? 'Mengirim Ulasan...' : 'Kirim Ulasan Sekarang'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
