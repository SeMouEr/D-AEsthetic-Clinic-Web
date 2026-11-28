@php($editing = $member->exists)
@php($specialties = old('specialties', is_array($member->specialties) ? implode(', ', $member->specialties) : ''))

<form
    method="POST"
    action="{{ $editing ? route('admin.team-members.update', $member) : route('admin.team-members.store') }}"
    enctype="multipart/form-data"
    class="w-full rounded-lg border border-border-default bg-surface-raised p-5 shadow-none sm:p-7"
    x-data="{
        previewUrl: @js(old('image_url', $editing ? $member->photo_url : '')),
        isDragging: false,
        cropModalOpen: false,
        cropImage: null,
        cropZoom: 1,
        cropOffsetX: 0,
        cropOffsetY: 0,
        cropDragging: false,
        cropLastX: 0,
        cropLastY: 0,
        cropError: '',
        cropCanvasWidth: 600,
        cropCanvasHeight: 800,
        handlePhotoDrop(event) {
            this.isDragging = false;
            const file = event.dataTransfer?.files?.[0];
            if (!file) return;
            this.processFile(file);
        },
        handlePhotoSelect(event) {
            const file = event.target.files?.[0];
            if (!file) return;
            this.processFile(file);
        },
        processFile(file) {
            this.cropError = '';
            if (!file.type.startsWith('image/')) {
                this.cropError = 'Harap pilih file gambar (JPG, PNG, atau WebP).';
                return;
            }
            if (file.size > 20 * 1024 * 1024) {
                this.cropError = 'Ukuran file foto profil terlalu besar. Maksimal 20 MB untuk diproses.';
                return;
            }

            const previewUrl = URL.createObjectURL(file);
            this.previewUrl = previewUrl;
            this.openCropper(previewUrl);
        },
        openCropper(url) {
            if (!url) return;

            this.cropError = '';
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
                this.cropError = 'Gambar gagal dimuat untuk proses crop. Silakan gunakan file gambar lain.';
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

            const rect = this.$refs.cropCanvas.getBoundingClientRect();
            this.cropOffsetX += (event.clientX - this.cropLastX) * (this.cropCanvasWidth / rect.width);
            this.cropOffsetY += (event.clientY - this.cropLastY) * (this.cropCanvasHeight / rect.height);
            this.cropLastX = event.clientX;
            this.cropLastY = event.clientY;
            this.drawCrop();
        },
        stopCropDrag() {
            this.cropDragging = false;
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

                    const croppedFile = new File([blob], 'team-member-cropped.webp', { type: 'image/webp' });
                    const transfer = new DataTransfer();
                    transfer.items.add(croppedFile);
                    this.$refs.photoFile.files = transfer.files;
                    this.previewUrl = URL.createObjectURL(croppedFile);
                    this.cropModalOpen = false;
                }, 'image/webp', 0.9);
            } catch (error) {
                this.cropError = 'Gagal menyimpan hasil crop gambar.';
            }
        }
    }"
>
    @csrf
    @if($editing) @method('PUT') @endif

    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="name" class="mb-1.5 block text-xs font-semibold text-text-primary">Nama <span class="text-danger">*</span></label>
            <input id="name" name="name" value="{{ old('name', $member->name) }}" required class="w-full rounded-lg border border-border-default px-3 py-2 text-sm text-text-primary focus:border-border-default focus:outline-none focus:ring-2 focus:ring-focus">
            @error('name') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="role" class="mb-1.5 block text-xs font-semibold text-text-primary">Jabatan <span class="text-danger">*</span></label>
            <input id="role" name="role" value="{{ old('role', $member->role) }}" required placeholder="Contoh: Senior Beauty Therapist" class="w-full rounded-lg border border-border-default px-3 py-2 text-sm text-text-primary focus:border-border-default focus:outline-none focus:ring-2 focus:ring-focus">
            @error('role') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
        </div>
        <div class="sm:col-span-2">
            <label for="member_type" class="mb-1.5 block text-xs font-semibold text-text-primary">Jenis anggota <span class="text-danger">*</span></label>
            <select id="member_type" name="member_type" class="w-full rounded-lg border border-border-default px-3 py-2 text-sm text-text-primary focus:border-border-default focus:outline-none focus:ring-2 focus:ring-focus">
                @foreach(['beautician' => 'Beautician', 'doctor' => 'Dokter', 'staff' => 'Staf'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('member_type', $member->member_type) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-text-secondary">Urutan tampil diatur otomatis; gunakan tombol panah Naik/Turun pada daftar Tim &amp; Dokter untuk menggeser posisi.</p>
            <p class="mt-1 text-xs text-text-secondary">
                Judul dan deskripsi seksi Dokter/Beautician pada halaman Tentang Kami diatur terpusat di
                @if(auth()->user()?->isOwner())
                    <a href="{{ route('admin.settings') }}" class="font-semibold text-text-link hover:underline">Pengaturan Klinik (tab Konten halaman website)</a>.
                @else
                    <span class="font-semibold text-text-primary">Pengaturan Klinik (tab Konten halaman website)</span>.
                @endif
            </p>
        </div>
    </div>

    <div class="mt-5">
        <label for="bio" class="mb-1.5 block text-xs font-semibold text-text-primary">Deskripsi singkat</label>
        <textarea id="bio" name="bio" rows="4" class="w-full rounded-lg border border-border-default px-3 py-2 text-sm text-text-primary focus:border-border-default focus:outline-none focus:ring-2 focus:ring-focus">{{ old('bio', $member->bio) }}</textarea>
    </div>
    <div class="mt-5">
        <label for="specialties" class="mb-1.5 block text-xs font-semibold text-text-primary">Keahlian</label>
        <input id="specialties" name="specialties" value="{{ $specialties }}" placeholder="Contoh: Hydra Facial, Acne Care, Aftercare" class="w-full rounded-lg border border-border-default px-3 py-2 text-sm text-text-primary focus:border-border-default focus:outline-none focus:ring-2 focus:ring-focus">
        <p class="mt-1 text-xs text-text-secondary">Pisahkan setiap keahlian dengan koma.</p>
    </div>
    {{-- Foto Profil Dokter / Tim Medis & Crop --}}
    <div class="mt-6 rounded-lg border border-border-default bg-surface-muted/60 p-5 space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h4 class="text-xs font-bold text-text-primary">Foto Profil Dokter / Tim Medis</h4>
                <p class="text-xs text-text-secondary">Foto portrait resmi dokter atau beautician dengan latar bersih.</p>
            </div>
            <span class="rounded-sm bg-surface-muted px-2.5 py-1 text-xs font-bold text-brand-primary shrink-0">3:4 · 600 × 800 px</span>
        </div>

        <!-- Panduan Spesifikasi Upload -->
        <div class="flex flex-wrap items-center gap-1.5 text-xs text-text-secondary">
            <span class="inline-flex items-center gap-1 font-medium bg-surface-raised px-2 py-0.5 rounded-md border border-border-default shadow-none">
                <span class="w-1.5 h-1.5 rounded-full bg-success"></span>
                Rasio: <strong class="text-text-primary">3:4 Portrait</strong> (600 × 800 px)
            </span>
            <span class="inline-flex items-center gap-1 font-medium bg-surface-raised px-2 py-0.5 rounded-md border border-border-default shadow-none">
                <span class="w-1.5 h-1.5 rounded-full bg-brand-secondary"></span>
                Maks. <strong class="text-text-primary">20 MB</strong> (auto kompres &lt;3 MB)
            </span>
            <span class="inline-flex items-center gap-1 font-medium bg-surface-raised px-2 py-0.5 rounded-md border border-border-default shadow-none">
                <span class="w-1.5 h-1.5 rounded-full bg-brand-accent"></span>
                <strong class="text-text-primary">JPG, PNG, WebP</strong>
            </span>
            <span class="inline-flex items-center gap-1 font-medium bg-warning-subtle text-warning px-2 py-0.5 rounded-md border border-warning/30">
                Auto-crop pop-up saat file dipilih
            </span>
        </div>

        <div class="grid gap-5 md:grid-cols-3 items-center">
            {{-- Drag & Drop Upload Zone (Replacing link URL & default file input) --}}
            <div class="md:col-span-2">
                <div 
                    @dragover.prevent="isDragging = true"
                    @dragleave.prevent="isDragging = false"
                    @drop.prevent="handlePhotoDrop($event)"
                    :class="isDragging ? 'border-brand-primary bg-brand-primary/5 ring-2 ring-brand-primary/20' : 'border-border-default bg-surface-raised hover:bg-surface-muted/40 hover:border-border-strong'"
                    class="relative flex flex-col items-center justify-center p-6 border-2 border-dashed rounded-lg transition-all duration-200 cursor-pointer text-center group"
                    @click="$refs.photoFile.click()"
                >
                    <input 
                        id="photo" 
                        x-ref="photoFile" 
                        type="file" 
                        name="photo" 
                        accept="image/png,image/jpeg,image/webp" 
                        @change="handlePhotoSelect($event)" 
                        class="hidden"
                    >
                    <div class="w-12 h-12 rounded-lg bg-surface-muted text-brand-primary flex items-center justify-center mb-2.5 border border-border-subtle transition-transform shadow-none">
                        <x-ui.icon name="upload" size="md" />
                    </div>
                    <p class="text-sm font-semibold text-text-primary">
                        Tarik &amp; lepas foto ke sini, atau <span class="text-brand-primary underline decoration-1 underline-offset-2">pilih file</span>
                    </p>
                    <p class="text-xs text-text-secondary mt-1">
                        Format JPG, PNG, atau WebP (maks. 20 MB). Pop-up crop langsung muncul untuk penyesuaian.
                    </p>
                </div>
                @error('photo') <p class="mt-1.5 text-xs text-danger font-medium">{{ $message }}</p> @enderror
            </div>

            {{-- Live Preview Box & Re-Crop Trigger --}}
            <div class="flex flex-col items-center justify-center">
                <span class="text-xs font-semibold text-text-secondary mb-1.5 block">Pratinjau Foto (3:4)</span>
                <div class="relative h-40 w-30 overflow-hidden rounded-lg border-2 border-dashed border-border-default bg-surface-raised flex items-center justify-center shadow-none">
                    <template x-if="previewUrl">
                        <img :src="previewUrl" alt="Preview foto profil" class="h-full w-full object-cover" decoding="async">
                    </template>
                    <template x-if="!previewUrl">
                        <div class="flex flex-col items-center justify-center px-2 text-center text-xs text-text-secondary">
                            <x-ui.icon name="user" size="lg" class="text-text-muted mb-1" />
                            <span>Belum ada foto</span>
                        </div>
                    </template>
                </div>
                <button 
                    type="button" 
                    x-show="previewUrl" 
                    @click="openCropper(previewUrl)" 
                    class="mt-2 inline-flex items-center gap-1.5 rounded-lg border border-border-default bg-surface px-3 py-1.5 text-xs font-semibold text-text-primary transition hover:bg-brand-primary hover:text-white hover:border-brand-primary shadow-none cursor-pointer"
                >
                    <x-ui.icon name="crop" size="xs" />
                    <span>Crop Ulang</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Crop Modal with Real 3:4 Visual Scale Guide --}}
    <div x-show="cropModalOpen" x-cloak x-transition class="fixed inset-0 z-[120] flex items-center justify-center bg-brand-primary/75 p-4">
        <div @click.outside="cropModalOpen = false" class="w-full max-w-lg rounded-lg border border-border-default bg-surface-raised p-5 shadow-overlay sm:p-6 text-text-primary">
            <div class="flex items-start justify-between gap-4 border-b border-border-default pb-3">
                <div>
                    <h3 class="font-sans text-lg font-bold text-text-primary">Atur Crop Foto Profil</h3>
                    <p class="mt-0.5 text-xs text-text-secondary">Geser dan perbesar foto. Area crop menggunakan skala rasio 3:4.</p>
                </div>
                <button type="button" @click="cropModalOpen = false" class="text-2xl leading-none text-text-secondary hover:text-text-primary p-1 cursor-pointer" aria-label="Tutup">&times;</button>
            </div>

            {{-- Real Scale Guide Info Bar --}}
            <div class="flex items-center justify-between bg-surface-muted/60 px-3 py-2 rounded-md border border-border-subtle text-xs text-text-secondary mt-4">
                <div class="flex items-center gap-1.5 font-medium text-text-primary">
                    <x-ui.icon name="crop" size="xs" class="text-brand-primary" />
                    <span>Ukuran Skala Riil: <strong class="text-brand-primary font-mono">3:4 Portrait (600 × 800 px)</strong></span>
                </div>
                <span class="text-xs text-text-muted">Posisikan wajah di sepertiga atas</span>
            </div>

            {{-- Crop Canvas Box with Real Visual Guide Overlay --}}
            <div class="relative mx-auto mt-4 max-w-xs overflow-hidden rounded-lg border-2 border-border-default/40 bg-brand-primary select-none shadow-none">
                <canvas 
                    x-ref="cropCanvas" 
                    width="600" 
                    height="800" 
                    @pointerdown="startCropDrag($event)" 
                    @pointermove="moveCropDrag($event)" 
                    @pointerup="stopCropDrag()" 
                    @pointerleave="stopCropDrag()" 
                    class="block aspect-[3/4] h-auto w-full cursor-grab touch-none active:cursor-grabbing"
                ></canvas>

                {{-- Real Visual Guide Overlay (Rule of Thirds + Face & Shoulder Silhouette) --}}
                <div class="pointer-events-none absolute inset-0 flex flex-col justify-between">
                    {{-- Grid rule-of-thirds --}}
                    <div class="absolute inset-0 grid grid-cols-3 grid-rows-3">
                        <div class="border-r border-b border-white/20"></div>
                        <div class="border-r border-b border-white/20"></div>
                        <div class="border-b border-white/20"></div>
                        <div class="border-r border-b border-white/20"></div>
                        <div class="border-r border-b border-white/20"></div>
                        <div class="border-b border-white/20"></div>
                        <div class="border-r border-b border-white/20"></div>
                        <div class="border-r border-b border-white/20"></div>
                        <div></div>
                    </div>

                    {{-- Head/Face Oval Guide --}}
                    <div class="absolute inset-x-0 top-[12%] flex flex-col items-center">
                        <div class="w-32 h-40 rounded-[50%] border-2 border-dashed border-brand-accent/80 shadow-[0_0_0_9999px_rgba(0,0,0,0.22)] flex items-center justify-center">
                            <span class="bg-brand-primary/80 text-brand-accent text-xs font-bold px-2 py-0.5 rounded tracking-wide">
                                Area Wajah Dokter
                            </span>
                        </div>
                        <div class="mt-2 text-center">
                            <span class="text-xs font-medium text-white/90 drop-shadow-none bg-black/40 px-2 py-0.5 rounded-sm">
                                Bahu &amp; Dada
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <p x-show="cropError" x-text="cropError" class="mt-3 rounded-lg bg-danger-subtle border border-danger/30 px-3 py-2 text-xs font-medium text-danger"></p>

            <div class="mt-4 flex items-center gap-3">
                <label for="crop_zoom" class="text-xs font-semibold text-text-primary">Perbesar (Zoom)</label>
                <input id="crop_zoom" type="range" min="1" max="3" step="0.05" x-model.number="cropZoom" @input="drawCrop()" class="w-full accent-brand-primary cursor-pointer">
                <span class="w-12 text-right text-xs font-mono font-bold text-text-secondary" x-text="cropZoom.toFixed(2) + 'x'"></span>
            </div>

            <div class="mt-5 flex justify-end gap-2.5 border-t border-border-default pt-4">
                <button type="button" @click="cropModalOpen = false" class="rounded-lg border border-border-default px-4 py-2 text-xs font-semibold text-text-secondary hover:bg-surface-muted transition cursor-pointer">Batal</button>
                <button type="button" @click="applyCrop()" class="rounded-lg bg-brand-primary px-4 py-2 text-xs font-semibold text-white hover:bg-brand-primary/90 transition shadow-none cursor-pointer">Gunakan Hasil Crop</button>
            </div>
        </div>
    </div>
    <label class="mt-5 flex items-center gap-2 text-sm font-medium text-text-primary"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $member->is_active)) class="rounded border-border-default text-text-primary focus:ring-focus"> Tampilkan profil di halaman Tentang</label>
    <div class="mt-7 flex flex-wrap gap-3 border-t border-border-default pt-5">
        <x-ui.button type="submit" variant="primary" size="md" class="hover:translate-y-0 active:translate-y-0">{{ $editing ? 'Simpan Perubahan' : 'Tambah Profil' }}</x-ui.button>
        <x-ui.button variant="outline" size="md" href="{{ route('admin.team-members.index') }}">Batal</x-ui.button>
    </div>
</form>
