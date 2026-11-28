@extends('layouts.admin')

@section('content')
<script>
    function galleryManagerData() {
        return {
            showCreateModal: false,
            showEditModal: false,
            featuredState: @js($items->mapWithKeys(fn ($item) => [$item->id => (bool) $item->is_featured])->all()),
            publishedState: @js($items->mapWithKeys(fn ($item) => [$item->id => (bool) $item->is_published])->all()),
            publishedCount: {{ (int) $stats['published'] }},
            toast: { show: false, type: 'success', message: '' },

            showToast(message, type = 'success') {
                this.toast = { show: true, type, message };
                clearTimeout(this.toastTimer);
                this.toastTimer = setTimeout(() => this.toast.show = false, 3200);
            },

            async toggleStatus(id) {
                // Optimistic UI update seketika — tanpa reload dan tanpa loading spinner
                const previousState = Boolean(this.publishedState[id]);
                const nextState = !previousState;
                this.publishedState[id] = nextState;
                this.publishedCount += nextState ? 1 : -1;

                try {
                    const response = await fetch('{{ url('admin/gallery') }}/' + id + '/toggle', {
                        method: 'PATCH',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}'
                        }
                    });
                    const data = await response.json();

                    if (!response.ok || !data.success) {
                        throw new Error(data.message || 'Gagal mengubah status foto.');
                    }

                    this.showToast(data.message || (nextState ? 'Foto galeri berhasil ditampilkan.' : 'Foto galeri berhasil dinonaktifkan.'));
                } catch (error) {
                    // Rollback jika terjadi gangguan jaringan
                    this.publishedState[id] = previousState;
                    this.publishedCount += previousState ? 1 : -1;
                    this.showToast(error.message || 'Gagal mengubah status foto.', 'error');
                }
            },

            async toggleFeatured(id) {
                // Optimistic UI update seketika — tanpa loading spinner
                const previousState = Boolean(this.featuredState[id]);
                const nextState = !previousState;
                this.featuredState[id] = nextState;

                try {
                    const response = await fetch('{{ url('admin/gallery') }}/' + id + '/toggle-featured', {
                        method: 'PATCH',
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}'
                        }
                    });
                    const data = await response.json();

                    if (!response.ok || !data.success) {
                        throw new Error(data.message || 'Status Featured gagal diperbarui.');
                    }

                    this.showToast(data.message || (nextState ? 'Foto ditandai sebagai featured.' : 'Foto batal dijadikan featured.'));
                } catch (error) {
                    this.featuredState[id] = previousState;
                    this.showToast(error.message || 'Status Featured gagal diperbarui.', 'error');
                }
            },

            // Lightbox for table previews
            previewLightbox: {
                open: false,
                url: '',
                title: ''
            },
            openPreview(url, title = '') {
                this.previewLightbox = {
                    open: true,
                    url: url,
                    title: title
                };
            },

            // Create Image & Crop state
            createPreviewUrl: '',
            createOriginalSourceUrl: '',
            createImageUrlInput: '',

            // Edit Image & Crop state
            editPreviewUrl: '',
            editOriginalSourceUrl: '',
            editImageUrlInput: '',

            editItem: {
                id: null,
                title: '',
                category: 'Before-After',
                body: '',
                sort_order: 0,
                image_url: '',
                is_published: true,
                is_featured: false
            },
            openEdit(it) {
                this.editItem = {
                    id: it.id,
                    title: it.title,
                    category: it.category || 'Before-After',
                    body: it.body || '',
                    sort_order: Number(it.sort_order || 0),
                    image_url: it.image_url || '',
                    is_published: Boolean(this.publishedState[it.id] !== undefined ? this.publishedState[it.id] : it.is_published),
                    is_featured: Boolean(this.featuredState[it.id] !== undefined ? this.featuredState[it.id] : it.is_featured)
                };
                const fullUrl = it.image_url 
                    ? (it.image_url.startsWith('http') ? it.image_url : '/storage/' + it.image_url)
                    : '';
                this.editPreviewUrl = fullUrl;
                this.editOriginalSourceUrl = fullUrl;
                this.editImageUrlInput = it.image_url && it.image_url.startsWith('http') ? it.image_url : '';
                this.showEditModal = true;
            },

            // Cropper state
            cropModalOpen: false,
            cropTarget: 'create', // 'create' | 'edit'
            isDragging: { create: false, edit: false },
            cropImage: null,
            cropImageUrl: '',
            cropZoom: 1,
            cropOffsetX: 0,
            cropOffsetY: 0,
            cropDragging: false,
            cropLastX: 0,
            cropLastY: 0,
            cropError: '',
            cropCanvasWidth: 800,
            cropCanvasHeight: 600, // 4:3 ratio for clinical photo & clinic facilities

            handleFileDrop(event, target) {
                this.isDragging[target] = false;
                const file = event.dataTransfer?.files?.[0];
                if (!file) return;
                this.processGalleryFile(file, target);
            },

            handleFileSelect(event, target) {
                const file = event.target.files?.[0];
                if (!file) return;
                this.processGalleryFile(file, target);
            },

            processGalleryFile(file, target) {
                this.cropError = '';
                if (!file.type.startsWith('image/')) {
                    this.cropError = 'Harap pilih file gambar (JPG, PNG, atau WebP).';
                    return;
                }
                if (file.size > 20 * 1024 * 1024) {
                    this.cropError = 'Ukuran file foto terlalu besar. Maksimal 20 MB untuk diproses.';
                    return;
                }
                this.cropTarget = target;
                const previewUrl = URL.createObjectURL(file);
                if (target === 'create') {
                    this.createOriginalSourceUrl = previewUrl;
                    this.createPreviewUrl = previewUrl;
                } else {
                    this.editOriginalSourceUrl = previewUrl;
                    this.editPreviewUrl = previewUrl;
                }
                this.openCropper(previewUrl, target);
            },

            openCropper(url, target = null) {
                if (target) this.cropTarget = target;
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
                    this.cropError = 'Foto dari tautan ini tidak mengizinkan crop otomatis. Silakan upload file langsung dari perangkat Anda.';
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
                context.fillStyle = '#0f172a';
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
                    const dataUrl = canvas.toDataURL('image/webp', 0.92);
                    const arr = dataUrl.split(',');
                    const mime = arr[0].match(/:(.*?);/)?.[1] || 'image/webp';
                    const bstr = atob(arr[1]);
                    let n = bstr.length;
                    const u8arr = new Uint8Array(n);
                    while (n--) {
                        u8arr[n] = bstr.charCodeAt(n);
                    }
                    const croppedFile = new File([u8arr], 'gallery-photo-cropped.webp', { type: mime });
                    const transfer = new DataTransfer();
                    transfer.items.add(croppedFile);

                    if (this.cropTarget === 'create') {
                        this.$refs.createImageFile.files = transfer.files;
                        this.createImageUrlInput = '';
                        this.createPreviewUrl = dataUrl;
                        this.showCreateModal = true;
                    } else {
                        this.$refs.editImageFile.files = transfer.files;
                        this.editImageUrlInput = '';
                        this.editPreviewUrl = dataUrl;
                        this.showEditModal = true;
                    }
                    this.cropModalOpen = false;
                } catch (error) {
                    this.cropError = 'Foto ini tidak mengizinkan crop. Silakan upload file foto dari komputer.';
                }
            },

            // Custom Confirmation Modal
            confirmModal: {
                open: false,
                title: '',
                message: '',
                submessage: '',
                confirmText: 'Ya, Hapus',
                cancelText: 'Batal',
                type: 'danger',
                actionUrl: '',
                method: 'DELETE'
            },
            confirmDeleteGallery(id, title) {
                this.confirmModal = {
                    open: true,
                    title: 'Hapus Foto Galeri',
                    message: `Apakah Anda yakin ingin menghapus foto "${title}"?`,
                    submessage: 'Foto ini akan dihapus secara permanen dari galeri dan tidak akan ditampilkan lagi di website utama.',
                    confirmText: 'Ya, Hapus Foto',
                    cancelText: 'Batal',
                    type: 'danger',
                    actionUrl: '{{ url('admin/gallery') }}/' + id,
                    method: 'DELETE'
                };
            },
            submitConfirmForm() {
                const form = this.$refs.customConfirmForm;
                form.action = this.confirmModal.actionUrl;
                this.$refs.customConfirmMethod.value = this.confirmModal.method;
                form.submit();
            }
        };
    }
</script>

    <div x-data="galleryManagerData()" class="space-y-6">

    <div
        x-show="toast.show"
        x-cloak
        x-transition
        class="fixed right-5 top-5 z-[70] max-w-sm rounded-lg border px-4 py-3 text-xs font-semibold shadow-none"
        :class="toast.type === 'error' ? 'border-danger/30 bg-danger-subtle text-danger' : 'border-success/30 bg-success-subtle text-success'"
        x-text="toast.message"
    ></div>

    {{-- Page Header --}}
    <x-admin.page-header 
        title="Galeri foto klinik" 
        subtitle="Kelola dokumentasi Before-After hasil perawatan, suasana klinik, dan fasilitas tindakan medis."
    >
        <x-slot name="actions">
            <x-ui.button 
                href="{{ route('gallery.index') }}" 
                target="_blank"
                rel="noopener"
                variant="secondary"
                size="sm"
                title="Buka halaman galeri publik di tab baru"
            >
                <span>Lihat di web</span>
                <x-ui.icon name="external-link" size="xs" class="ml-1 text-muted" />
            </x-ui.button>

            <x-ui.button 
                type="button" 
                @click.stop="showCreateModal = true"
                variant="primary"
                size="sm"
                iconLeft="plus"
            >
                <span>Tambah foto galeri</span>
            </x-ui.button>
        </x-slot>
    </x-admin.page-header>

    @if(session('success'))
        <div 
            x-data="{ show: true }" 
            x-show="show" 
            x-transition
            class="rounded-lg border border-success/30 bg-success-subtle p-4 shadow-none flex items-center justify-between gap-3 text-xs"
        >
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-success-subtle text-success flex items-center justify-center shrink-0 shadow-none">
                    <x-ui.icon name="check" size="sm" />
                </div>
                <div>
                    <h4 class="font-bold text-success text-xs">Berhasil</h4>
                    <p class="text-success mt-0.5 leading-relaxed">{{ session('success') }}</p>
                </div>
            </div>
            <button 
                type="button" 
                @click="show = false" 
                class="w-7 h-7 rounded-lg text-success hover:bg-success-subtle/80 flex items-center justify-center transition-colors cursor-pointer"
                title="Tutup notifikasi"
            >
                <x-ui.icon name="x" size="xs" />
            </button>
        </div>
    @endif

    @if(session('error'))
        <div 
            x-data="{ show: true }" 
            x-show="show" 
            x-transition
            class="rounded-lg border border-danger/30 bg-danger-subtle p-4 shadow-none flex items-center justify-between gap-3 text-xs"
        >
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-danger-subtle text-danger flex items-center justify-center shrink-0 shadow-none">
                    <x-ui.icon name="alert-triangle" size="sm" />
                </div>
                <div>
                    <h4 class="font-bold text-danger text-xs">Perhatian</h4>
                    <p class="text-danger mt-0.5 leading-relaxed">{{ session('error') }}</p>
                </div>
            </div>
            <button 
                type="button" 
                @click="show = false" 
                class="w-7 h-7 rounded-lg text-danger hover:bg-danger-subtle/80 flex items-center justify-center transition-colors cursor-pointer"
                title="Tutup notifikasi"
            >
                <x-ui.icon name="x" size="xs" />
            </button>
        </div>
    @endif

    {{-- KPI Strip (C2 Spec: 4 Kolom Terpadu Garis Rambut) --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 bg-surface-raised border border-border-default rounded-lg overflow-hidden divide-y sm:divide-y-0 sm:divide-x divide-border-default">
        <div class="p-4 sm:p-5">
            <span class="text-xs font-semibold text-muted uppercase tracking-wider block">Total foto</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-text-primary">{{ $stats['total'] }}</span>
                <span class="text-xs text-muted">foto</span>
            </div>
            <span class="text-xs text-muted mt-1 block">Arsip dokumentasi</span>
        </div>
        <div class="p-4 sm:p-5">
            <span class="text-xs font-semibold text-muted uppercase tracking-wider block">Tayang di web</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-text-primary" x-text="publishedCount">{{ $stats['published'] }}</span>
                <span class="text-xs text-muted">online</span>
            </div>
            <span class="text-xs text-muted mt-1 block">Tampil di galeri publik</span>
        </div>
        <div class="p-4 sm:p-5">
            <span class="text-xs font-semibold text-muted uppercase tracking-wider block">Before &amp; after</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-text-primary">{{ $stats['before_after'] }}</span>
                <span class="text-xs text-muted">dokumentasi</span>
            </div>
            <span class="text-xs text-muted mt-1 block">Dokumentasi hasil medis</span>
        </div>
        <div class="p-4 sm:p-5">
            <span class="text-xs font-semibold text-muted uppercase tracking-wider block">Fasilitas klinik</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-text-primary">{{ $stats['facilities'] }}</span>
                <span class="text-xs text-muted">ruangan</span>
            </div>
            <span class="text-xs text-muted mt-1 block">Suasana &amp; ruang tindakan</span>
        </div>
    </div>

    <div 
        x-data="seamlessTable({ 
            perPage: 10, 
            defaultSort: '{{ $sort === 'order' ? 'num_asc' : ($sort === 'order_desc' ? 'num_desc' : ($sort === 'newest' ? 'newest' : ($sort === 'oldest' ? 'oldest' : ($sort === 'title_asc' ? 'name_asc' : ($sort === 'title_desc' ? 'name_desc' : 'num_asc'))))) }}',
            defaultCategory: '{{ $category }}',
            defaultSearch: '{{ $search }}'
        })"
        class="space-y-4"
    >
        {{-- Filter Toolbar (100% Seamless Client-Side) --}}
        <div class="bg-surface-raised border border-border-default rounded-lg p-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex-1 flex flex-col sm:flex-row items-center gap-3">
                <div class="relative w-full sm:w-80">
                    <x-ui.icon name="search" size="xs" class="absolute left-3 top-2.5 text-muted pointer-events-none" />
                    <input 
                        type="search" 
                        x-model="searchQuery" 
                        placeholder="Cari foto galeri..." 
                        class="w-full h-9 rounded-md border border-border bg-surface-raised py-2 pl-9 pr-4 text-xs text-text-primary placeholder:text-muted focus:border-foreground focus:outline-none font-normal"
                    />
                </div>

                <div class="w-full sm:w-48">
                    <select x-model="selectedCategory" class="w-full h-9 rounded-md border border-border bg-surface-raised px-3 text-xs text-text-primary focus:border-foreground focus:outline-none cursor-pointer">
                        <option value="">Semua kategori</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="w-full sm:w-56">
                    <select x-model="sortBy" class="w-full h-9 rounded-md border border-border bg-surface-raised px-3 text-xs text-text-primary focus:border-foreground focus:outline-none cursor-pointer">
                        <option value="num_asc">Urutan tayang sesuai nomor</option>
                        <option value="num_desc">Urutan tayang dari akhir</option>
                        <option value="newest">Terbaru ditambahkan</option>
                        <option value="oldest">Terlama ditambahkan</option>
                        <option value="name_asc">Nama A–Z</option>
                        <option value="name_desc">Nama Z–A</option>
                    </select>
                </div>

                <button 
                    type="button"
                    x-show="searchQuery || (selectedCategory && selectedCategory !== '') || (sortBy !== 'num_asc')" 
                    @click="resetFilters(); sortBy = 'num_asc';"
                    class="h-9 px-3.5 inline-flex items-center justify-center rounded-md border border-border text-xs font-medium text-muted hover:text-text-primary hover:bg-surface-muted transition-colors touch-manipulation cursor-pointer shrink-0"
                >
                    Reset
                </button>
            </div>
        </div>

        {{-- Gallery Table --}}
        <x-admin.data-table title="Dokumentasi galeri" :total="count($items)" seamless defaultSort="num_asc">
            <x-slot name="headerActions">
                <span class="text-xs text-muted">
                    Urutan tayang publik diatur dari nomor urut foto.
                </span>
            </x-slot>
            <thead>
                <tr class="border-b border-border bg-surface-muted text-xs font-semibold text-muted">
                    <th class="py-3.5 px-4 w-28">Urutan</th>
                    <th class="py-3.5 px-4 w-20">Pratinjau</th>
                    <th class="py-3.5 px-4">Judul foto</th>
                    <th class="py-3.5 px-4">Kategori</th>
                    <th class="py-3.5 px-4">Keterangan</th>
                    <th class="py-3.5 px-4">Status & featured</th>
                    <th class="py-3.5 px-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border-subtle font-medium text-xs">
                @forelse($items as $g)
                    <tr 
                        data-sort-date="{{ $g->created_at?->timestamp }}"
                        data-sort-name="{{ $g->title }}"
                        data-sort-num="{{ (int) $g->sort_order }}"
                        data-sort-status="{{ $g->category }}"
                        data-filter-category="{{ $g->category }}"
                        data-is-featured="{{ $g->is_featured ? '1' : '0' }}"
                        class="hover:bg-surface-muted/50 transition-colors"
                    >
                    <td class="py-3.5 px-4 whitespace-nowrap">
                        <x-ui.sequence-order 
                            :order="$g->sort_order" 
                            :up-url="route('admin.gallery.move-up', $g)" 
                            :down-url="route('admin.gallery.move-down', $g)" 
                            :is-first="$loop->first" 
                            :is-last="$loop->last" 
                            layout="horizontal"
                            :name="$g->title"
                        />
                    </td>
                    <td class="py-3.5 px-4">
                        <div 
                            class="relative group cursor-pointer w-12 h-12 rounded-lg overflow-hidden bg-surface-muted border border-border shadow-none"
                            @click="openPreview('{{ str_starts_with($g->image_url, 'http') ? $g->image_url : asset('storage/' . $g->image_url) }}', '{{ addslashes($g->title) }}')"
                            title="Klik untuk melihat foto ukuran penuh"
                        >
                            <img 
                                src="{{ str_starts_with($g->image_url, 'http') ? $g->image_url : asset('storage/' . $g->image_url) }}" 
                                alt="{{ $g->title }}" 
                                class="w-full h-full object-cover " 
                                onerror="this.onerror=null;this.src='{{ asset('images/placeholder/gallery.jpg') }}';" loading="lazy" decoding="async"
                            />
                            <div class="absolute inset-0 bg-brand-primary/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white">
                                <x-ui.icon name="zoom-in" size="xs" />
                            </div>
                        </div>
                    </td>
                    <td class="py-3.5 px-4 font-bold text-text-primary">
                        {{ $g->title }}
                    </td>
                    <td class="py-3.5 px-4 whitespace-nowrap">
                        <span class="px-2 py-0.5 rounded-md text-xs font-semibold bg-surface-muted text-text-primary border border-border">
                            {{ $g->category }}
                        </span>
                    </td>
                    <td class="py-3.5 px-4 text-muted max-w-xs">
                        <span class="line-clamp-2">{{ $g->body ?: '-' }}</span>
                    </td>
                    <td class="py-3.5 px-4 whitespace-nowrap">
                        <span 
                            class="inline-flex items-center px-2.5 py-0.5 rounded-sm text-xs font-semibold border whitespace-nowrap transition-colors"
                            :class="publishedState[{{ $g->id }}] ? 'bg-success-subtle text-success border-success/30' : 'bg-surface-muted text-muted border-border'"
                        >
                            <span x-text="publishedState[{{ $g->id }}] ? 'Tayang' : 'Disembunyikan'">
                                {{ $g->is_published ? 'Tayang' : 'Disembunyikan' }}
                            </span>
                        </span>
                        <span x-show="featuredState[{{ $g->id }}]" x-cloak class="px-2 py-0.5 rounded-sm text-xs font-bold bg-warning-subtle text-warning border border-warning/30 ml-1">
                            Featured
                        </span>
                    </td>
                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                        <div class="flex items-center justify-end gap-1.5">
                            <x-ui.table-action 
                                type="edit" 
                                @click.stop="openEdit({{ json_encode($g) }})" 
                            />

                            <button 
                                type="button" 
                                @click.stop="toggleStatus({{ $g->id }})" 
                                class="inline-flex h-7 items-center gap-1.5 rounded-md border px-2.5 text-xs font-semibold shadow-none transition cursor-pointer"
                                :class="publishedState[{{ $g->id }}] ? 'border-warning/30 bg-warning-subtle text-warning hover:bg-warning-subtle/80 hover:border-warning/50' : 'border-success/30 bg-success-subtle text-success hover:bg-success-subtle/80 hover:border-success/50'"
                                :title="publishedState[{{ $g->id }}] ? 'Sembunyikan foto ini' : 'Tayangkan foto ini'"
                            >
                                <span x-show="publishedState[{{ $g->id }}]" class="inline-flex items-center gap-1.5">
                                    <x-ui.icon name="eye-off" size="xs" />
                                    <span>Nonaktifkan</span>
                                </span>
                                <span x-show="!publishedState[{{ $g->id }}]" class="inline-flex items-center gap-1.5">
                                    <x-ui.icon name="check" size="xs" />
                                    <span>Aktifkan</span>
                                </span>
                            </button>

                            <button
                                type="button"
                                @click.stop="toggleFeatured({{ $g->id }})"
                                class="inline-flex h-7 w-7 items-center justify-center rounded-md border text-xs shadow-none transition cursor-pointer"
                                :class="featuredState[{{ $g->id }}] ? 'border-warning/30 bg-warning-subtle text-warning hover:bg-warning-subtle/80' : 'border-border bg-surface-raised text-muted hover:border-warning/50 hover:bg-warning-subtle/80 hover:text-warning'"
                                :title="featuredState[{{ $g->id }}] ? 'Hapus dari beranda' : 'Tampilkan di beranda'"
                            >
                                <span x-show="featuredState[{{ $g->id }}]">
                                    <x-ui.icon name="star-filled" size="xs" />
                                </span>
                                <span x-show="!featuredState[{{ $g->id }}]">
                                    <x-ui.icon name="star" size="xs" />
                                </span>
                            </button>

                            <x-ui.table-action 
                                type="delete" 
                                @click.stop="confirmDeleteGallery({{ $g->id }}, '{{ addslashes($g->title) }}')" 
                                title="Hapus foto galeri ini" 
                            />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">
                        <x-ui.empty-state 
                            icon="photo" 
                            title="Belum ada foto" 
                            description="Unggah foto fasilitas, ruangan konsultasi, atau dokumentasi klinik lainnya." 
                            actionText="Tambah foto galeri"
                            actionClick="showCreateModal = true"
                        />
                    </td>
                </tr>
            @endforelse
        </tbody>
    </x-admin.data-table>
    </div>

    {{-- MODAL TAMBAH FOTO (WITH CROP & LIVE PREVIEW) --}}
    <div 
        x-show="showCreateModal" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-brand-primary/50 flex items-center justify-center p-4"
    >
        <div 
            @click.outside="!cropModalOpen && (showCreateModal = false)"
            class="bg-surface-raised rounded-lg max-w-xl w-full p-6 shadow-overlay border border-border-default space-y-4 max-h-[90vh] overflow-y-auto"
        >
            <div class="flex items-center justify-between border-b border-border-default pb-3">
                <h3 class="font-sans text-base font-bold text-text-primary">Tambah foto galeri baru</h3>
                <button type="button" @click="showCreateModal = false" class="p-1.5 rounded-lg text-text-secondary hover:bg-surface-muted transition-colors cursor-pointer" aria-label="Tutup modal">
                    <x-ui.icon name="x" size="xs" />
                </button>
            </div>

            <form action="{{ route('admin.gallery.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
                @csrf

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Judul foto / dokumentasi *</label>
                    <input type="text" name="title" required placeholder="Contoh: Hasil 3 Sesi PRP Acne Scar" class="w-full rounded-lg border border-border-control bg-surface p-2.5 text-xs text-text-primary placeholder:text-text-muted focus:outline-none focus:border-brand-primary" />
                </div>

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Kategori *</label>
                    <select name="category" required class="w-full rounded-lg border border-border-control bg-surface p-2.5 text-xs text-text-primary focus:outline-none focus:border-brand-primary cursor-pointer">
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-text-secondary">Foto baru otomatis masuk urutan paling bawah; gunakan tombol panah Naik/Turun di tabel untuk mengatur posisi.</p>
                </div>

                {{-- Foto Galeri Upload, Crop & Preview --}}
                <div class="rounded-lg border border-border-default bg-surface/50 p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <h4 class="text-xs font-bold text-text-primary">Foto / Dokumentasi Klinik *</h4>
                            <p class="text-xs text-muted">Foto galeri yang jernih dan beresolusi baik.</p>
                        </div>
                        <span class="rounded-sm bg-surface-muted px-2.5 py-1 text-xs font-bold text-brand-primary shrink-0">4:3 · 800 × 600 px</span>
                    </div>

                    <!-- Panduan Spesifikasi Upload -->
                    <div class="flex flex-wrap items-center gap-1.5 text-xs text-text-primary">
                        <span class="inline-flex items-center gap-1 font-medium bg-surface px-2 py-0.5 rounded-md border border-border shadow-none">
                            <span class="w-1.5 h-1.5 rounded-full bg-success"></span>
                            Rasio: <strong class="text-text-primary">4:3 Landscape</strong> (800 × 600 px)
                        </span>
                        <span class="inline-flex items-center gap-1 font-medium bg-surface px-2 py-0.5 rounded-md border border-border shadow-none">
                            <span class="w-1.5 h-1.5 rounded-full bg-brand-secondary"></span>
                            Maks. <strong class="text-text-primary">20 MB</strong> (auto kompres WebP)
                        </span>
                        <span class="inline-flex items-center gap-1 font-medium bg-surface px-2 py-0.5 rounded-md border border-border shadow-none">
                            <span class="w-1.5 h-1.5 rounded-full bg-brand-accent"></span>
                            <strong class="text-text-primary">JPG, PNG, WebP</strong>
                        </span>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3 items-center">
                        <div class="sm:col-span-2">
                            <div 
                                @dragover.prevent="isDragging.create = true"
                                @dragleave.prevent="isDragging.create = false"
                                @drop.prevent="handleFileDrop($event, 'create')"
                                :class="isDragging.create ? 'border-brand-primary bg-brand-primary/5 ring-2 ring-brand-primary/20' : 'border-border bg-surface hover:bg-surface-muted/40 hover:border-border-strong'"
                                class="relative flex flex-col items-center justify-center p-5 border-2 border-dashed rounded-lg transition-all duration-200 cursor-pointer text-center group"
                                @click="$refs.createImageFile.click()"
                            >
                                <input 
                                    x-ref="createImageFile"
                                    type="file" 
                                    name="image_file" 
                                    accept="image/png,image/jpeg,image/jpg,image/webp" 
                                    @change="handleFileSelect($event, 'create')"
                                    class="hidden"
                                >
                                <div class="w-10 h-10 rounded-lg bg-surface-muted text-brand-primary flex items-center justify-center mb-2 border border-border shadow-none transition-transform">
                                    <x-ui.icon name="upload" size="md" />
                                </div>
                                <p class="text-xs sm:text-sm font-semibold text-text-primary">
                                    Tarik &amp; lepas foto ke sini, atau <span class="text-brand-primary underline decoration-1 underline-offset-2">pilih file</span>
                                </p>
                                <p class="text-xs text-muted mt-0.5">
                                    Format JPG, PNG, atau WebP. Pop-up crop langsung muncul untuk penyesuaian framing.
                                </p>
                            </div>
                        </div>

                        {{-- Live Preview Box & Crop Trigger --}}
                        <div class="flex flex-col items-center justify-center">
                            <span class="text-xs font-semibold text-muted mb-1.5 block">Pratinjau (4:3)</span>
                            <div class="relative h-24 w-32 rounded-lg border-2 border-dashed border-border bg-surface flex items-center justify-center overflow-hidden shadow-none">
                                <template x-if="createPreviewUrl">
                                    <img :src="createPreviewUrl" alt="Pratinjau foto" class="h-full w-full object-cover" decoding="async">
                                </template>
                                <template x-if="!createPreviewUrl">
                                    <div class="text-center p-2 text-muted">
                                        <x-ui.icon name="image" size="md" class="mx-auto mb-1 text-muted" />
                                        <span class="text-xs block">Belum ada foto</span>
                                    </div>
                                </template>
                            </div>
                            <button 
                                type="button" 
                                x-show="createPreviewUrl" 
                                @click.stop="openCropper(createOriginalSourceUrl || createPreviewUrl, 'create')" 
                                class="mt-2 inline-flex items-center gap-1.5 rounded-lg border border-border bg-surface px-2.5 py-1 text-xs font-semibold text-text-primary hover:bg-surface-muted transition cursor-pointer shadow-none"
                            >
                                <x-ui.icon name="crop" size="xs" />
                                <span>Crop Ulang</span>
                            </button>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Keterangan / caption (opsional)</label>
                    <textarea name="body" rows="2" placeholder="Catatan singkat tentang foto ini..." class="w-full rounded-lg border border-border bg-surface p-2.5 text-xs text-text-primary placeholder:text-muted focus:outline-none focus:border-border-default focus:ring-1 focus:ring-focus/10"></textarea>
                </div>

                <div class="flex items-center gap-4 pt-1">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-text-primary cursor-pointer">
                        <input type="checkbox" name="is_published" value="1" checked class="rounded border-border text-text-primary cursor-pointer" />
                        <span>Langsung tayang di website</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-text-primary cursor-pointer">
                        <input type="checkbox" name="is_featured" value="1" class="rounded border-border text-text-primary cursor-pointer" />
                        <span>Unggulan (featured) di beranda</span>
                    </label>
                </div>

                <div class="flex justify-end gap-2.5 pt-4 border-t border-border">
                    <button type="button" @click="showCreateModal = false" class="px-4 py-2 rounded-lg text-xs font-semibold text-text-primary hover:bg-surface-muted transition cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg text-xs font-semibold bg-brand-primary text-white hover:bg-brand-primary cursor-pointer shadow-none">Simpan foto</button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL EDIT FOTO (WITH CROP & LIVE PREVIEW) --}}
    <div 
        x-show="showEditModal" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-brand-primary/50 flex items-center justify-center p-4"
    >
        <div 
            @click.outside="!cropModalOpen && (showEditModal = false)"
            class="bg-surface-raised rounded-lg max-w-xl w-full p-6 shadow-overlay border border-border-default space-y-4 max-h-[90vh] overflow-y-auto"
        >
            <div class="flex items-center justify-between border-b border-border-default pb-3">
                <h3 class="font-sans text-base font-bold text-text-primary">Edit foto galeri</h3>
                <button type="button" @click="showEditModal = false" class="p-1.5 rounded-lg text-text-secondary hover:bg-surface-muted transition-colors cursor-pointer" aria-label="Tutup modal">
                    <x-ui.icon name="x" size="xs" />
                </button>
            </div>

            <form :action="'{{ url('admin/gallery') }}/' + editItem.id" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Judul foto *</label>
                    <input type="text" name="title" x-model="editItem.title" required class="w-full rounded-lg border border-border-control bg-surface p-2.5 text-xs text-text-primary placeholder:text-text-muted focus:outline-none focus:border-brand-primary" />
                </div>

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Kategori *</label>
                    <select name="category" x-model="editItem.category" required class="w-full rounded-lg border border-border-control bg-surface p-2.5 text-xs text-text-primary focus:outline-none focus:border-brand-primary cursor-pointer">
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-text-secondary">Gunakan tombol panah Naik/Turun pada tabel galeri untuk mengubah urutan tampil foto.</p>
                </div>

                {{-- Edit Foto Upload, Crop & Preview --}}
                <div class="rounded-lg border border-border-default bg-surface/50 p-4 space-y-3">
                    <div class="flex items-center justify-between">
                        <div>
                            <h4 class="text-xs font-bold text-text-primary">Ganti Foto / Dokumentasi</h4>
                            <p class="text-xs text-muted">Pilih foto baru atau sesuaikan crop foto saat ini.</p>
                        </div>
                        <span class="rounded-sm bg-surface-muted px-2.5 py-1 text-xs font-bold text-brand-primary shrink-0">4:3 · 800 × 600 px</span>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3 items-center">
                        <div class="sm:col-span-2">
                            <div 
                                @dragover.prevent="isDragging.edit = true"
                                @dragleave.prevent="isDragging.edit = false"
                                @drop.prevent="handleFileDrop($event, 'edit')"
                                :class="isDragging.edit ? 'border-brand-primary bg-brand-primary/5 ring-2 ring-brand-primary/20' : 'border-border bg-surface hover:bg-surface-muted/40 hover:border-border-strong'"
                                class="relative flex flex-col items-center justify-center p-5 border-2 border-dashed rounded-lg transition-all duration-200 cursor-pointer text-center group"
                                @click="$refs.editImageFile.click()"
                            >
                                <input 
                                    x-ref="editImageFile" 
                                    type="file" 
                                    name="image_file" 
                                    accept="image/png,image/jpeg,image/jpg,image/webp" 
                                    @change="handleFileSelect($event, 'edit')"
                                    class="hidden"
                                >
                                <div class="w-10 h-10 rounded-lg bg-surface-muted text-brand-primary flex items-center justify-center mb-2 border border-border shadow-none transition-transform">
                                    <x-ui.icon name="upload" size="md" />
                                </div>
                                <p class="text-xs sm:text-sm font-semibold text-text-primary">
                                    Tarik &amp; lepas foto baru ke sini, atau <span class="text-brand-primary underline decoration-1 underline-offset-2">pilih file</span>
                                </p>
                                <p class="text-xs text-muted mt-0.5">
                                    Format JPG, PNG, atau WebP. Pop-up crop langsung muncul untuk penyesuaian.
                                </p>
                            </div>
                        </div>

                        {{-- Live Preview Box & Crop Trigger --}}
                        <div class="flex flex-col items-center justify-center">
                            <span class="text-xs font-semibold text-muted mb-1.5 block">Pratinjau (4:3)</span>
                            <div class="relative h-24 w-32 rounded-lg border-2 border-dashed border-border bg-surface flex items-center justify-center overflow-hidden shadow-none">
                                <template x-if="editPreviewUrl">
                                    <img :src="editPreviewUrl" alt="Pratinjau foto" class="h-full w-full object-cover" decoding="async">
                                </template>
                                <template x-if="!editPreviewUrl">
                                    <div class="text-center p-2 text-muted">
                                        <x-ui.icon name="image" size="md" class="mx-auto mb-1 text-muted" />
                                        <span class="text-xs block">Belum ada foto</span>
                                    </div>
                                </template>
                            </div>
                            <button 
                                type="button" 
                                x-show="editPreviewUrl" 
                                @click.stop="openCropper(editOriginalSourceUrl || editPreviewUrl, 'edit')" 
                                class="mt-2 inline-flex items-center gap-1.5 rounded-lg border border-border bg-surface px-2.5 py-1 text-xs font-semibold text-text-primary hover:bg-surface-muted transition cursor-pointer shadow-none"
                            >
                                <x-ui.icon name="crop" size="xs" />
                                <span>Crop Ulang</span>
                            </button>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Keterangan / caption</label>
                    <textarea name="body" x-model="editItem.body" rows="2" class="w-full rounded-lg border border-border bg-surface p-2.5 text-xs text-text-primary placeholder:text-muted focus:outline-none focus:border-border-default focus:ring-1 focus:ring-focus/10"></textarea>
                </div>

                <div class="flex items-center gap-4 pt-1">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-text-primary cursor-pointer">
                        <input type="checkbox" name="is_published" value="1" x-model="editItem.is_published" class="rounded border-border text-text-primary cursor-pointer" />
                        <span>Status tayang (published)</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-text-primary cursor-pointer">
                        <input type="checkbox" name="is_featured" value="1" x-model="editItem.is_featured" class="rounded border-border text-text-primary cursor-pointer" />
                        <span>Unggulan (featured) di beranda</span>
                    </label>
                </div>

                <div class="flex justify-end gap-2.5 pt-4 border-t border-border">
                    <button type="button" @click="showEditModal = false" class="px-4 py-2 rounded-lg text-xs font-semibold text-text-primary hover:bg-surface-muted transition cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-lg text-xs font-semibold bg-brand-primary text-white hover:bg-brand-primary cursor-pointer shadow-none">Perbarui foto</button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL CROP GAMBAR GALERI (WITH REAL 4:3 VISUAL GUIDE) --}}
    <div 
        x-show="cropModalOpen" 
        x-cloak 
        @click.stop
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        :class="cropModalOpen ? 'pointer-events-auto' : 'pointer-events-none'"
        class="fixed inset-0 z-[120] flex items-center justify-center bg-brand-primary/75 p-4"
    >
        <div @click.outside="cropModalOpen = false" class="w-full max-w-2xl rounded-lg border border-border-default bg-surface-raised p-5 shadow-overlay sm:p-6 space-y-4 text-text-primary">
            <div class="flex items-start justify-between gap-4 border-b border-border-default pb-3">
                <div>
                    <h3 class="font-sans text-base font-bold text-text-primary">Atur Crop Foto Galeri &amp; Dokumentasi</h3>
                    <p class="mt-0.5 text-xs text-text-secondary">Geser atau perbesar foto agar sudut pandang dokumentasi proporsional.</p>
                </div>
                <button type="button" @click="cropModalOpen = false" class="p-1.5 rounded-lg text-text-secondary hover:bg-surface-muted transition cursor-pointer" aria-label="Tutup">
                    <x-ui.icon name="x" size="xs" />
                </button>
            </div>

            {{-- Real Scale Guide Info Bar --}}
            <div class="flex items-center justify-between bg-surface-muted/60 px-3.5 py-2 rounded-md border border-border-subtle text-xs text-text-secondary">
                <div class="flex items-center gap-1.5 font-medium text-text-primary">
                    <x-ui.icon name="crop" size="xs" class="text-brand-primary" />
                    <span>Ukuran Skala Riil: <strong class="text-brand-primary font-mono">4:3 Landscape (800 × 600 px)</strong></span>
                </div>
                <span class="text-xs text-text-muted">Gunakan garis panduan untuk simetri objek</span>
            </div>

            {{-- Crop Canvas Box with Real Visual Guide Overlay --}}
            <div class="relative overflow-hidden rounded-lg border border-border-default bg-brand-primary select-none shadow-none">
                <canvas 
                    x-ref="cropCanvas" 
                    width="800" 
                    height="600" 
                    @pointerdown="startCropDrag($event)" 
                    @pointermove="moveCropDrag($event)" 
                    @pointerup="stopCropDrag()" 
                    @pointerleave="stopCropDrag()" 
                    class="block aspect-[4/3] h-auto w-full cursor-grab touch-none active:cursor-grabbing max-h-[50vh] object-contain mx-auto"
                ></canvas>

                {{-- Real Visual Guide Overlay (Rule of Thirds + Center Crosshair) --}}
                <div class="pointer-events-none absolute inset-0 flex flex-col justify-between">
                    {{-- 3x3 Grid --}}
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

                    {{-- Center Target Mark --}}
                    <div class="absolute inset-0 flex items-center justify-center">
                        <div class="w-12 h-12 border border-brand-accent/50 rounded-full flex items-center justify-center">
                            <div class="w-1.5 h-1.5 bg-brand-accent rounded-full"></div>
                        </div>
                    </div>

                    {{-- Subtle Guide Label --}}
                    <div class="absolute bottom-2 left-2">
                        <span class="bg-black/50 text-white/90 text-xs px-2 py-0.5 rounded font-mono">
                            4:3 Standard Frame
                        </span>
                    </div>
                </div>
            </div>

            <p x-show="cropError" x-text="cropError" class="rounded-lg bg-danger-subtle border border-danger/30 px-3 py-2 text-xs font-medium text-danger"></p>

            <div class="flex items-center gap-3">
                <label for="gallery_crop_zoom" class="text-xs font-semibold text-text-primary">Perbesar (Zoom)</label>
                <input 
                    id="gallery_crop_zoom" 
                    type="range" 
                    min="1" 
                    max="3" 
                    step="0.05" 
                    x-model.number="cropZoom" 
                    @input="updateCropZoom()" 
                    class="w-full accent-brand-primary cursor-pointer"
                >
                <span class="w-12 text-right text-xs font-mono font-bold text-text-secondary" x-text="cropZoom.toFixed(2) + 'x'"></span>
            </div>

            <div class="flex justify-end gap-2.5 border-t border-border-default pt-3">
                <button type="button" @click.stop="cropModalOpen = false" class="rounded-lg border border-border-default bg-surface-raised px-4 py-2 text-xs font-semibold text-text-secondary hover:bg-surface-muted transition cursor-pointer">Batal</button>
                <button type="button" @click.stop="applyCrop()" class="rounded-lg bg-brand-primary px-4 py-2 text-xs font-semibold text-white hover:bg-brand-primary/90 cursor-pointer shadow-none transition">Gunakan hasil crop</button>
            </div>
        </div>
    </div>

    {{-- MODAL LIGHTBOX PREVIEW FOTO LENGKAP --}}
    <div 
        x-show="previewLightbox.open" 
        x-cloak 
        x-transition 
        class="fixed inset-0 z-[130] flex items-center justify-center bg-brand-primary/80 p-4 "
    >
        <div @click.outside="previewLightbox.open = false" class="relative max-w-3xl w-full bg-surface-raised rounded-lg overflow-hidden shadow-overlay border border-border-default">
            <div class="p-4 border-b border-border-default flex items-center justify-between bg-surface/50">
                <div class="flex items-center gap-2">
                    <x-ui.icon name="image" size="sm" class="text-text-secondary" />
                    <h3 class="font-bold text-sm text-text-primary truncate" x-text="previewLightbox.title || 'Pratinjau foto galeri'"></h3>
                </div>
                <button type="button" @click="previewLightbox.open = false" class="p-1.5 rounded-lg hover:bg-surface-muted text-text-secondary hover:text-text-primary flex items-center justify-center transition-colors cursor-pointer" aria-label="Tutup pratinjau">
                    <x-ui.icon name="x" size="xs" />
                </button>
            </div>
            <div class="p-4 bg-brand-primary flex items-center justify-center max-h-[70vh] overflow-hidden">
                <img :src="previewLightbox.url" :alt="previewLightbox.title" class="max-h-[65vh] w-auto max-w-full object-contain rounded-lg shadow-none" decoding="async" />
            </div>
        </div>
    </div>

    {{-- MODAL KONFIRMASI HAPUS FOTO GALERI --}}
    <div 
        x-show="confirmModal.open" 
        x-cloak 
        x-transition 
        class="fixed inset-0 z-[120] overflow-y-auto bg-brand-primary/60 flex items-center justify-center p-4"
    >
        <div 
            @click.away="confirmModal.open = false" 
            class="bg-surface-raised rounded-lg border border-border-default shadow-overlay max-w-md w-full overflow-hidden p-6 text-center space-y-4 relative"
        >
            <!-- Header Icon Circle -->
            <div 
                class="mx-auto w-14 h-14 rounded-lg flex items-center justify-center shadow-none bg-danger-subtle border border-danger/30 text-danger"
            >
                <x-ui.icon name="trash" size="lg" />
            </div>

            <!-- Text Content -->
            <div class="space-y-1.5">
                <h3 class="text-base font-sans font-bold text-text-primary" x-text="confirmModal.title"></h3>
                <p class="text-xs font-semibold text-text-primary leading-relaxed" x-text="confirmModal.message"></p>
            </div>

            <!-- Explanatory Submessage -->
            <div class="p-3.5 rounded-lg border border-border bg-surface-muted text-left text-xs text-muted flex items-start gap-2.5">
                <x-ui.icon name="alert-circle" size="xs" class="text-muted shrink-0 mt-0.5" />
                <span x-text="confirmModal.submessage" class="leading-relaxed"></span>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center justify-end gap-2.5 pt-2">
                <button 
                    type="button" 
                    @click="confirmModal.open = false" 
                    class="flex-1 px-4 py-2.5 rounded-lg text-xs font-semibold text-text-primary border border-border bg-surface hover:bg-surface-muted transition-colors cursor-pointer"
                >
                    <span x-text="confirmModal.cancelText"></span>
                </button>
                <button 
                    type="button" 
                    @click="submitConfirmForm()" 
                    class="flex-1 px-4 py-2.5 rounded-lg text-xs font-semibold text-white shadow-none transition-colors cursor-pointer flex items-center justify-center gap-1.5 bg-danger hover:bg-danger/90"
                >
                    <x-ui.icon name="trash" size="xs" />
                    <span x-text="confirmModal.confirmText"></span>
                </button>
            </div>
        </div>
    </div>

    <!-- Hidden Form for Dynamic Programmatic Submissions -->
    <form 
        x-ref="customConfirmForm" 
        method="POST" 
        action="" 
        class="hidden"
    >
        @csrf
        <input type="hidden" name="_method" x-ref="customConfirmMethod" value="POST">
    </form>
</div>
@endsection
