@extends('components.layouts.public')

@section('content')
{{-- Page Header --}}
<section class="border-b border-border-default bg-surface-muted py-8 sm:py-12">
    <div class="mx-auto max-w-4xl px-4 text-center sm:px-6">
        <p class="text-xs font-semibold uppercase tracking-wider text-text-muted">Reservasi Mandiri &bull; D'AEsthetic Clinic</p>
        <h1 class="mt-2 font-sans text-2xl sm:text-3xl md:text-4xl font-bold text-text-primary tracking-tight">Booking Jadwal Perawatan</h1>
        <p class="mx-auto mt-2.5 max-w-2xl text-xs sm:text-sm leading-relaxed text-text-secondary font-sans">
            Pilih layanan treatment estetika, tanggal kunjungan, serta jam operasional yang sesuai. Pengajuan booking Anda akan berstatus <strong>Pending</strong> hingga diverifikasi oleh tim admin klinik.
        </p>
    </div>
</section>

{{-- Booking Wizard Main Section --}}
<section 
    class="bg-surface pt-6 pb-24 sm:pt-10 lg:pb-10" 
    x-data="bookingWizard(@js($treatments), @js($products), @js($preselected), @js($userProfile ?? null), @js($bookingSlots ?? null), @js($userPoints ?? 0), @js($pointRedemption ?? null), @js($loyaltyPolicy ?? null))"
>
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
        {{-- ============================================================ --}}
        {{-- STEPPER PROGRESS HEADER (Guide F10)                         --}}
        {{-- ============================================================ --}}
        <div class="mb-6 rounded-lg border border-border-default bg-surface-raised p-4 sm:p-5" role="progressbar" :aria-valuenow="step + 1" aria-valuemin="1" aria-valuemax="6" :aria-label="'Progres booking: Langkah ' + (step + 1) + ' dari 6'">
            <div class="flex items-center justify-between text-xs sm:text-sm font-semibold text-text-primary mb-2">
                <div class="flex items-center gap-2">
                    <span class="text-xs uppercase tracking-wider text-text-muted font-bold">Langkah <span x-text="step + 1"></span> dari 6:</span>
                    <strong class="text-brand-primary font-bold" x-text="steps[step]"></strong>
                </div>
                <span class="text-xs font-mono text-text-secondary tabular-nums" x-text="Math.round(((step + 1) / 6) * 100) + '%'"></span>
            </div>
            
            {{-- Hairline 2px progress bar --}}
            <div class="h-1 w-full bg-border-subtle rounded-full overflow-hidden mb-3">
                <div 
                    class="h-full bg-brand-primary transition-all duration-300 ease-out" 
                    :style="'width:' + (((step + 1) / 6) * 100) + '%'"
                ></div>
            </div>

            {{-- Stepper Navigation (Desktop/Tablet) --}}
            <ol class="hidden md:flex items-center justify-between gap-1 pt-2 border-t border-border-subtle">
                <template x-for="(label, index) in steps" :key="label">
                    <li class="flex flex-1 items-center last:flex-none">
                        <button 
                            type="button" 
                            @click="goTo(index)" 
                            :disabled="index > step" 
                            class="flex items-center gap-2 text-left disabled:cursor-not-allowed group transition-colors py-1 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary rounded-sm"
                            :aria-current="index === step ? 'step' : null"
                        >
                            <span 
                                class="flex h-6 w-6 items-center justify-center rounded-sm border text-xs font-bold transition-colors" 
                                :class="index < step 
                                    ? 'border-brand-primary bg-brand-primary text-text-inverse' 
                                    : (index === step 
                                        ? 'border-brand-primary bg-surface text-brand-primary ring-2 ring-brand-primary/10' 
                                        : 'border-border-default bg-surface text-text-muted group-hover:border-border-strong')"
                            >
                                <span x-show="index >= step" x-text="index + 1"></span>
                                <x-ui.icon name="check" size="2xs" x-show="index < step" x-cloak />
                            </span>
                            <span 
                                class="text-xs font-semibold transition-colors" 
                                :class="index <= step ? 'text-text-primary' : 'text-text-muted'" 
                                x-text="label"
                            ></span>
                        </button>
                        <span class="mx-2 h-px flex-1 bg-border-subtle last:hidden"></span>
                    </li>
                </template>
            </ol>
        </div>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
            {{-- MAIN CONTENT AREA (Left Column) --}}
            <div class="min-w-0 rounded-lg border border-border-default bg-surface-raised p-4 sm:p-7">
                
                {{-- -------------------------------------------------------- --}}
                {{-- STEP 0: PILIH PERAWATAN & PRODUK (F3, F4)               --}}
                {{-- -------------------------------------------------------- --}}
                <div x-show="step === 0" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-border-subtle">
                        <div>
                            <h2 class="font-sans text-xl sm:text-2xl font-bold text-text-primary">Pilih Layanan &amp; Produk</h2>
                            <p class="mt-1 text-xs sm:text-sm text-text-secondary font-sans">
                                Pilih minimal satu tindakan medis treatment. Anda juga dapat menambahkan produk skincare untuk diambil saat kunjungan.
                            </p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <template x-if="data.treatments.length > 0">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-sm text-xs font-bold bg-brand-primary text-text-inverse">
                                    <span x-text="data.treatments.length"></span> Treatment
                                </span>
                            </template>
                            <template x-if="data.products.length > 0">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-sm text-xs font-bold bg-surface-muted text-text-primary border border-border-subtle">
                                    <span x-text="data.products.length"></span> Produk
                                </span>
                            </template>
                        </div>
                    </div>

                    {{-- Segmented Catalog Tabs (D8 Underline Format) --}}
                    <div class="mt-4 border-b border-border-default">
                        <nav role="tablist" aria-label="Tab katalog booking" class="flex gap-2">
                            <button 
                                type="button" 
                                role="tab"
                                :aria-selected="activeCatalogTab === 'treatments'"
                                @click="activeCatalogTab = 'treatments'"
                                class="min-h-[44px] px-4 py-2.5 border-b-2 font-semibold text-xs sm:text-sm transition-colors cursor-pointer flex items-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary rounded-t-sm"
                                :class="activeCatalogTab === 'treatments' ? 'border-brand-primary text-text-primary font-bold' : 'border-transparent text-text-secondary hover:text-text-primary hover:border-border-subtle'"
                            >
                                <x-ui.icon name="sparkles" size="xs" />
                                <span>Treatment Medis</span>
                                <span class="px-1.5 py-0.5 rounded-sm text-xs font-mono tabular-nums leading-none" :class="activeCatalogTab === 'treatments' ? 'bg-brand-primary text-text-inverse' : 'bg-surface-muted text-text-muted'" x-text="treatments.length"></span>
                            </button>

                            <button 
                                type="button" 
                                role="tab"
                                :aria-selected="activeCatalogTab === 'products'"
                                @click="activeCatalogTab = 'products'"
                                class="min-h-[44px] px-4 py-2.5 border-b-2 font-semibold text-xs sm:text-sm transition-colors cursor-pointer flex items-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary rounded-t-sm"
                                :class="activeCatalogTab === 'products' ? 'border-brand-primary text-text-primary font-bold' : 'border-transparent text-text-secondary hover:text-text-primary hover:border-border-subtle'"
                            >
                                <x-ui.icon name="shopping-bag" size="xs" />
                                <span>Produk Skincare</span>
                                <template x-if="data.products.length > 0">
                                    <span class="px-1.5 py-0.5 rounded-sm text-xs font-mono font-bold tabular-nums leading-none bg-brand-primary text-text-inverse" x-text="data.products.length"></span>
                                </template>
                            </button>
                        </nav>
                    </div>

                    {{-- Tab 1: Treatments Catalog --}}
                    <div x-show="activeCatalogTab === 'treatments'">
                        <div class="relative mt-4">
                            <span class="sr-only">Cari treatment</span>
                            <x-ui.icon name="search" size="xs" class="absolute left-3.5 top-3.5 text-text-muted pointer-events-none" />
                            <input 
                                x-model="search" 
                                type="search" 
                                class="w-full min-h-[44px] rounded-md border border-border-default bg-surface py-2.5 pl-10 pr-4 text-base sm:text-sm text-text-primary placeholder:text-text-muted focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-secondary transition-colors" 
                                placeholder="Cari nama layanan treatment..."
                            >
                        </div>

                        <p x-show="errors.treatment" x-text="errors.treatment" class="mt-3 text-xs font-semibold text-danger"></p>

                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            <template x-for="item in filteredTreatments" :key="item.slug">
                                <div 
                                    @click="toggleTreatment(item)" 
                                    @keydown.enter.prevent="toggleTreatment(item)"
                                    @keydown.space.prevent="toggleTreatment(item)"
                                    role="button"
                                    tabindex="0"
                                    :aria-pressed="isSelected(item)"
                                    class="rounded-lg border p-3.5 text-left transition-colors cursor-pointer relative flex flex-col justify-between focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary" 
                                    :class="isSelected(item) ? 'border-brand-primary bg-surface ring-1 ring-brand-primary' : 'border-border-default bg-surface hover:border-border-strong'"
                                >
                                    <div>
                                        <div class="flex gap-3">
                                            <img :src="item.image || '/images/placeholder/treatment.jpg'" :alt="item.name" class="h-16 w-16 rounded-md object-cover shrink-0 border border-border-subtle bg-surface-muted" onerror="this.src='/images/placeholder/treatment.jpg'; this.onerror=null;" loading="lazy" decoding="async">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center justify-between gap-1">
                                                    <p class="text-xs font-semibold uppercase tracking-wider text-text-muted truncate" x-text="item.category"></p>
                                                    <span 
                                                        x-show="isSelected(item)" 
                                                        class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-sm text-xs font-bold bg-brand-primary text-text-inverse shrink-0"
                                                    >
                                                        <x-ui.icon name="check" size="2xs" />
                                                        Dipilih
                                                    </span>
                                                </div>
                                                <h3 class="mt-0.5 text-xs sm:text-sm font-semibold text-text-primary line-clamp-1" x-text="item.name"></h3>
                                                <p class="mt-1 line-clamp-2 text-xs text-text-secondary font-sans leading-relaxed" x-text="item.description"></p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mt-3 flex items-center justify-between border-t border-border-subtle pt-2.5">
                                        <div>
                                            <p x-show="item.promo_price" class="text-xs text-text-muted line-through tabular-nums" x-text="'Rp ' + Number(item.price).toLocaleString('id-ID')"></p>
                                            <p class="text-xs sm:text-sm font-bold text-text-primary tabular-nums" x-text="'Rp ' + Number(item.promo_price || item.price).toLocaleString('id-ID')"></p>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs text-text-secondary flex items-center gap-1">
                                                <x-ui.icon name="clock" size="xs" class="text-text-muted" />
                                                <span class="tabular-nums" x-text="item.duration"></span> mnt
                                            </span>
                                            <button 
                                                type="button" 
                                                class="min-h-[44px] px-4 py-2 rounded-md text-xs font-semibold transition-colors cursor-pointer"
                                                :class="isSelected(item) ? 'bg-danger-subtle text-danger border border-danger/30 hover:bg-danger/20' : 'bg-brand-primary text-text-inverse hover:bg-brand-primary/90'"
                                                x-text="isSelected(item) ? 'Hapus' : 'Pilih'"
                                            ></button>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                        <p x-show="filteredTreatments.length === 0" class="py-8 text-center text-xs text-text-secondary font-sans">Tidak ada treatment yang cocok dengan kata kunci pencarian Anda.</p>

                        {{-- Homecare Recommendation Banner --}}
                        <div class="mt-6 rounded-lg border border-border-default bg-surface p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-md bg-surface-muted text-brand-primary flex items-center justify-center shrink-0 border border-border-subtle">
                                    <x-ui.icon name="shopping-bag" size="sm" />
                                </div>
                                <div>
                                    <h4 class="text-xs font-bold text-text-primary">Lengkapi Perawatan Kulit di Rumah</h4>
                                    <p class="text-xs text-text-secondary font-sans">Tambahkan produk skincare resmi klinik untuk diambil saat jadwal kedatangan.</p>
                                </div>
                            </div>
                            <x-ui.button 
                                variant="secondary"
                                size="sm"
                                type="button" 
                                @click="activeCatalogTab = 'products'" 
                                class="min-h-[44px] shrink-0 font-semibold"
                            >
                                <span>Lihat Skincare</span>
                                <x-ui.icon name="arrow-right" size="xs" />
                            </x-ui.button>
                        </div>
                    </div>

                    {{-- Tab 2: Products Catalog --}}
                    <div x-show="activeCatalogTab === 'products'" x-cloak>
                        <div class="mt-4 rounded-md border border-border-default bg-surface-muted p-3.5 text-xs text-text-secondary flex items-start gap-2.5 font-sans leading-relaxed">
                            <x-ui.icon name="info" size="xs" class="text-brand-primary shrink-0 mt-0.5" />
                            <div>
                                <strong class="text-text-primary font-semibold">Produk Skincare:</strong> Produk yang Anda tambahkan akan disiapkan kasir klinik untuk diambil saat kunjungan dan tidak menambah durasi ruangan treatment.
                            </div>
                        </div>

                        <div class="relative mt-4">
                            <span class="sr-only">Cari produk</span>
                            <x-ui.icon name="search" size="xs" class="absolute left-3.5 top-3.5 text-text-muted pointer-events-none" />
                            <input 
                                x-model="productSearch" 
                                type="search" 
                                class="w-full min-h-[44px] rounded-md border border-border-default bg-surface py-2.5 pl-10 pr-4 text-base sm:text-sm text-text-primary placeholder:text-text-muted focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-secondary transition-colors" 
                                placeholder="Cari nama produk skincare (sunscreen, serum, toner)..."
                            >
                        </div>

                        <div class="mt-4 grid gap-3 sm:grid-cols-2">
                            <template x-for="item in filteredProducts" :key="item.id">
                                <div 
                                    class="rounded-lg border p-3.5 text-left transition-colors relative flex flex-col justify-between" 
                                    :class="isProductSelected(item) ? 'border-brand-primary bg-surface ring-1 ring-brand-primary' : 'border-border-default bg-surface hover:border-border-strong'"
                                >
                                    <div>
                                        <div class="flex gap-3">
                                            <img :src="item.image || '/images/placeholder/product.jpg'" :alt="item.name" class="h-16 w-16 rounded-md object-cover shrink-0 border border-border-subtle bg-surface-muted" onerror="this.src='/images/placeholder/product.jpg'; this.onerror=null;" loading="lazy" decoding="async">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center justify-between gap-1">
                                                    <span class="text-xs font-semibold uppercase tracking-wider text-text-muted" x-text="item.category || 'Skincare'"></span>
                                                    <template x-if="item.size">
                                                        <span class="text-xs font-medium text-text-secondary" x-text="item.size"></span>
                                                    </template>
                                                </div>
                                                <h3 class="mt-0.5 text-xs sm:text-sm font-semibold text-text-primary line-clamp-1" x-text="item.name"></h3>
                                                <p class="mt-1 line-clamp-2 text-xs text-text-secondary font-sans leading-relaxed" x-text="item.description || 'Produk perawatan kulit resmi D\'AEsthetic Clinic.'"></p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mt-3 flex items-center justify-between border-t border-border-subtle pt-2.5">
                                        <div>
                                            <p x-show="item.promo_price" class="text-xs text-text-muted line-through tabular-nums" x-text="'Rp ' + Number(item.price).toLocaleString('id-ID')"></p>
                                            <p class="text-xs sm:text-sm font-bold text-text-primary tabular-nums" x-text="'Rp ' + Number(item.promo_price || item.price).toLocaleString('id-ID')"></p>
                                            <span class="text-xs text-text-muted" x-text="'Stok: ' + item.stock + ' pcs'"></span>
                                        </div>

                                        {{-- Quantity Stepper --}}
                                        <div>
                                            <template x-if="!isProductSelected(item)">
                                                <button 
                                                    type="button" 
                                                    @click="toggleProduct(item)" 
                                                    class="min-h-[44px] px-4 py-2 rounded-md text-xs font-semibold bg-brand-primary text-text-inverse hover:bg-brand-primary/90 transition-colors cursor-pointer"
                                                >
                                                    Tambah
                                                </button>
                                            </template>
                                            <template x-if="isProductSelected(item)">
                                                <div class="flex items-center gap-1 bg-surface-muted border border-border-default rounded-md p-1">
                                                    <button 
                                                        type="button" 
                                                        @click="decreaseProductQty(item)" 
                                                        class="min-w-[40px] min-h-[40px] rounded-sm flex items-center justify-center text-sm font-bold text-text-primary hover:bg-surface transition-colors cursor-pointer"
                                                        title="Kurangi kuantitas"
                                                        aria-label="Kurangi kuantitas"
                                                    >
                                                        -
                                                    </button>
                                                    <span class="w-8 text-center font-mono font-bold text-xs text-text-primary tabular-nums" x-text="getProductQty(item)"></span>
                                                    <button 
                                                        type="button" 
                                                        @click="increaseProductQty(item)" 
                                                        class="min-w-[40px] min-h-[40px] rounded-sm flex items-center justify-center text-sm font-bold text-text-primary hover:bg-surface transition-colors cursor-pointer"
                                                        title="Tambah kuantitas"
                                                        aria-label="Tambah kuantitas"
                                                    >
                                                        +
                                                    </button>
                                                    <button 
                                                        type="button" 
                                                        @click="removeProduct(item)" 
                                                        class="ml-1 text-danger hover:text-danger/80 min-w-[36px] min-h-[40px] flex items-center justify-center p-1 transition-colors cursor-pointer"
                                                        title="Hapus produk"
                                                        aria-label="Hapus produk"
                                                    >
                                                        <x-ui.icon name="x" size="2xs" />
                                                    </button>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                        <p x-show="filteredProducts.length === 0" class="py-8 text-center text-xs text-text-secondary font-sans">Produk tidak ditemukan.</p>

                        <div class="mt-5 pt-3 border-t border-border-subtle flex justify-start">
                            <button 
                                type="button" 
                                @click="activeCatalogTab = 'treatments'"
                                class="inline-flex min-h-[44px] items-center gap-1.5 px-3 py-2 rounded-md text-xs font-semibold text-text-secondary hover:text-text-primary hover:bg-surface-muted transition-colors cursor-pointer"
                            >
                                <x-ui.icon name="arrow-left" size="xs" />
                                <span>Kembali ke Layanan Treatment</span>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- -------------------------------------------------------- --}}
                {{-- STEP 1: PILIH TANGGAL (F9)                               --}}
                {{-- -------------------------------------------------------- --}}
                <div x-show="step === 1" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
                    <h2 class="font-sans text-xl sm:text-2xl font-bold text-text-primary">Pilih Tanggal Kunjungan</h2>
                    <p class="mt-1 text-xs sm:text-sm text-text-secondary font-sans">
                        Pilih tanggal reservasi Anda. Tanggal lampau serta hari yang tidak tersedia tidak dapat dipilih.
                    </p>
                    
                    <div class="mt-5 rounded-lg border border-border-default p-4 sm:p-5 bg-surface">
                        <div class="mb-4 flex items-center justify-between">
                            <button 
                                type="button" 
                                @click="previousMonth()" 
                                class="min-h-[44px] min-w-[44px] flex items-center justify-center rounded-md p-2 text-text-secondary hover:bg-surface-muted hover:text-text-primary transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary disabled:opacity-40" 
                                aria-label="Bulan sebelumnya"
                            >
                                <x-ui.icon name="chevron-left" size="sm" />
                            </button>
                            <h3 class="text-sm font-bold capitalize text-text-primary font-sans" x-text="monthLabel"></h3>
                            <button 
                                type="button" 
                                @click="nextMonth()" 
                                class="min-h-[44px] min-w-[44px] flex items-center justify-center rounded-md p-2 text-text-secondary hover:bg-surface-muted hover:text-text-primary transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary" 
                                aria-label="Bulan berikutnya"
                            >
                                <x-ui.icon name="chevron-right" size="sm" />
                            </button>
                        </div>

                        <div class="grid grid-cols-7 gap-1 text-center text-xs font-semibold text-text-muted pb-2 border-b border-border-subtle">
                            <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
                        </div>

                        <div class="mt-2 grid grid-cols-7 gap-1">
                            <template x-for="(day, index) in calendarDays" :key="index">
                                <div>
                                    <template x-if="day">
                                        <button 
                                            type="button" 
                                            :disabled="day.disabled" 
                                            @click="data.date = day.iso" 
                                            class="flex aspect-square w-full min-h-[44px] items-center justify-center rounded-md text-xs sm:text-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary cursor-pointer" 
                                            :class="data.date === day.iso && !day.disabled 
                                                ? 'bg-brand-primary font-bold text-text-inverse' 
                                                : (day.today && !day.disabled 
                                                    ? 'border border-brand-primary text-brand-primary font-semibold bg-surface-muted' 
                                                    : (day.disabled 
                                                        ? 'text-text-muted opacity-40 cursor-not-allowed' 
                                                        : 'text-text-primary hover:bg-surface-muted'))" 
                                            x-text="day.day"
                                        ></button>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>

                    <p x-show="data.date" class="mt-4 rounded-md bg-surface-muted border border-border-default px-3.5 py-2.5 text-xs sm:text-sm text-text-primary">
                        Tanggal Terpilih: <strong class="font-bold text-brand-primary" x-text="formatDate()"></strong>
                    </p>
                    <p x-show="errors.date" x-text="errors.date" class="mt-3 text-xs font-semibold text-danger"></p>
                </div>

                {{-- -------------------------------------------------------- --}}
                {{-- STEP 2: PILIH JAM (F9 Slot Picker)                       --}}
                {{-- -------------------------------------------------------- --}}
                <div x-show="step === 2" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
                    <h2 class="font-sans text-xl sm:text-2xl font-bold text-text-primary">Pilih Jam Kedatangan</h2>
                    <p class="mt-1 text-xs sm:text-sm text-text-secondary font-sans">
                        Jam operasional klinik setiap hari, pukul {{ \App\Models\Setting::getOperatingHours()['open'] }}–{{ \App\Models\Setting::getOperatingHours()['close'] }} WIB.
                    </p>

                    <div class="mt-5 grid grid-cols-2 gap-2.5 sm:grid-cols-3 md:grid-cols-4">
                        <template x-for="slot in slots" :key="slot">
                            <button 
                                type="button" 
                                :disabled="unavailableSlots.includes(slot)" 
                                @click="data.time = slot" 
                                class="min-h-[48px] rounded-md border px-3 py-2.5 text-xs sm:text-sm font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary cursor-pointer text-center" 
                                :class="data.time === slot 
                                    ? 'border-brand-primary bg-brand-primary text-text-inverse' 
                                    : (unavailableSlots.includes(slot) 
                                        ? 'border-border-default bg-surface-muted text-text-muted cursor-not-allowed opacity-60' 
                                        : 'border-border-default bg-surface text-text-primary hover:border-brand-primary hover:bg-surface-muted')"
                            >
                                <span class="font-mono tabular-nums" x-text="slot + ' WIB'"></span>
                                <span x-show="unavailableSlots.includes(slot)" class="mt-0.5 block text-xs font-normal text-text-muted">Tidak tersedia</span>
                            </button>
                        </template>
                    </div>
                    <p x-show="errors.time" x-text="errors.time" class="mt-3 text-xs font-semibold text-danger"></p>
                </div>

                {{-- -------------------------------------------------------- --}}
                {{-- STEP 3: INFORMASI PASIEN (Formulir Kontak)               --}}
                {{-- -------------------------------------------------------- --}}
                <form 
                    x-show="step === 3" 
                    x-cloak 
                    x-transition:enter="transition ease-out duration-200" 
                    x-transition:enter-start="opacity-0" 
                    x-transition:enter-end="opacity-100" 
                    @submit.prevent="next()" 
                    class="space-y-4"
                >
                    <div class="pb-2 border-b border-border-subtle">
                        <h2 class="font-sans text-xl sm:text-2xl font-bold text-text-primary">Data Pasien</h2>
                        <p class="mt-1 text-xs sm:text-sm text-text-secondary font-sans">Informasi kontak ini diperlukan staf admin untuk mengirimkan verifikasi booking.</p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-text-secondary">Nama Lengkap <span class="text-danger">*</span></label>
                        <input 
                            x-model="data.name" 
                            @input="data.name = data.name.replace(/[0-9]/g, '')" 
                            autocomplete="name" 
                            class="w-full min-h-[44px] rounded-md border border-border-default bg-surface px-3.5 py-2.5 text-base sm:text-sm text-text-primary placeholder:text-text-muted focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-secondary transition-colors" 
                            placeholder="Nama lengkap sesuai identitas"
                        >
                        <p x-show="errors.name" x-text="errors.name" class="mt-1 text-xs font-medium text-danger"></p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-text-secondary">Nomor WhatsApp <span class="text-danger">*</span></label>
                        <input 
                            x-model="data.whatsapp" 
                            autocomplete="tel" 
                            class="w-full min-h-[44px] rounded-md border border-border-default bg-surface px-3.5 py-2.5 text-base sm:text-sm text-text-primary placeholder:text-text-muted focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-secondary transition-colors" 
                            placeholder="08xxxxxxxxxx"
                        >
                        <p x-show="errors.whatsapp" x-text="errors.whatsapp" class="mt-1 text-xs font-medium text-danger"></p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-text-secondary">Alamat Email <span class="text-danger">*</span></label>
                        <input 
                            x-model="data.email" 
                            type="email" 
                            autocomplete="email" 
                            class="w-full min-h-[44px] rounded-md border border-border-default bg-surface px-3.5 py-2.5 text-base sm:text-sm text-text-primary placeholder:text-text-muted focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-secondary transition-colors" 
                            placeholder="email@example.com"
                        >
                        <p x-show="errors.email" x-text="errors.email" class="mt-1 text-xs font-medium text-danger"></p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-text-secondary">
                            Keluhan Kulit / Catatan untuk Dokter
                        </label>
                        <textarea 
                            x-model="data.notes" 
                            rows="3" 
                            maxlength="1000" 
                            class="w-full min-h-[88px] rounded-md border border-border-default bg-surface px-3.5 py-2.5 text-base sm:text-sm text-text-primary placeholder:text-text-muted focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-secondary transition-colors font-sans" 
                            placeholder="Contoh: keluhan kulit kusam, flek hitam, atau riwayat alergi tertentu..."
                        ></textarea>
                    </div>

                    {{-- Before Photo Section --}}
                    <div class="rounded-lg border border-border-default bg-surface p-4 space-y-3">
                        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <p class="text-xs font-bold text-text-primary">Foto Kondisi Kulit Sebelum Tindakan (Opsional)</p>
                                <p class="text-xs text-text-secondary font-sans">Membantu dokter menganalisis kondisi wajah Anda sebelum kedatangan.</p>
                            </div>
                            <span class="self-start sm:self-auto rounded-sm bg-surface-muted px-2 py-0.5 text-xs font-semibold text-brand-primary border border-border-subtle">Kerahasiaan Medis</span>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-[6rem_1fr] sm:items-center">
                            <div class="relative aspect-square overflow-hidden rounded-md border border-border-default bg-surface-muted" x-show="data.beforePhotoPreview" x-cloak>
                                <img :src="data.beforePhotoPreview" alt="Preview foto kondisi kulit" class="h-full w-full object-cover" decoding="async">
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <input x-ref="beforePhotoInput" type="file" accept="image/*" capture="user" class="hidden" @change="handleBeforePhotoFile($event)">
                                <button type="button" @click="$refs.beforePhotoInput.click()" class="inline-flex min-h-[44px] cursor-pointer items-center gap-1.5 rounded-md bg-surface border border-border-default px-4 py-2 text-xs font-semibold text-text-primary hover:bg-surface-muted transition-colors">
                                    <x-ui.icon name="camera" size="xs" />
                                    <span>Pilih File</span>
                                </button>
                                <button type="button" @click="openCamera()" class="inline-flex min-h-[44px] cursor-pointer items-center gap-1.5 rounded-md bg-surface border border-border-default px-4 py-2 text-xs font-semibold text-text-primary hover:bg-surface-muted transition-colors">
                                    <x-ui.icon name="camera" size="xs" />
                                    <span>Buka Kamera</span>
                                </button>
                                <button type="button" x-show="data.beforePhotoPreview" x-cloak @click="clearBeforePhoto()" class="min-h-[44px] rounded-md border border-danger/30 bg-danger-subtle px-3 py-2 text-xs font-semibold text-danger transition-colors hover:bg-danger/20 cursor-pointer">
                                    Hapus
                                </button>
                                <p x-show="!data.beforePhotoPreview" class="text-xs text-text-muted">Boleh dilewati bila belum siap.</p>
                            </div>
                        </div>
                        <p x-show="errors.before_photo" x-text="errors.before_photo" class="text-xs font-medium text-danger"></p>
                    </div>

                    {{-- Camera Modal Dialog --}}
                    <div 
                        x-show="cameraOpen" 
                        x-cloak 
                        x-transition 
                        class="fixed inset-0 z-50 flex items-center justify-center bg-brand-primary/80 p-4"
                        role="dialog"
                        aria-modal="true"
                    >
                        <div class="w-full max-w-md overflow-hidden rounded-lg border border-border-default bg-surface shadow-overlay">
                            <div class="flex items-start justify-between gap-4 border-b border-border-default p-4">
                                <div>
                                    <h3 class="font-sans text-base font-bold text-text-primary">Posisikan Wajah</h3>
                                    <p class="mt-0.5 text-xs text-text-secondary font-sans">Sejajarkan wajah dengan pencahayaan ruangan yang cukup.</p>
                                </div>
                                <button type="button" @click="closeCamera()" class="text-text-muted hover:text-text-primary p-2 cursor-pointer min-h-[44px] min-w-[44px] flex items-center justify-center" aria-label="Tutup kamera">&times;</button>
                            </div>
                            <div class="relative mx-auto aspect-square max-h-[55vh] overflow-hidden bg-brand-primary">
                                <video x-ref="cameraVideo" autoplay playsinline muted class="h-full w-full object-cover scale-x-[-1]"></video>
                                <div class="pointer-events-none absolute inset-[12%] rounded-[50%] border-2 border-white/80"></div>
                            </div>
                            <p x-show="cameraError" x-text="cameraError" class="mx-4 mt-3 rounded-md bg-danger-subtle px-3 py-2 text-xs font-medium text-danger"></p>
                            <div class="flex justify-end gap-2 border-t border-border-default p-4">
                                <button type="button" @click="closeCamera()" class="min-h-[44px] rounded-md border border-border-default px-4 py-2 text-xs font-semibold text-text-secondary hover:bg-surface-muted cursor-pointer">Batal</button>
                                <x-ui.button type="button" @click="captureBeforePhoto()" ::disabled="!cameraStream" class="min-h-[44px] font-bold">Ambil Foto</x-ui.button>
                            </div>
                        </div>
                    </div>

                    @guest
                    <p class="text-xs text-text-secondary pt-1 font-sans">
                        Sudah terdaftar sebagai member? 
                        <button type="button" @click="$dispatch('open-auth-modal', { panel: 'login' })" class="font-semibold text-brand-primary hover:underline cursor-pointer">
                            Masuk akun untuk mengisi otomatis.
                        </button>
                    </p>
                    @endguest
                </form>

                {{-- -------------------------------------------------------- --}}
                {{-- STEP 4: REVIEW & SIMULASI POIN (F6, E7)                  --}}
                {{-- -------------------------------------------------------- --}}
                <div x-show="step === 4" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100">
                    <h2 class="font-sans text-xl sm:text-2xl font-bold text-text-primary">Tinjau Rincian Booking</h2>
                    <p class="mt-1 text-xs sm:text-sm text-text-secondary font-sans">Periksa kembali detail jadwal kedatangan dan perkiraan rincian biaya.</p>

                    <dl class="mt-5 divide-y divide-border-default rounded-lg border border-border-default overflow-hidden bg-surface">
                        {{-- Treatments List --}}
                        <div class="p-4 bg-surface-muted/40">
                            <div class="flex items-center justify-between mb-2">
                                <dt class="text-xs font-bold uppercase tracking-wider text-text-secondary">Layanan Treatment (<span x-text="data.treatments.length"></span> Item)</dt>
                                <span class="text-xs font-semibold text-brand-primary bg-surface px-2 py-0.5 rounded-sm border border-border-subtle" x-text="totalDuration + ' Menit'"></span>
                            </div>
                            <dd class="space-y-2">
                                <template x-for="t in data.treatments" :key="t.slug">
                                    <div class="flex items-center justify-between text-xs py-1 border-b border-border-subtle last:border-0">
                                        <div class="min-w-0 pr-2">
                                             <p class="font-semibold text-text-primary truncate" x-text="t.name"></p>
                                             <p class="text-xs text-text-muted" x-text="t.category + ' &bull; ' + t.duration + ' menit'"></p>
                                         </div>
                                         <span class="font-semibold text-text-primary shrink-0 tabular-nums" x-text="'Rp ' + Number(t.promo_price || t.price).toLocaleString('id-ID')"></span>
                                     </div>
                                 </template>
                            </dd>
                        </div>

                        {{-- Homecare Products List --}}
                        <template x-if="data.products.length > 0">
                            <div class="p-4 bg-surface-muted/20 border-t border-border-default">
                                <div class="flex items-center justify-between mb-2">
                                    <dt class="text-xs font-bold uppercase tracking-wider text-text-primary">Produk Skincare Tambahan (<span x-text="data.products.length"></span> Item)</dt>
                                </div>
                                <dd class="space-y-2">
                                    <template x-for="p in data.products" :key="p.id">
                                        <div class="flex items-center justify-between text-xs py-1 border-b border-border-subtle last:border-0">
                                            <div class="min-w-0 pr-2">
                                                <p class="font-semibold text-text-primary truncate" x-text="p.name"></p>
                                                <p class="text-xs text-text-muted" x-text="(p.size ? p.size + ' &bull; ' : '') + p.quantity + ' pcs @ Rp ' + Number(p.promo_price || p.price).toLocaleString('id-ID')"></p>
                                            </div>
                                            <span class="font-semibold text-text-primary shrink-0 tabular-nums" x-text="'Rp ' + (Number(p.promo_price || p.price) * p.quantity).toLocaleString('id-ID')"></span>
                                        </div>
                                    </template>
                                </dd>
                            </div>
                        </template>

                        {{-- Schedule & Customer --}}
                        <div class="flex min-w-0 justify-between gap-3 p-4">
                            <dt class="shrink-0 text-xs sm:text-sm text-text-secondary">Jadwal Kedatangan</dt>
                            <dd class="min-w-0 text-right text-xs sm:text-sm font-semibold text-text-primary">
                                <span x-text="formatDate()"></span>, <span class="font-mono tabular-nums" x-text="data.time + ' WIB'"></span>
                            </dd>
                        </div>

                        <div class="flex min-w-0 justify-between gap-3 p-4">
                            <dt class="shrink-0 text-xs sm:text-sm text-text-secondary">Data Pasien</dt>
                            <dd class="min-w-0 text-right text-xs sm:text-sm text-text-primary">
                                <span class="font-semibold" x-text="data.name"></span><br>
                                <span class="text-text-secondary font-mono text-xs" x-text="data.whatsapp"></span><br>
                                <span class="text-text-muted text-xs" x-text="data.email"></span>
                            </dd>
                        </div>

                        <div class="flex min-w-0 justify-between gap-3 p-4">
                            <dt class="shrink-0 text-xs sm:text-sm text-text-secondary">Subtotal Estimasi</dt>
                            <dd class="min-w-0 text-right">
                                <strong class="text-xs sm:text-sm font-semibold text-text-primary tabular-nums" x-text="'Rp ' + grossPrice.toLocaleString('id-ID')"></strong>
                            </dd>
                        </div>

                        {{-- Points Discount Breakdown --}}
                        <template x-if="usePoints && pointDiscountAmount > 0">
                            <div class="flex min-w-0 justify-between gap-3 bg-success-subtle p-4 border-t border-success/30">
                                <dt class="shrink-0 text-xs sm:text-sm font-medium text-success">
                                    Potongan Poin (<span x-text="pointsToUse"></span> Poin)
                                </dt>
                                <dd class="min-w-0 text-right text-xs sm:text-sm font-bold text-success tabular-nums" x-text="'-Rp ' + pointDiscountAmount.toLocaleString('id-ID')"></dd>
                            </div>
                        </template>

                        <div class="flex min-w-0 justify-between gap-3 p-4 bg-surface-muted/60">
                            <dt class="shrink-0 text-xs sm:text-sm font-bold text-text-primary">Total Perkiraan Bayar di Kasir</dt>
                            <dd class="min-w-0 text-right">
                                <strong class="text-base sm:text-lg font-bold text-brand-primary tabular-nums" x-text="'Rp ' + netPrice.toLocaleString('id-ID')"></strong>
                            </dd>
                        </div>

                        {{-- Points Earned --}}
                        <template x-if="loyaltyPolicy?.enabled">
                            <div class="flex min-w-0 justify-between gap-3 bg-surface p-4 border-t border-border-default">
                                <dt class="shrink-0 text-xs sm:text-sm font-medium text-text-secondary flex items-center gap-1.5">
                                    <x-ui.icon name="sparkles" size="xs" class="text-brand-primary" />
                                    Estimasi Poin Reward Baru:
                                </dt>
                                <dd class="min-w-0 text-right">
                                    <template x-if="estimatedPointsEarned > 0">
                                        <strong class="text-xs sm:text-sm font-bold text-brand-primary tabular-nums">+<span x-text="estimatedPointsEarned"></span> Poin</strong>
                                    </template>
                                    <template x-if="estimatedPointsEarned <= 0">
                                        <span class="text-xs text-text-muted">0 Poin</span>
                                    </template>
                                </dd>
                            </div>
                        </template>
                    </dl>

                    {{-- Point Redemption Simulation Widget (F6) --}}
                    <template x-if="canRedeemPoints">
                        <div class="mt-5 rounded-lg border border-border-default bg-surface p-4 sm:p-5 space-y-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-2.5">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-surface-muted text-brand-primary border border-border-subtle">
                                        <x-ui.icon name="sparkles" size="xs" />
                                    </div>
                                    <div>
                                        <h3 class="text-xs sm:text-sm font-bold text-text-primary">Tukarkan Poin Loyalitas</h3>
                                        <p class="text-xs text-text-secondary font-sans">
                                            Saldo Anda: <strong class="text-text-primary font-mono" x-text="userPoints.toLocaleString('id-ID') + ' Poin'"></strong>
                                            (Setara <span class="font-semibold text-text-primary" x-text="'Rp ' + (userPoints * (pointRedemption.exchange_rate || 1000)).toLocaleString('id-ID')"></span>)
                                        </p>
                                    </div>
                                </div>
                                <button 
                                    type="button" 
                                    @click="toggleUsePoints()" 
                                    class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary" 
                                    :class="usePoints ? 'bg-brand-primary' : 'bg-border-default'" 
                                    role="switch" 
                                    :aria-checked="usePoints"
                                >
                                    <span class="pointer-events-none inline-block h-5 w-5 transform rounded-full bg-surface transition duration-200 ease-in-out shadow-none" :class="usePoints ? 'translate-x-5' : 'translate-x-0'"></span>
                                </button>
                            </div>

                            <div x-show="usePoints" x-cloak class="border-t border-border-subtle pt-3">
                                <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="flex-1">
                                        <label for="booking_points_input" class="block text-xs font-semibold text-text-secondary">Jumlah Poin Ditukarkan</label>
                                        <p class="text-xs text-text-muted font-sans">1 Poin = Rp <span x-text="(pointRedemption.exchange_rate || 1000).toLocaleString('id-ID')"></span> &bull; Maksimal <strong x-text="maxUsablePoints.toLocaleString('id-ID') + ' poin'"></strong></p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <input 
                                            id="booking_points_input"
                                            type="number" 
                                            x-model.number="pointsToUse" 
                                            @input="onPointsInput()" 
                                            :min="pointRedemption.min_redeem" 
                                            :max="maxUsablePoints" 
                                            class="w-32 min-h-[44px] rounded-md border border-border-default bg-surface px-3 py-2 text-right font-mono text-base sm:text-sm font-bold text-text-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-secondary tabular-nums"
                                        >
                                        <button 
                                            type="button" 
                                            @click="pointsToUse = maxUsablePoints" 
                                            class="min-h-[44px] rounded-md border border-border-default bg-surface px-3.5 py-2 text-xs font-semibold text-text-secondary hover:bg-surface-muted transition-colors cursor-pointer"
                                        >
                                            Pakai Semua
                                        </button>
                                    </div>
                                </div>
                                <p x-show="errors.points_used" x-text="errors.points_used" class="mt-2 text-xs font-medium text-danger"></p>
                            </div>
                        </div>
                    </template>

                    <div class="mt-4 rounded-md border border-border-default bg-surface p-3.5 text-xs text-text-secondary leading-relaxed font-sans">
                        <strong class="text-text-primary font-semibold">Ketentuan Reservasi:</strong> Poin reward yang Anda tukarkan akan diverifikasi dan dipotong resmi saat penyelesaian transaksi di kasir klinik. Pengajuan booking berstatus Pending hingga dikonfirmasi oleh admin klinik.
                    </div>

                    <label class="mt-4 flex items-start gap-3 text-xs sm:text-sm text-text-secondary cursor-pointer">
                        <input x-model="data.confirmed" type="checkbox" class="mt-0.5 h-5 w-5 rounded-sm border-border-default text-brand-primary focus:ring-brand-secondary">
                        <span class="font-sans leading-normal">Saya telah memeriksa kembali rincian booking di atas dan setuju dengan jadwal kunjungan yang dipilih.</span>
                    </label>
                    <p x-show="errors.confirmed" x-text="errors.confirmed" class="mt-1.5 text-xs font-semibold text-danger"></p>
                    <div x-show="submitting" x-cloak class="mt-3 rounded-md border border-border-default bg-surface-muted p-3 text-xs text-text-secondary" role="status" aria-live="polite">
                        <p x-text="submissionStatus"></p>
                        <div x-show="data.beforePhoto" class="mt-2">
                            <div class="mb-1 flex justify-between text-xs">
                                <span>Progres unggah foto</span>
                                <span x-text="`${uploadProgress}%`"></span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-border-subtle" role="progressbar" aria-label="Progres unggah foto" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="uploadProgress">
                                <div class="h-full rounded-full bg-brand-primary transition-[width] duration-150" :style="`width: ${uploadProgress}%`"></div>
                            </div>
                        </div>
                    </div>
                    <div x-show="errors.general" x-cloak class="mt-3 p-3 rounded-md border border-danger/30 bg-danger-subtle text-xs font-semibold text-danger flex items-center gap-2" role="alert">
                        <x-ui.icon name="alert-triangle" size="xs" class="shrink-0" />
                        <span x-text="errors.general"></span>
                    </div>
                </div>

                {{-- -------------------------------------------------------- --}}
                {{-- STEP 5: KONFIRMASI BERHASIL (E7)                         --}}
                {{-- -------------------------------------------------------- --}}
                <div x-show="step === 5" x-cloak x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" class="py-4 text-center">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-md bg-success-subtle text-success border border-success/30">
                        <x-ui.icon name="check-circle" size="md" />
                    </div>
                    <h2 class="mt-3.5 font-sans text-xl sm:text-2xl font-bold text-text-primary">Booking Berhasil Diajukan</h2>
                    <p class="mx-auto mt-1.5 max-w-md text-xs sm:text-sm text-text-secondary font-sans leading-relaxed">
                        Permintaan reservasi Anda sudah terdaftar di sistem kami dan berstatus <strong>Pending</strong> menunggu verifikasi tim admin D'AEsthetic Clinic.
                    </p>

                    <div class="mx-auto mt-5 max-w-md rounded-lg border border-border-default bg-surface p-5 text-left shadow-overlay space-y-3">
                        <div class="flex items-center justify-between pb-2 border-b border-border-subtle">
                            <span class="text-xs font-semibold uppercase tracking-wider text-text-muted">Kode Booking</span>
                            <span class="px-2 py-0.5 rounded-sm text-xs font-bold bg-warning-subtle text-warning border border-warning/30">Pending</span>
                        </div>
                        <p class="font-mono text-base sm:text-lg font-bold text-brand-primary" x-text="bookingCode"></p>
                        <div class="text-xs text-text-secondary space-y-1 pt-2 border-t border-border-subtle">
                            <p class="font-semibold text-text-primary" x-text="data.treatments.map(t => t.name).join(', ')"></p>
                            <p><span x-text="formatDate()"></span> &bull; <span class="font-mono" x-text="data.time + ' WIB'"></span></p>
                        </div>
                    </div>

                    <div class="mt-6 flex flex-col justify-center gap-2.5 sm:flex-row">
                        <x-ui.button variant="whatsapp" size="md" :href="\App\Support\WhatsAppHelper::generalInquiryUrl()" x-bind:href="whatsappUrl" target="_blank" rel="noopener noreferrer">
                            <x-ui.icon name="whatsapp" size="sm" />
                            <span>Konfirmasi via WhatsApp</span>
                        </x-ui.button>
                        @if(auth()->check() && auth()->user()->isCustomer())
                            <x-ui.button 
                                variant="secondary"
                                size="md"
                                href="{{ route('customer.bookings') }}" 
                                class="min-h-[44px] justify-center font-semibold"
                            >
                                Lihat Riwayat Janji
                            </x-ui.button>
                        @else
                            <x-ui.button 
                                variant="secondary"
                                size="md"
                                href="{{ route('home') }}" 
                                class="min-h-[44px] justify-center font-semibold"
                            >
                                Kembali ke Beranda
                            </x-ui.button>
                        @endif
                    </div>
                </div>

                {{-- Ringkasan Notifikasi Validasi Step tepat di atas tombol Lanjut / Konfirmasi --}}
                <div
                    x-show="step > 0 && step < 5 && stepValidationSummary"
                    x-cloak
                    role="alert"
                    aria-live="assertive"
                    class="mt-5 p-3 rounded-md border border-danger/30 bg-danger-subtle text-xs font-medium text-danger flex items-center justify-between gap-2.5"
                >
                    <div class="flex items-center gap-2 min-w-0">
                        <x-ui.icon name="alert-circle" size="xs" class="shrink-0 text-danger" />
                        <span class="font-semibold leading-snug" x-text="stepValidationSummary"></span>
                    </div>
                    <button
                        type="button"
                        @click="focusStepError()"
                        class="shrink-0 px-2.5 py-1 rounded-sm bg-surface border border-danger/30 text-danger hover:bg-danger hover:text-white text-xs font-semibold transition-colors cursor-pointer"
                    >
                        <span>Lengkapi</span> <span aria-hidden="true">&uarr;</span>
                    </button>
                </div>

                {{-- WIZARD NAVIGATION BUTTONS --}}
                <div x-show="step > 0 && step < 5" x-cloak class="mt-6 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 border-t border-border-subtle pt-5">
                    <button 
                        type="button" 
                        x-show="step > 0" 
                        @click="back()" 
                        class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-md border border-border-default bg-surface px-4 text-xs sm:text-sm font-semibold text-text-secondary hover:text-text-primary hover:bg-surface-muted transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary order-2 sm:order-1"
                    >
                        <x-ui.icon name="arrow-left" size="xs" />
                        <span>Kembali</span>
                    </button>

                    {{-- Next button for Steps 1 to 3 (Step 0 CTA is in the sticky right summary sidebar on desktop and sticky bottom bar on mobile) --}}
                    <x-ui.button 
                        variant="primary"
                        type="button" 
                        x-show="step > 0 && step < 4" 
                        @click="next()" 
                        class="inline-flex min-h-[44px] items-center justify-center gap-2 font-bold order-1 sm:order-2"
                    >
                        <span x-text="['', 'Lanjut ke Jam', 'Lanjut ke Data Pasien', 'Tinjau Rincian'][step]"></span>
                        <x-ui.icon name="arrow-right" size="xs" />
                    </x-ui.button>

                    {{-- Final Submit button for Step 4 (Double-click protection) --}}
                    <x-ui.button 
                        variant="accent"
                        type="button" 
                        x-show="step === 4" 
                        @click="submit()" 
                        ::disabled="submitting" 
                        class="min-h-[44px] items-center justify-center gap-2 font-bold order-1 sm:order-2"
                    >
                        <span x-show="!submitting">Konfirmasi Booking</span>
                        <span x-show="submitting" x-cloak x-text="submissionStatus || 'Memproses booking...'"></span>
                        <x-ui.icon name="check" size="xs" />
                    </x-ui.button>
                </div>
            </div>

            {{-- SIDEBAR SUMMARY (Desktop Sticky) --}}
            <aside class="hidden h-fit rounded-lg border border-border-default bg-surface-raised p-5 lg:sticky lg:top-24 lg:block space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-border-subtle">
                    <h2 class="text-xs sm:text-sm font-bold text-text-primary font-sans">Ringkasan Reservasi</h2>
                    <template x-if="data.treatments.length > 0">
                        <span class="rounded-sm bg-brand-primary text-text-inverse px-2 py-0.5 text-xs font-bold" x-text="(data.treatments.length + data.products.length) + ' item'"></span>
                    </template>
                </div>

                <template x-if="data.treatments.length > 0">
                    <div class="space-y-3">
                        {{-- Treatment Items List --}}
                        <div class="space-y-2 max-h-48 overflow-y-auto pr-1">
                            <p class="text-xs font-bold uppercase tracking-wider text-text-muted">Treatment (<span x-text="data.treatments.length"></span>)</p>
                            <template x-for="item in data.treatments" :key="item.slug">
                                <div class="flex items-start justify-between gap-2 p-2 rounded-md bg-surface border border-border-subtle text-xs">
                                    <div class="min-w-0 flex-1">
                                        <p class="font-semibold text-text-primary truncate" x-text="item.name"></p>
                                        <div class="flex items-center gap-1.5 text-xs text-text-secondary mt-0.5 font-sans">
                                            <span x-text="item.duration + ' mnt'"></span>
                                            <span>&bull;</span>
                                            <span class="font-medium text-text-primary tabular-nums" x-text="'Rp ' + Number(item.promo_price || item.price).toLocaleString('id-ID')"></span>
                                        </div>
                                    </div>
                                    <button 
                                        type="button" 
                                        x-show="step < 5"
                                        @click="removeTreatment(item)" 
                                        class="text-text-muted hover:text-danger transition-colors p-1 cursor-pointer min-h-[36px] min-w-[36px] flex items-center justify-center"
                                        title="Hapus treatment"
                                    >
                                        <x-ui.icon name="x" size="2xs" />
                                    </button>
                                </div>
                            </template>
                        </div>

                        {{-- Product Items List --}}
                        <template x-if="data.products.length > 0">
                            <div class="space-y-2 border-t border-border-subtle pt-2.5 max-h-44 overflow-y-auto pr-1">
                                <div class="flex items-center justify-between">
                                    <p class="text-xs font-bold uppercase tracking-wider text-text-primary">Produk Skincare (<span x-text="data.products.length"></span>)</p>
                                </div>
                                <template x-for="p in data.products" :key="p.id">
                                    <div class="flex items-start justify-between gap-2 p-2 rounded-md bg-surface border border-border-subtle text-xs">
                                        <div class="min-w-0 flex-1">
                                            <p class="font-semibold text-text-primary truncate" x-text="p.name"></p>
                                            <div class="flex items-center gap-1 text-xs text-text-secondary mt-1">
                                                <button type="button" x-show="step < 5" @click="decreaseProductQty(p)" class="min-w-[32px] min-h-[32px] rounded-sm bg-surface-muted border border-border-default flex items-center justify-center font-bold text-text-primary hover:bg-surface cursor-pointer" aria-label="Kurangi kuantitas">-</button>
                                                <span x-show="step >= 5" class="text-text-muted" x-text="'Qty:'"></span>
                                                <span class="font-mono font-bold text-text-primary px-1 tabular-nums" x-text="p.quantity"></span>
                                                <button type="button" x-show="step < 5" @click="increaseProductQty(p)" class="min-w-[32px] min-h-[32px] rounded-sm bg-surface-muted border border-border-default flex items-center justify-center font-bold text-text-primary hover:bg-surface cursor-pointer" aria-label="Tambah kuantitas">+</button>
                                                <span class="ml-1 font-semibold text-text-primary tabular-nums" x-text="'Rp ' + (Number(p.promo_price || p.price) * p.quantity).toLocaleString('id-ID')"></span>
                                            </div>
                                        </div>
                                        <button 
                                            type="button" 
                                            x-show="step < 5"
                                            @click="removeProduct(p)" 
                                            class="text-text-muted hover:text-danger transition-colors p-1 cursor-pointer min-h-[36px] min-w-[36px] flex items-center justify-center"
                                            title="Hapus produk"
                                            aria-label="Hapus produk"
                                        >
                                            <x-ui.icon name="x" size="2xs" />
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </template>

                        {{-- Calculation Breakdown --}}
                        <div class="border-t border-border-subtle pt-3 text-xs text-text-secondary space-y-2">
                            <div class="flex justify-between items-center">
                                <span class="text-text-muted">Total Durasi:</span>
                                <strong class="text-text-primary bg-surface px-2 py-0.5 rounded-sm text-xs tabular-nums border border-border-subtle" x-text="totalDuration + ' Menit'"></strong>
                            </div>

                            <div class="flex justify-between items-center" x-show="data.date">
                                <span class="text-text-muted">Tanggal:</span>
                                <strong class="text-text-primary text-right" x-text="formatDate()"></strong>
                            </div>

                            <div class="flex justify-between items-center" x-show="data.time">
                                <span class="text-text-muted">Jam:</span>
                                <strong class="text-text-primary font-mono tabular-nums" x-text="data.time + ' WIB'"></strong>
                            </div>

                            <div class="flex justify-between items-center pt-2 border-t border-border-subtle">
                                <span class="text-text-muted">Subtotal Treatment:</span>
                                <strong class="text-text-primary font-semibold tabular-nums" x-text="'Rp ' + treatmentGrossPrice.toLocaleString('id-ID')"></strong>
                            </div>

                            <template x-if="data.products.length > 0">
                                <div class="flex justify-between items-center">
                                    <span class="text-text-muted">Subtotal Produk:</span>
                                    <strong class="text-text-primary font-semibold tabular-nums" x-text="'Rp ' + productGrossPrice.toLocaleString('id-ID')"></strong>
                                </div>
                            </template>

                            <template x-if="usePoints && pointDiscountAmount > 0">
                                <div class="rounded-md bg-success-subtle p-2 text-xs text-success border border-success/30 flex justify-between items-center">
                                    <span>Potongan Poin (<span x-text="pointsToUse"></span> Poin):</span>
                                    <strong class="text-success tabular-nums">-Rp <span x-text="pointDiscountAmount.toLocaleString('id-ID')"></span></strong>
                                </div>
                            </template>

                            <div class="flex justify-between items-center pt-2 border-t border-border-subtle text-xs sm:text-sm">
                                <span class="font-bold text-text-primary">Total Bayar Kasir:</span>
                                <strong class="font-bold text-sm sm:text-base text-brand-primary tabular-nums" x-text="'Rp ' + netPrice.toLocaleString('id-ID')"></strong>
                            </div>

                            <template x-if="loyaltyPolicy?.enabled">
                                <div class="rounded-md bg-surface p-2 text-xs border border-border-subtle">
                                    <span class="text-text-secondary flex items-center gap-1 font-medium">
                                        <x-ui.icon name="sparkles" size="xs" class="text-brand-primary" />
                                        Poin Reward Baru:
                                    </span>
                                    <template x-if="estimatedPointsEarned > 0">
                                        <strong class="text-xs font-bold text-brand-primary mt-0.5 block tabular-nums">+<span x-text="estimatedPointsEarned"></span> Poin</strong>
                                    </template>
                                    <template x-if="estimatedPointsEarned <= 0">
                                        <span class="text-xs text-text-muted mt-0.5 block">0 Poin</span>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>

                <div x-show="data.treatments.length === 0" class="py-6 text-center text-xs text-text-secondary font-sans space-y-2">
                    <x-ui.icon name="calendar" size="md" class="text-text-muted mx-auto opacity-50" />
                    <p>Pilih minimal satu treatment di sebelah kiri untuk melihat ringkasan jadwal dan estimasi biaya.</p>
                </div>

                {{-- Step 0 Primary CTA & Validation (Desktop Sticky Right Sidebar) --}}
                <div x-show="step === 0" class="border-t border-border-subtle pt-4 space-y-3">
                    <div
                        x-show="stepValidationSummary"
                        x-cloak
                        role="alert"
                        aria-live="assertive"
                        class="p-3 rounded-md border border-danger/30 bg-danger-subtle text-xs font-medium text-danger flex items-start gap-2"
                    >
                        <x-ui.icon name="alert-circle" size="xs" class="shrink-0 text-danger mt-0.5" />
                        <span class="font-semibold leading-snug" x-text="stepValidationSummary"></span>
                    </div>

                    <x-ui.button
                        variant="primary"
                        type="button"
                        @click="next()"
                        class="w-full min-h-[44px] items-center justify-center gap-2 font-bold"
                    >
                        <span>Lanjut ke Tanggal</span>
                        <x-ui.icon name="arrow-right" size="xs" />
                    </x-ui.button>
                </div>
            </aside>
        </div>

        {{-- MOBILE STICKY BOTTOM BAR (Step 0) --}}
        <div 
            x-show="step === 0 && data.treatments.length > 0" 
            x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="translate-y-full"
            x-transition:enter-end="translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="translate-y-0"
            x-transition:leave-end="translate-y-full"
            class="lg:hidden fixed bottom-0 inset-x-0 bg-surface/98 border-t border-border-default p-3 pb-[max(0.75rem,env(safe-area-inset-bottom,0px))] shadow-overlay z-40"
        >
            <div class="flex items-center justify-between gap-3 max-w-lg mx-auto">
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="text-xs font-bold text-text-primary" x-text="data.treatments.length + ' Treatment'"></span>
                        <template x-if="data.products.length > 0">
                            <span class="text-xs font-bold text-text-secondary" x-text="'+ ' + data.products.length + ' Produk'"></span>
                        </template>
                        <span class="text-xs text-text-muted font-medium" x-text="'(' + totalDuration + ' mnt)'"></span>
                    </div>
                    <p class="text-xs sm:text-sm font-bold text-brand-primary tabular-nums" x-text="'Rp ' + grossPrice.toLocaleString('id-ID')"></p>
                </div>
                <x-ui.button 
                    variant="primary"
                    type="button" 
                    @click="next()" 
                    class="min-h-[44px] shrink-0 font-bold"
                >
                    <span>Lanjut ke Tanggal</span>
                    <x-ui.icon name="arrow-right" size="xs" />
                </x-ui.button>
            </div>
        </div>
    </div>
</section>
@endsection
