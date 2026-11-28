@php($editing = $slide->exists)

<form 
    method="POST" 
    action="{{ $editing ? route('admin.hero-slides.update', $slide) : route('admin.hero-slides.store') }}" 
    enctype="multipart/form-data" 
    class="w-full rounded-lg border border-border bg-surface p-5 shadow-none sm:p-8 space-y-6"
    @submit="submitting = true"
    x-data="{
        previewUrl: '{{ $editing ? $slide->image_url : '' }}',
        originalCropSourceUrl: '{{ $editing ? ($slide->original_image_url ?: $slide->image_url) : '' }}',
        isDragging: false,
        cropModalOpen: false,
        cropImage: null,
        cropImageUrl: '',
        cropZoom: 1,
        cropOffsetX: 0,
        cropOffsetY: 0,
        cropDragging: false,
        cropLastX: 0,
        cropLastY: 0,
        cropError: '',
        submitting: false,
        cropCanvasWidth: 960,
        cropCanvasHeight: 400,
        handleFileDrop(event) {
            this.isDragging = false;
            const file = event.dataTransfer?.files?.[0];
            if (!file) return;
            this.processFile(file);
        },
        handleFileSelect(event) {
            const file = event.target.files?.[0];
            if (!file) return;
            this.processFile(file);
        },
        processFile(file) {
            this.cropError = '';
            if (!file.type.startsWith('image/')) {
                this.cropError = 'Pilih file gambar JPG, PNG, atau WebP.';
                return;
            }
            if (file.size > 20 * 1024 * 1024) {
                this.cropError = 'Ukuran file maksimal 20 MB.';
                return;
            }
            const previewUrl = URL.createObjectURL(file);
            this.originalCropSourceUrl = previewUrl;
            this.previewUrl = previewUrl;
            this.openCropper(previewUrl);
        },
        openCropper(url) {
            if (!url) return;
            this.cropError = '';
            this.cropImageUrl = url;
            this.cropImage = new Image();
            this.cropImage.crossOrigin = 'anonymous';
            this.cropImage.onload = () => {
                this.cropZoom = 1;
                this.cropOffsetX = 0;
                this.cropOffsetY = 0;
                this.cropModalOpen = true;
                this.$nextTick(() => this.drawCrop());
            };
            this.cropImage.onerror = () => {
                this.cropError = 'Gambar gagal dimuat untuk proses crop banner.';
            };
            this.cropImage.src = url;
        },
        cropScale() {
            if (!this.cropImage) return 1;
            return Math.max(
                this.cropCanvasWidth / this.cropImage.naturalWidth,
                this.cropCanvasHeight / this.cropImage.naturalHeight
            ) * this.cropZoom;
        },
        clampCropPosition() {
            if (!this.cropImage) return;
            const scale = this.cropScale();
            const maxX = Math.max(0, (this.cropImage.naturalWidth * scale - this.cropCanvasWidth) / 2);
            const maxY = Math.max(0, (this.cropImage.naturalHeight * scale - this.cropCanvasHeight) / 2);
            this.cropOffsetX = Math.min(maxX, Math.max(-maxX, this.cropOffsetX));
            this.cropOffsetY = Math.min(maxY, Math.max(-maxY, this.cropOffsetY));
        },
        drawCrop() {
            const canvas = this.$refs.cropCanvas;
            if (!canvas || !this.cropImage) return;
            const context = canvas.getContext('2d');
            const scale = this.cropScale();
            const width = this.cropImage.naturalWidth * scale;
            const height = this.cropImage.naturalHeight * scale;
            this.clampCropPosition();
            const x = (this.cropCanvasWidth - width) / 2 + this.cropOffsetX;
            const y = (this.cropCanvasHeight - height) / 2 + this.cropOffsetY;

            canvas.width = this.cropCanvasWidth;
            canvas.height = this.cropCanvasHeight;
            context.clearRect(0, 0, this.cropCanvasWidth, this.cropCanvasHeight);
            context.fillStyle = '#142d43';
            context.fillRect(0, 0, this.cropCanvasWidth, this.cropCanvasHeight);
            context.drawImage(this.cropImage, x, y, width, height);
        },
        startCropDrag(event) {
            if (!this.cropImage) return;
            this.cropDragging = true;
            this.cropLastX = event.clientX;
            this.cropLastY = event.clientY;
            event.currentTarget.setPointerCapture?.(event.pointerId);
        },
        moveCropDrag(event) {
            if (!this.cropDragging) return;
            const canvas = this.$refs.cropCanvas;
            const rect = canvas.getBoundingClientRect();
            this.cropOffsetX += (event.clientX - this.cropLastX) * (this.cropCanvasWidth / rect.width);
            this.cropOffsetY += (event.clientY - this.cropLastY) * (this.cropCanvasHeight / rect.height);
            this.cropLastX = event.clientX;
            this.cropLastY = event.clientY;
            this.drawCrop();
        },
        stopCropDrag() {
            this.cropDragging = false;
        },
        updateCropZoom() {
            this.drawCrop();
        },
        applyCrop() {
            const canvas = this.$refs.cropCanvas;
            if (!canvas || !this.cropImage) return;
            this.cropError = '';

            try {
                canvas.toBlob((blob) => {
                    if (!blob) {
                        this.cropError = 'Hasil crop tidak dapat diproses. Silakan coba foto lain.';
                        return;
                    }
                    const croppedFile = new File([blob], 'hero-banner-cropped.webp', { type: 'image/webp' });
                    const transfer = new DataTransfer();
                    transfer.items.add(croppedFile);
                    this.$refs.imageFile.files = transfer.files;
                    this.imageUrlInput = '';
                    this.previewUrl = URL.createObjectURL(croppedFile);
                    this.cropModalOpen = false;
                }, 'image/webp', 0.9);
            } catch (error) {
                this.cropError = 'Foto ini berasal dari URL yang tidak mengizinkan crop. Silakan upload file foto ke komputer terlebih dahulu.';
            }
        }
    }"
>
    @csrf
    @if($editing) @method('PUT') @endif

    @if($errors->any())
        <div class="rounded-lg border border-danger/30 bg-danger-subtle px-4 py-3 text-xs text-danger">
            <p class="font-semibold">Perubahan belum tersimpan.</p>
            <ul class="mt-1 list-disc space-y-0.5 pl-4">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="border-b border-border pb-4">
        <h3 class="font-sans text-base font-bold text-text-primary">Konten utama slide</h3>
        <p class="text-xs text-muted mt-0.5">Informasi teks yang akan dibaca oleh pengunjung saat slide ini aktif.</p>
    </div>

    {{-- Title & Subtitle --}}
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="title" class="mb-1.5 block text-xs font-semibold text-text-primary">
                Headline utama (baris 1) <span class="text-danger">*</span>
            </label>
            <input 
                id="title" 
                name="title" 
                value="{{ old('title', $slide->title) }}" 
                required 
                placeholder="Contoh: Healthy Skin," 
                class="w-full rounded-lg border border-border bg-surface px-3.5 py-2.5 text-sm text-text-primary font-bold focus:border-border-default focus:outline-none focus:ring-1 focus:ring-focus/10"
            >
            @error('title') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="subtitle" class="mb-1.5 block text-xs font-semibold text-text-primary">
                Aksen subtitle (baris 2)
            </label>
            <input 
                id="subtitle" 
                name="subtitle" 
                value="{{ old('subtitle', $slide->subtitle) }}" 
                placeholder="Contoh: Confident You." 
                class="w-full rounded-lg border border-border bg-surface px-3.5 py-2.5 text-sm text-text-primary font-sans italic focus:border-border-default focus:outline-none focus:ring-1 focus:ring-focus/10"
            >
            @error('subtitle') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
    </div>

    {{-- Badge --}}
    <div>
        <label for="badge" class="mb-1.5 block text-xs font-semibold text-text-primary">
            Badge / tagline atas
        </label>
        <input 
            id="badge" 
            name="badge" 
            value="{{ old('badge', $slide->badge) }}" 
            placeholder="Contoh: Modern Medical Beauty Clinic • dr. Ummi Hani" 
            class="w-full rounded-lg border border-border bg-surface px-3.5 py-2.5 text-sm text-text-primary focus:border-border-default focus:outline-none focus:ring-1 focus:ring-focus/10"
        >
        <p class="mt-1 text-xs text-muted">Urutan tampil diatur otomatis; gunakan tombol panah Naik/Turun pada daftar Banner Beranda jika ingin menggeser posisi slide.</p>
        @error('badge') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
    </div>

    {{-- Description --}}
    <div>
        <label for="description" class="mb-1.5 block text-xs font-semibold text-text-primary">
            Deskripsi narasi singkat
        </label>
        <textarea 
            id="description" 
            name="description" 
            rows="3" 
            placeholder="Jelaskan keunggulan perawatan atau penawaran pada banner ini..." 
            class="w-full rounded-lg border border-border bg-surface px-3.5 py-2.5 text-sm text-text-primary focus:border-border-default focus:outline-none focus:ring-1 focus:ring-focus/10 resize-none leading-relaxed"
        >{{ old('description', $slide->description) }}</textarea>
        @error('description') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
    </div>

    {{-- Gambar Banner Slide & Live Preview --}}
    <div class="rounded-lg border border-border bg-surface-muted/60 p-5 space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h4 class="text-xs font-bold text-text-primary">Foto banner slide</h4>
                <p class="text-xs text-muted">Gunakan banner horizontal resolusi tinggi untuk area carousel beranda.</p>
            </div>
            <span class="rounded-sm bg-surface-muted px-2.5 py-1 text-xs font-bold text-brand-primary shrink-0">12:5 / 16:9 · Min. 1920 × 1080 px</span>
        </div>

        <!-- Panduan Spesifikasi Upload Sesuai SPEC C-12a -->
        <div class="flex flex-wrap items-center gap-1.5 text-xs text-text-primary">
            <span class="inline-flex items-center gap-1 font-medium bg-surface px-2 py-0.5 rounded-md border border-border shadow-none">
                <span class="w-1.5 h-1.5 rounded-full bg-success"></span>
                Rasio: <strong class="text-text-primary">16:9 / 12:5 Banner</strong> (min. 1920 × 1080 px)
            </span>
            <span class="inline-flex items-center gap-1 font-medium bg-surface px-2 py-0.5 rounded-md border border-border shadow-none">
                <span class="w-1.5 h-1.5 rounded-full bg-brand-secondary"></span>
                Maks. <strong class="text-text-primary">20 MB</strong> (auto kompres WebP)
            </span>
            <span class="inline-flex items-center gap-1 font-medium bg-surface px-2 py-0.5 rounded-md border border-border shadow-none">
                <span class="w-1.5 h-1.5 rounded-full bg-brand-accent"></span>
                <strong class="text-text-primary">JPG, PNG, WebP</strong>
            </span>
            <span class="inline-flex items-center gap-1.5 font-medium bg-warning-subtle text-warning px-2 py-0.5 rounded-md border border-warning/30">
                <x-ui.icon name="crop" size="xs" class="text-warning" />
                <span>Auto-crop pop-up saat file dipilih</span>
            </span>
        </div>

        <div class="grid gap-5 md:grid-cols-3 items-center">
            {{-- Drag & Drop Upload Zone (Replacing link URL & default file input) --}}
            <div class="md:col-span-2">
                <div 
                    @dragover.prevent="isDragging = true"
                    @dragleave.prevent="isDragging = false"
                    @drop.prevent="handleFileDrop($event)"
                    :class="isDragging ? 'border-brand-primary bg-brand-primary/5 ring-2 ring-brand-primary/20' : 'border-border bg-surface hover:bg-surface-muted/40 hover:border-border-strong'"
                    class="relative flex flex-col items-center justify-center p-6 border-2 border-dashed rounded-lg transition-all duration-200 cursor-pointer text-center group"
                    @click="$refs.imageFile.click()"
                >
                    <input 
                        id="image_file" 
                        x-ref="imageFile"
                        type="file" 
                        name="image_file" 
                        accept="image/png,image/jpeg,image/jpg,image/webp" 
                        @change="handleFileSelect($event)"
                        class="hidden"
                    >
                    <div class="w-12 h-12 rounded-lg bg-surface-muted text-brand-primary flex items-center justify-center mb-2.5 border border-border shadow-none transition-transform">
                        <x-ui.icon name="upload" size="md" />
                    </div>
                    <p class="text-sm font-semibold text-text-primary">
                        Tarik &amp; lepas banner ke sini, atau <span class="text-brand-primary underline decoration-1 underline-offset-2">pilih file</span>
                    </p>
                    <p class="text-xs text-muted mt-1">
                        Format JPG, PNG, atau WebP (maks. 20 MB). Pop-up crop langsung muncul untuk penyesuaian framing.
                    </p>
                </div>
                @error('image_file')
                    <p class="mt-1.5 text-xs font-semibold text-danger">{{ $message }}</p>
                @enderror
            </div>

            {{-- Live Preview Box & Re-Crop Trigger --}}
            <div class="flex flex-col items-center justify-center">
                <span class="text-xs font-semibold text-muted mb-1.5 block">Pratinjau banner</span>
                <div class="relative h-28 w-48 rounded-lg border-2 border-dashed border-border bg-surface flex items-center justify-center overflow-hidden shadow-none">
                    <template x-if="previewUrl">
                        <img :src="previewUrl" alt="Pratinjau banner" class="h-full w-full object-cover" decoding="async">
                    </template>
                    <template x-if="!previewUrl">
                        <div class="text-center p-2 text-muted">
                            <x-ui.icon name="sparkles" size="md" class="mx-auto mb-1 text-muted" />
                            <span class="text-xs block">Belum ada foto</span>
                        </div>
                    </template>
                </div>
                <button 
                    type="button" 
                    x-show="previewUrl" 
                    @click="openCropper(originalCropSourceUrl || previewUrl)" 
                    class="mt-2 inline-flex items-center gap-1.5 rounded-lg border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-text-primary hover:bg-surface-muted transition cursor-pointer shadow-none"
                >
                    <x-ui.icon name="crop" size="xs" />
                    <span>Crop Ulang</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Crop Modal with Real Banner Visual Guide --}}
    <div x-show="cropModalOpen" x-cloak x-transition class="fixed inset-0 z-[120] flex items-center justify-center bg-brand-primary/75 p-4">
        <div @click.outside="cropModalOpen = false" class="w-full max-w-3xl rounded-lg border border-border-default bg-surface-raised p-5 shadow-overlay sm:p-7 text-text-primary">
            <div class="flex items-start justify-between gap-4 border-b border-border pb-3">
                <div>
                    <h3 class="font-sans text-lg font-bold text-text-primary">Atur Crop Banner Carousel</h3>
                    <p class="mt-0.5 text-xs text-text-secondary">Geser foto banner. Gunakan panduan visual area teks dan fokus visual.</p>
                </div>
                <button type="button" @click="cropModalOpen = false" class="p-1.5 rounded-lg text-text-secondary hover:bg-surface-muted transition cursor-pointer" aria-label="Tutup">
                    <x-ui.icon name="x" size="xs" />
                </button>
            </div>

            {{-- Real Scale Guide Info Bar --}}
            <div class="flex items-center justify-between bg-surface-muted/60 px-3.5 py-2 rounded-md border border-border text-xs text-text-secondary mt-4">
                <div class="flex items-center gap-1.5 font-medium text-text-primary">
                    <x-ui.icon name="crop" size="xs" class="text-brand-primary" />
                    <span>Ukuran Skala Riil: <strong class="text-brand-primary font-mono">12:5 / 16:9 Banner (960 × 400 px, Output High-Res)</strong></span>
                </div>
                <span class="text-xs text-text-muted">Pastikan fokus visual berada di sisi kanan</span>
            </div>

            {{-- Crop Canvas Box with Real Visual Guide Overlay --}}
            <div class="relative mt-4 overflow-hidden rounded-lg border border-border bg-brand-primary select-none shadow-none">
                <canvas 
                    x-ref="cropCanvas" 
                    width="960" 
                    height="400" 
                    @pointerdown="startCropDrag($event)" 
                    @pointermove="moveCropDrag($event)" 
                    @pointerup="stopCropDrag()" 
                    @pointerleave="stopCropDrag()" 
                    class="block aspect-[12/5] h-auto w-full cursor-grab touch-none active:cursor-grabbing"
                ></canvas>

                {{-- Safe Zone Overlay for Hero Banner --}}
                <div class="pointer-events-none absolute inset-0 flex">
                    {{-- Left 42% Zone: Headline & Buttons --}}
                    <div class="w-[42%] h-full border-r-2 border-dashed border-white/40 bg-black/25 flex flex-col justify-between p-3">
                        <div class="inline-block self-start bg-brand-primary/80 text-brand-accent text-xs font-bold px-2 py-0.5 rounded shadow-none">
                            Zona Teks Headline &amp; Tombol (Sisi Kiri)
                        </div>
                        <p class="text-xs text-white/75 leading-tight bg-black/40 p-1.5 rounded">
                            Area ini akan tertutup teks judul slide di beranda.
                        </p>
                    </div>

                    {{-- Right 58% Zone: Main Focus Subject / Model --}}
                    <div class="w-[58%] h-full flex flex-col justify-between p-3 items-end">
                        <div class="inline-block bg-success text-success text-xs font-bold px-2 py-0.5 rounded shadow-none">
                            Zona Fokus Visual / Model (Aman dari Teks)
                        </div>
                        <p class="text-xs text-white/90 text-right bg-black/40 px-2 py-0.5 rounded">
                            Posisikan wajah/objek di area ini
                        </p>
                    </div>
                </div>
            </div>

            <p x-show="cropError" x-text="cropError" class="mt-3 rounded-lg bg-danger-subtle border border-danger/30 px-3 py-2 text-xs font-medium text-danger"></p>

            <div class="mt-4 flex items-center gap-3">
                <label for="crop_zoom" class="text-xs font-semibold text-text-primary">Perbesar (Zoom)</label>
                <input id="crop_zoom" type="range" min="1" max="3" step="0.05" x-model.number="cropZoom" @input="updateCropZoom()" class="w-full accent-brand-primary cursor-pointer">
                <span class="w-12 text-right text-xs font-mono font-bold text-muted" x-text="cropZoom.toFixed(2) + 'x'"></span>
            </div>

            <div class="mt-5 flex justify-end gap-2.5 border-t border-border pt-4">
                <button type="button" @click="cropModalOpen = false" class="rounded-lg border border-border bg-surface px-4 py-2 text-xs font-semibold text-text-primary hover:bg-surface-muted cursor-pointer transition">Batal</button>
                <button type="button" @click="applyCrop()" class="rounded-lg bg-brand-primary px-4 py-2 text-xs font-semibold text-white hover:bg-brand-primary/90 cursor-pointer shadow-none transition">Gunakan hasil crop</button>
            </div>
        </div>
    </div>

    {{-- Tombol Aksi CTA & Promo Badge --}}
    {{-- Tombol Aksi CTA & Promo Badge (With Smart Icon-Driven Page Picker Dropdown) --}}
    <?php
        $ctaDestinations = [
            'Layanan Pasien' => [
                ['icon' => 'calendar', 'label' => 'Formulir Reservasi Online', 'url' => '/booking', 'defaultText' => 'Reservasi Jadwal', 'desc' => 'Membuka formulir booking jadwal dokter'],
                ['icon' => 'sparkles', 'label' => 'Katalog Perawatan Medis', 'url' => '/treatments', 'defaultText' => 'Jelajahi Treatment', 'desc' => 'Daftar seluruh tindakan perawatan medis & estetika'],
                ['icon' => 'package', 'label' => 'Katalog Skincare Medis', 'url' => '/products', 'defaultText' => 'Beli Skincare', 'desc' => 'Katalog produk perawatan kulit klinis resmi'],
                ['icon' => 'tag', 'label' => 'Promo & Penawaran Spesial', 'url' => '/events', 'defaultText' => 'Lihat Promo Spesial', 'desc' => 'Daftar penawaran diskon & promo aktif'],
            ],
            'Akun & Registrasi Pasien' => [
                ['icon' => 'user', 'label' => 'Pendaftaran Pasien Baru', 'url' => '/register', 'defaultText' => 'Daftar Pasien Baru', 'desc' => 'Membuka formulir pendaftaran akun pasien baru'],
                ['icon' => 'lock', 'label' => 'Masuk ke Portal Pasien', 'url' => '/login', 'defaultText' => 'Masuk Akun Pasien', 'desc' => 'Membuka formulir login akun pasien'],
                ['icon' => 'award', 'label' => 'Program Membership & Poin', 'url' => '/membership', 'defaultText' => 'Gabung Member Klinik', 'desc' => 'Halaman tier member & keuntungan loyalitas'],
            ],
            'Informasi & Bantuan' => [
                ['icon' => 'whatsapp', 'label' => 'Chat WhatsApp Customer Service', 'url' => \App\Support\WhatsAppHelper::generalInquiryUrl(), 'defaultText' => 'Konsultasi via WhatsApp', 'desc' => 'Membuka obrolan WhatsApp resmi admin klinik'],
                ['icon' => 'info', 'label' => 'Profil Klinik & Tim Dokter', 'url' => '/tentang', 'defaultText' => 'Tentang Klinik Kami', 'desc' => 'Profil klinik, sertifikasi, & tim dokter'],
                ['icon' => 'grid', 'label' => 'Galeri Foto & Fasilitas', 'url' => '/galeri', 'defaultText' => 'Lihat Galeri Fasilitas', 'desc' => 'Foto dokumentasi klinik, alat medis & hasil perawatan'],
                ['icon' => 'file-text', 'label' => 'Tanya Jawab Pasien (FAQ)', 'url' => '/faq', 'defaultText' => 'Pertanyaan Umum (FAQ)', 'desc' => 'Daftar jawaban pertanyaan seputar perawatan medis'],
            ],
        ];

        $flatDestinations = [];
        foreach ($ctaDestinations as $group => $items) {
            foreach ($items as $item) {
                $flatDestinations[] = array_merge($item, ['group' => $group]);
            }
        }
    ?>

    <div class="border-t border-border pt-5 space-y-5"
         x-data="{
             ctaText: @js(old('cta_text', $slide->cta_text ?? '')),
             ctaLink: @js(old('cta_link', $slide->cta_link ?? '')),
             ctaOpen: false,
             ctaIsCustom: false,
             ctaSelectedLabel: '',
             ctaSelectedIcon: 'calendar',
             ctaSelectedDesc: '',

             secText: @js(old('secondary_cta_text', $slide->secondary_cta_text ?? '')),
             secLink: @js(old('secondary_cta_link', $slide->secondary_cta_link ?? '')),
             secOpen: false,
             secIsCustom: false,
             secSelectedLabel: '',
             secSelectedIcon: 'x',
             secSelectedDesc: '',

             destinations: @js($flatDestinations),

             init() {
                 this.initCta();
                 this.initSec();
             },

             initCta() {
                 if (!this.ctaLink || this.ctaLink.trim() === '') {
                     this.ctaLink = '/booking';
                     if (!this.ctaText) this.ctaText = 'Reservasi Jadwal';
                     this.ctaIsCustom = false;
                 }
                 const matched = this.findDestination(this.ctaLink);
                 if (matched) {
                     this.ctaIsCustom = false;
                     this.ctaSelectedLabel = matched.label;
                     this.ctaSelectedIcon = matched.icon;
                     this.ctaSelectedDesc = matched.desc;
                 } else {
                     this.ctaIsCustom = true;
                     this.ctaSelectedLabel = 'Tautan Kustom / Masukkan URL Manual';
                     this.ctaSelectedIcon = 'external-link';
                     this.ctaSelectedDesc = 'Tautan kustom eksternal';
                 }
             },

             initSec() {
                 if (!this.secLink || this.secLink.trim() === '') {
                     this.secLink = '';
                     this.secIsCustom = false;
                     this.secSelectedLabel = 'Tanpa Tombol Kedua (Kosong)';
                     this.secSelectedIcon = 'x';
                     this.secSelectedDesc = 'Slide carousel hanya menampilkan 1 tombol utama';
                     return;
                 }
                 const matched = this.findDestination(this.secLink);
                 if (matched) {
                     this.secIsCustom = false;
                     this.secSelectedLabel = matched.label;
                     this.secSelectedIcon = matched.icon;
                     this.secSelectedDesc = matched.desc;
                 } else {
                     this.secIsCustom = true;
                     this.secSelectedLabel = 'Tautan Kustom / Masukkan URL Manual';
                     this.secSelectedIcon = 'external-link';
                     this.secSelectedDesc = 'Tautan kustom eksternal';
                 }
             },

             selectCta(url, label, icon, defaultText, desc, isCustom = false) {
                 if (isCustom) {
                     this.ctaIsCustom = true;
                     this.ctaSelectedLabel = 'Tautan Kustom / Masukkan URL Manual';
                     this.ctaSelectedIcon = 'external-link';
                     this.ctaSelectedDesc = 'Tautan kustom eksternal';
                     this.ctaOpen = false;
                     this.$nextTick(() => {
                         const el = document.getElementById('cta_link_custom');
                         if (el) el.focus();
                     });
                     return;
                 }
                 this.ctaIsCustom = false;
                 this.ctaLink = url;
                 this.ctaSelectedLabel = label;
                 this.ctaSelectedIcon = icon;
                 this.ctaSelectedDesc = desc;
                 if (!this.ctaText || this.ctaText.trim() === '') {
                     this.ctaText = defaultText;
                 }
                 this.ctaOpen = false;
             },

             selectSec(url, label, icon, defaultText, desc, isCustom = false) {
                 if (isCustom) {
                     this.secIsCustom = true;
                     this.secSelectedLabel = 'Tautan Kustom / Masukkan URL Manual';
                     this.secSelectedIcon = 'external-link';
                     this.secSelectedDesc = 'Tautan kustom eksternal';
                     this.secOpen = false;
                     this.$nextTick(() => {
                         const el = document.getElementById('secondary_cta_link_custom');
                         if (el) el.focus();
                     });
                     return;
                 }
                 this.secIsCustom = false;
                 this.secLink = url;
                 this.secSelectedLabel = label;
                 this.secSelectedIcon = icon;
                 this.secSelectedDesc = desc;
                 if (url && (!this.secText || this.secText.trim() === '')) {
                     this.secText = defaultText;
                 }
                 this.secOpen = false;
             },

             findDestination(url) {
                 if (!url) return null;
                 const clean = url.trim();
                 return this.destinations.find(item => item.url === clean) || null;
             }
         }">
        <div>
            <h4 class="font-sans text-sm font-bold text-text-primary">Tombol aksi (call-to-action) & promo</h4>
            <p class="text-xs text-muted mt-0.5">Pilih halaman tujuan tombol dari menu pemilih berikon resmi klinik agar tautan otomatis valid dan rapi.</p>
        </div>

        {{-- Row 1: Tombol Utama --}}
        <div class="rounded-lg border border-border bg-surface-muted/50 p-4 space-y-3.5 relative z-30">
            <div class="flex items-center justify-between border-b border-border/80 pb-2">
                <span class="text-xs font-bold text-brand-primary uppercase tracking-wider flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-accent"></span>
                    Tombol Utama (Primary CTA)
                </span>
                <span class="text-xs text-muted">Ditampilkan menonjol di beranda</span>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="cta_text" class="mb-1.5 block text-xs font-semibold text-text-primary">
                        Teks Tombol Utama
                    </label>
                    <input 
                        id="cta_text" 
                        name="cta_text" 
                        x-model="ctaText" 
                        placeholder="Contoh: Reservasi Jadwal" 
                        class="w-full min-h-[44px] rounded-lg border border-border bg-surface px-3.5 py-2 text-sm text-text-primary placeholder:text-muted focus:border-brand-primary focus:outline-none focus:ring-1 focus:ring-brand-primary/20"
                    >
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-text-primary">
                        Halaman Tujuan Tombol Utama
                    </label>

                    {{-- Custom Icon-Driven Popover Selector --}}
                    <div class="relative" @click.outside="ctaOpen = false" @keydown.escape.window="ctaOpen = false">
                        <button 
                            type="button" 
                            @click="ctaOpen = !ctaOpen; secOpen = false" 
                            class="w-full min-h-[44px] px-3.5 py-2 rounded-lg border bg-surface text-left flex items-center justify-between gap-2.5 transition cursor-pointer select-none"
                            :class="ctaOpen ? 'border-brand-primary ring-2 ring-brand-primary/10' : 'border-border hover:border-border-strong'"
                        >
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-8 h-8 rounded-lg bg-surface-muted border border-border flex items-center justify-center shrink-0 text-brand-primary">
                                    @foreach(['calendar', 'sparkles', 'package', 'tag', 'user', 'lock', 'award', 'whatsapp', 'info', 'grid', 'file-text', 'external-link', 'x'] as $ic)
                                        <span x-show="ctaSelectedIcon === '{{ $ic }}'">
                                            <x-ui.icon name="{{ $ic }}" size="xs" />
                                        </span>
                                    @endforeach
                                </div>
                                <div class="min-w-0">
                                    <span class="block text-xs sm:text-sm font-semibold text-text-primary truncate" x-text="ctaSelectedLabel || 'Pilih Halaman Tujuan'"></span>
                                    <span class="block text-xs text-muted truncate" x-text="ctaSelectedDesc"></span>
                                </div>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0 text-muted">
                                <x-ui.icon name="chevron-down" size="xs" class="transition-transform duration-200" ::class="ctaOpen ? 'rotate-180' : ''" />
                            </div>
                        </button>

                        {{-- Dropdown Menu Popover with Real Semantic Icons (Anti-AI Slop) --}}
                        <div 
                            x-show="ctaOpen" 
                            x-cloak 
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 scale-95"
                            x-transition:enter-end="opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 scale-100"
                            x-transition:leave-end="opacity-0 scale-95"
                            class="absolute left-0 right-0 z-50 mt-1 max-h-80 overflow-y-auto rounded-lg border border-border bg-surface p-2 shadow-overlay space-y-3"
                        >
                            @foreach($ctaDestinations as $groupName => $items)
                                <div>
                                    <div class="px-2.5 py-1 text-xs font-bold uppercase tracking-wider text-muted">
                                        {{ $groupName }}
                                    </div>
                                    <div class="space-y-0.5">
                                        @foreach($items as $item)
                                            <button 
                                                type="button" 
                                                @click="selectCta('{{ $item['url'] }}', '{{ $item['label'] }}', '{{ $item['icon'] }}', '{{ $item['defaultText'] }}', '{{ $item['desc'] }}')"
                                                class="w-full flex items-center justify-between gap-3 px-2.5 py-2 rounded-lg text-left transition hover:bg-surface-muted cursor-pointer group"
                                                :class="ctaLink === '{{ $item['url'] }}' && !ctaIsCustom ? 'bg-brand-primary/5 text-brand-primary font-semibold' : 'text-text-primary'"
                                            >
                                                <div class="flex items-center gap-2.5 min-w-0">
                                                    <div class="w-7 h-7 rounded-md bg-surface-muted border border-border flex items-center justify-center shrink-0 text-brand-primary transition-transform">
                                                        <x-ui.icon :name="$item['icon']" size="xs" />
                                                    </div>
                                                    <div class="min-w-0">
                                                        <div class="text-xs font-semibold leading-tight truncate">{{ $item['label'] }}</div>
                                                        <div class="text-xs text-muted leading-tight truncate mt-0.5">{{ $item['desc'] }}</div>
                                                    </div>
                                                </div>
                                                <span x-show="ctaLink === '{{ $item['url'] }}' && !ctaIsCustom" class="text-brand-primary shrink-0">
                                                    <x-ui.icon name="check" size="xs" />
                                                </span>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach

                            <div class="border-t border-border pt-1">
                                <button 
                                    type="button" 
                                    @click="selectCta('', 'Tautan Kustom / Masukkan URL Manual', 'external-link', '', 'Ketik URL kustom atau tautan eksternal', true)"
                                    class="w-full flex items-center justify-between gap-3 px-2.5 py-2 rounded-lg text-left transition hover:bg-surface-muted cursor-pointer group"
                                    :class="ctaIsCustom ? 'bg-brand-primary/5 text-brand-primary font-semibold' : 'text-text-primary'"
                                >
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-7 h-7 rounded-md bg-surface-muted border border-border flex items-center justify-center shrink-0 text-brand-primary transition-transform">
                                            <x-ui.icon name="external-link" size="xs" />
                                        </div>
                                        <div class="min-w-0">
                                            <div class="text-xs font-semibold leading-tight truncate">Tautan Kustom / Masukkan URL Manual...</div>
                                            <div class="text-xs text-muted leading-tight truncate mt-0.5">Ketik tautan halaman khusus atau URL eksternal</div>
                                        </div>
                                    </div>
                                    <span x-show="ctaIsCustom" class="text-brand-primary shrink-0">
                                        <x-ui.icon name="check" size="xs" />
                                    </span>
                                </button>
                            </div>
                        </div>

                        {{-- Hidden Form Input if Preset Selected --}}
                        <input type="hidden" name="cta_link" :value="ctaLink" :disabled="ctaIsCustom">

                        {{-- Custom Link Input if Custom Selected --}}
                        <div x-show="ctaIsCustom" x-cloak class="mt-2 space-y-1">
                            <label for="cta_link_custom" class="text-xs font-semibold text-text-primary flex items-center gap-1">
                                <x-ui.icon name="external-link" size="xs" class="text-brand-primary" />
                                <span>Ketik URL / Link Khusus:</span>
                            </label>
                            <input 
                                id="cta_link_custom" 
                                type="text" 
                                name="cta_link" 
                                x-model="ctaLink" 
                                :disabled="!ctaIsCustom"
                                placeholder="Contoh: https://maps.google.com/... atau /halaman-khusus" 
                                class="w-full min-h-[38px] rounded-lg border border-border bg-surface px-3 py-1.5 text-xs font-mono text-text-primary focus:border-brand-primary focus:outline-none"
                            >
                            <p class="text-xs text-muted">Awali dengan <code>/</code> untuk rute dalam website, atau <code>https://</code> untuk situs eksternal.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Row 2: Tombol Kedua (Opsional) --}}
        <div class="rounded-lg border border-border bg-surface-muted/50 p-4 space-y-3.5 relative z-20">
            <div class="flex items-center justify-between border-b border-border/80 pb-2">
                <span class="text-xs font-bold text-text-secondary uppercase tracking-wider flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-border-strong"></span>
                    Tombol Kedua (Secondary CTA — Opsional)
                </span>
                <span class="text-xs text-muted">Biarkan kosong jika hanya ingin 1 tombol</span>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="secondary_cta_text" class="mb-1.5 block text-xs font-semibold text-text-primary">
                        Teks Tombol Kedua
                    </label>
                    <input 
                        id="secondary_cta_text" 
                        name="secondary_cta_text" 
                        x-model="secText" 
                        placeholder="Contoh: Jelajahi Treatment" 
                        class="w-full min-h-[44px] rounded-lg border border-border bg-surface px-3.5 py-2 text-sm text-text-primary placeholder:text-muted focus:border-brand-primary focus:outline-none focus:ring-1 focus:ring-brand-primary/20"
                    >
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-text-primary">
                        Halaman Tujuan Tombol Kedua
                    </label>

                    {{-- Custom Icon-Driven Popover Selector --}}
                    <div class="relative" @click.outside="secOpen = false" @keydown.escape.window="secOpen = false">
                        <button 
                            type="button" 
                            @click="secOpen = !secOpen; ctaOpen = false" 
                            class="w-full min-h-[44px] px-3.5 py-2 rounded-lg border bg-surface text-left flex items-center justify-between gap-2.5 transition cursor-pointer select-none"
                            :class="secOpen ? 'border-brand-primary ring-2 ring-brand-primary/10' : 'border-border hover:border-border-strong'"
                        >
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-8 h-8 rounded-lg bg-surface-muted border border-border flex items-center justify-center shrink-0 text-brand-primary">
                                    @foreach(['calendar', 'sparkles', 'package', 'tag', 'user', 'lock', 'award', 'whatsapp', 'info', 'grid', 'file-text', 'external-link', 'x'] as $ic)
                                        <span x-show="secSelectedIcon === '{{ $ic }}'">
                                            <x-ui.icon name="{{ $ic }}" size="xs" />
                                        </span>
                                    @endforeach
                                </div>
                                <div class="min-w-0">
                                    <span class="block text-xs sm:text-sm font-semibold text-text-primary truncate" x-text="secSelectedLabel || 'Pilih Halaman Tujuan'"></span>
                                    <span class="block text-xs text-muted truncate" x-text="secSelectedDesc"></span>
                                </div>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0 text-muted">
                                <x-ui.icon name="chevron-down" size="xs" class="transition-transform duration-200" ::class="secOpen ? 'rotate-180' : ''" />
                            </div>
                        </button>

                        {{-- Dropdown Menu Popover with Real Semantic Icons (Anti-AI Slop) --}}
                        <div 
                            x-show="secOpen" 
                            x-cloak 
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 scale-95"
                            x-transition:enter-end="opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 scale-100"
                            x-transition:leave-end="opacity-0 scale-95"
                            class="absolute left-0 right-0 z-50 mt-1 max-h-80 overflow-y-auto rounded-lg border border-border bg-surface p-2 shadow-overlay space-y-3"
                        >
                            {{-- Option to clear / disable secondary CTA --}}
                            <div>
                                <button 
                                    type="button" 
                                    @click="selectSec('', 'Tanpa Tombol Kedua (Kosong)', 'x', '', 'Slide carousel hanya menampilkan 1 tombol utama', false)"
                                    class="w-full flex items-center justify-between gap-3 px-2.5 py-2 rounded-lg text-left transition hover:bg-surface-muted cursor-pointer group"
                                    :class="!secLink && !secIsCustom ? 'bg-brand-primary/5 text-brand-primary font-semibold' : 'text-text-primary'"
                                >
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-7 h-7 rounded-md bg-surface-muted border border-border flex items-center justify-center shrink-0 text-muted transition-transform">
                                            <x-ui.icon name="x" size="xs" />
                                        </div>
                                        <div class="min-w-0">
                                            <div class="text-xs font-semibold leading-tight truncate">Tanpa Tombol Kedua (Kosong)</div>
                                            <div class="text-xs text-muted leading-tight truncate mt-0.5">Slide carousel hanya menampilkan 1 tombol utama</div>
                                        </div>
                                    </div>
                                    <span x-show="!secLink && !secIsCustom" class="text-brand-primary shrink-0">
                                        <x-ui.icon name="check" size="xs" />
                                    </span>
                                </button>
                            </div>

                            @foreach($ctaDestinations as $groupName => $items)
                                <div>
                                    <div class="px-2.5 py-1 text-xs font-bold uppercase tracking-wider text-muted">
                                        {{ $groupName }}
                                    </div>
                                    <div class="space-y-0.5">
                                        @foreach($items as $item)
                                            <button 
                                                type="button" 
                                                @click="selectSec('{{ $item['url'] }}', '{{ $item['label'] }}', '{{ $item['icon'] }}', '{{ $item['defaultText'] }}', '{{ $item['desc'] }}')"
                                                class="w-full flex items-center justify-between gap-3 px-2.5 py-2 rounded-lg text-left transition hover:bg-surface-muted cursor-pointer group"
                                                :class="secLink === '{{ $item['url'] }}' && !secIsCustom ? 'bg-brand-primary/5 text-brand-primary font-semibold' : 'text-text-primary'"
                                            >
                                                <div class="flex items-center gap-2.5 min-w-0">
                                                    <div class="w-7 h-7 rounded-md bg-surface-muted border border-border flex items-center justify-center shrink-0 text-brand-primary transition-transform">
                                                        <x-ui.icon :name="$item['icon']" size="xs" />
                                                    </div>
                                                    <div class="min-w-0">
                                                        <div class="text-xs font-semibold leading-tight truncate">{{ $item['label'] }}</div>
                                                        <div class="text-xs text-muted leading-tight truncate mt-0.5">{{ $item['desc'] }}</div>
                                                    </div>
                                                </div>
                                                <span x-show="secLink === '{{ $item['url'] }}' && !secIsCustom" class="text-brand-primary shrink-0">
                                                    <x-ui.icon name="check" size="xs" />
                                                </span>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach

                            <div class="border-t border-border pt-1">
                                <button 
                                    type="button" 
                                    @click="selectSec('', 'Tautan Kustom / Masukkan URL Manual', 'external-link', '', 'Ketik URL kustom atau tautan eksternal', true)"
                                    class="w-full flex items-center justify-between gap-3 px-2.5 py-2 rounded-lg text-left transition hover:bg-surface-muted cursor-pointer group"
                                    :class="secIsCustom ? 'bg-brand-primary/5 text-brand-primary font-semibold' : 'text-text-primary'"
                                >
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-7 h-7 rounded-md bg-surface-muted border border-border flex items-center justify-center shrink-0 text-brand-primary transition-transform">
                                            <x-ui.icon name="external-link" size="xs" />
                                        </div>
                                        <div class="min-w-0">
                                            <div class="text-xs font-semibold leading-tight truncate">Tautan Kustom / Masukkan URL Manual...</div>
                                            <div class="text-xs text-muted leading-tight truncate mt-0.5">Ketik tautan halaman khusus atau URL eksternal</div>
                                        </div>
                                    </div>
                                    <span x-show="secIsCustom" class="text-brand-primary shrink-0">
                                        <x-ui.icon name="check" size="xs" />
                                    </span>
                                </button>
                            </div>
                        </div>

                        {{-- Hidden Form Input if Preset Selected --}}
                        <input type="hidden" name="secondary_cta_link" :value="secLink" :disabled="secIsCustom">

                        {{-- Custom Link Input if Custom Selected --}}
                        <div x-show="secIsCustom" x-cloak class="mt-2 space-y-1">
                            <label for="secondary_cta_link_custom" class="text-xs font-semibold text-text-primary flex items-center gap-1">
                                <x-ui.icon name="external-link" size="xs" class="text-brand-primary" />
                                <span>Ketik URL / Link Khusus:</span>
                            </label>
                            <input 
                                id="secondary_cta_link_custom" 
                                type="text" 
                                name="secondary_cta_link" 
                                x-model="secLink" 
                                :disabled="!secIsCustom"
                                placeholder="Contoh: https://... atau /halaman-khusus" 
                                class="w-full min-h-[38px] rounded-lg border border-border bg-surface px-3 py-1.5 text-xs font-mono text-text-primary focus:border-brand-primary focus:outline-none"
                            >
                            <p class="text-xs text-muted">Awali dengan <code>/</code> untuk rute dalam website, atau <code>https://</code> untuk situs eksternal.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div>
            <label for="promo_badge" class="mb-1.5 block text-xs font-semibold text-text-primary">Teks chip promo mengambang (opsional)</label>
            <input id="promo_badge" name="promo_badge" value="{{ old('promo_badge', $slide->promo_badge) }}" placeholder="Contoh: Hydra Facial Diskon 20%" class="w-full rounded-lg border border-border bg-surface px-3.5 py-2 text-sm text-text-primary placeholder:text-muted focus:border-border-default focus:outline-none focus:ring-1 focus:ring-focus/10">
            <p class="mt-1 text-xs text-muted">Akan tampil sebagai kotak badge melayang di atas foto slide.</p>
        </div>
    </div>

    {{-- Trust Badges --}}
    <div class="rounded-lg border border-border bg-surface-muted/60 p-5 space-y-3"
         x-data="{
             badges: {{ json_encode(old('trust_badges', $slide->trust_badges ?? [['text' => 'Dokter Berpengalaman'], ['text' => 'Formula Teruji Klinis'], ['text' => 'Ruang Steril & Nyaman']])) }},
             addBadge() { if (this.badges.length < 5) this.badges.push({ text: '' }); },
             removeBadge(i) { this.badges.splice(i, 1); }
         }">
        <div class="flex items-center justify-between">
            <div>
                <h4 class="text-xs font-bold text-text-primary">Poin kepercayaan (trust badges)</h4>
                <p class="text-xs text-muted mt-0.5">Tampil sebagai pill di bawah tombol CTA. Maksimal 5 item.</p>
            </div>
            <button type="button" @click="addBadge()"
                    class="inline-flex items-center gap-1 rounded-lg border border-border bg-surface px-2.5 py-1.5 text-xs font-semibold text-text-primary hover:bg-surface-muted transition cursor-pointer"
                    x-show="badges.length < 5">
                <x-ui.icon name="plus" size="xs" /> Tambah
            </button>
        </div>

        <template x-for="(badge, index) in badges" :key="index">
            <div class="flex items-center gap-2">
                <input
                    :name="'trust_badges[' + index + '][text]'"
                    x-model="badge.text"
                    type="text"
                    placeholder="Contoh: Dokter Berpengalaman"
                    class="flex-1 rounded-lg border border-border bg-surface px-3 py-2 text-xs text-text-primary placeholder:text-muted focus:border-border-default focus:outline-none focus:ring-1 focus:ring-focus/10"
                >
                <button type="button" @click="removeBadge(index)"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-danger/30 bg-surface text-danger hover:bg-danger-subtle/80 transition cursor-pointer shrink-0">
                    <x-ui.icon name="x" size="xs" />
                </button>
            </div>
        </template>

        <p class="text-xs text-muted italic" x-show="badges.length === 0">Kosong — trust badges tidak akan ditampilkan di slide ini.</p>
    </div>

    {{-- Status Aktif Checkbox --}}
    <div class="pt-2">
        <label class="flex items-center gap-2.5 text-xs font-semibold text-text-primary cursor-pointer select-none">
            <input type="hidden" name="is_active" value="0">
            <input 
                type="checkbox" 
                name="is_active" 
                value="1" 
                @checked(old('is_active', $slide->is_active ?? true)) 
                class="rounded border-border text-text-primary focus:ring-focus h-4 w-4"
            >
            <span>Aktifkan slide banner ini di beranda</span>
        </label>
    </div>

    {{-- Submit / Cancel buttons --}}
    <div class="mt-7 flex flex-wrap gap-3 border-t border-border pt-5">
        <x-ui.button type="submit" variant="primary" size="md" class="hover:translate-y-0 active:translate-y-0">
            {{ ($editing ?? ($slide->exists ?? false)) ? 'Simpan perubahan slide' : 'Tambahkan slide banner' }}
        </x-ui.button>
        <x-ui.button variant="outline" size="md" href="{{ route('admin.hero-slides.index') }}">
            Batal
        </x-ui.button>
    </div>
</form>
