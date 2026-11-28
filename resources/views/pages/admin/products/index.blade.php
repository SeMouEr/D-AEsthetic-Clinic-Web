@extends('layouts.admin')

@section('title', 'Katalog Produk Skincare — D\'Aesthetic Clinic')

@section('content')
    <script>
        function formatPriceValue(value) {
            let rawValue = String(value ?? '').trim();

            if (/^\d+\.\d{1,2}$/.test(rawValue)) {
                rawValue = rawValue.split('.')[0];
            }

            const digits = rawValue.replace(/\D/g, '');

            return digits ? new Intl.NumberFormat('id-ID').format(Number(digits)) : '';
        }

        function formatPriceDisplay(input, value) {
            const cursor = input.selectionStart;
            const oldLength = input.value.length;
            const formatted = formatPriceValue(value);
            input.value = formatted;
            const newLength = formatted.length;
            const newCursor = Math.max(0, cursor + (newLength - oldLength));
            try {
                input.setSelectionRange(newCursor, newCursor);
            } catch (e) {}
        }

        function setupPriceInputs() {
            document.querySelectorAll('[data-price-input]').forEach((input) => {
                input.addEventListener('input', () => formatPriceDisplay(input, input.value));
            });
            document.querySelectorAll('form').forEach((form) => {
                form.addEventListener('submit', () => form.querySelectorAll('[data-price-input]').forEach((input) => {
                    input.value = input.value.replace(/\D/g, '');
                }));
            });
        }

        document.addEventListener('alpine:initialized', setupPriceInputs, { once: true });

        function productManagerData() {
            return {
                showCreateModal: {{ $errors->hasAny(['normal_price', 'promo_price', 'stock', 'unit', 'min_stock_alert', 'expired_date', 'image_file', 'description']) ? 'true' : 'false' }},
                showEditModal: false,
                createStock: {{ old('stock') ? (int) old('stock') : 'null' }},
                categoryManagerModal: {
                    open: {{ ($errors->has('name') && !$errors->has('normal_price')) ? 'true' : 'false' }}
                },
                confirmModal: {
                    open: false,
                    title: '',
                    message: '',
                    submessage: '',
                    confirmText: 'Ya, Lanjutkan',
                    cancelText: 'Batal',
                    type: 'warning',
                    actionUrl: '',
                    method: 'PATCH'
                },
                productsMap: {{ Js::from($products->keyBy('id')) }},
                featuredToggleLoading: {},
                featuredToggleErrors: {},
                async toggleFeatured(id, form) {
                    if (this.featuredToggleLoading[id]) return;

                    const product = this.productsMap[id];
                    if (!product) {
                        this.featuredToggleErrors[id] = 'Data produk tidak ditemukan.';
                        return;
                    }

                    this.featuredToggleLoading[id] = true;
                    this.featuredToggleErrors[id] = '';

                    try {
                        const csrfToken = form.querySelector('input[name="_token"]')?.value;
                        const response = await fetch(form.action, {
                            method: 'PATCH',
                            headers: {
                                Accept: 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            credentials: 'same-origin',
                        });
                        const result = await response.json();

                        if (!response.ok || result.success !== true || ![true, false, 1, 0].includes(result.is_featured)) {
                            throw new Error(result.message || 'Status Featured gagal diperbarui.');
                        }

                        product.is_featured = Boolean(result.is_featured);
                    } catch (error) {
                        this.featuredToggleErrors[id] = error instanceof Error
                            ? error.message
                            : 'Status Featured gagal diperbarui. Silakan coba lagi.';
                    } finally {
                        this.featuredToggleLoading[id] = false;
                    }
                },
                categoriesList: {{ Js::from($categories->map(fn($c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'slug' => $c->slug,
                    'products_count' => $c->products_count ?? 0,
                ])) }},
                newCategoryName: '',
                categoryLoading: false,
                categoryError: null,
                categorySuccess: null,
                openCategoryManager() {
                    this.categoryError = null;
                    this.categorySuccess = null;
                    this.categoryManagerModal.open = true;
                },
                async addCategory() {
                    const name = (this.newCategoryName || '').trim();
                    if (!name) return;

                    this.categoryLoading = true;
                    this.categoryError = null;
                    this.categorySuccess = null;

                    try {
                        const response = await fetch('{{ route('admin.categories.store') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                name: name,
                                type: 'product'
                            })
                        });

                        const data = await response.json();

                        if (!response.ok) {
                            const errorMsg = data.errors?.name?.[0] || data.message || 'Gagal menambahkan kategori.';
                            this.categoryError = errorMsg;
                            return;
                        }

                        const newCat = {
                            id: data.category.id,
                            name: data.category.name,
                            slug: data.category.slug,
                            products_count: 0
                        };
                        this.categoriesList.unshift(newCat);
                        this.categoriesListMap[newCat.id] = newCat;

                        this.newCategoryName = '';
                        this.categorySuccess = data.message || `Kategori '${newCat.name}' berhasil ditambahkan.`;
                        setTimeout(() => { this.categorySuccess = null; }, 4000);
                        this.$nextTick(() => {
                            if (this.$refs.newCategoryInput) this.$refs.newCategoryInput.focus();
                        });
                    } catch (err) {
                        this.categoryError = 'Terjadi kesalahan koneksi saat menambah kategori.';
                    } finally {
                        this.categoryLoading = false;
                    }
                },
                async updateCategory(id, newName) {
                    const trimmed = (newName || '').trim();
                    if (!trimmed) return;

                    this.categoryError = null;

                    try {
                        const response = await fetch('{{ url('admin/categories') }}/' + id, {
                            method: 'PUT',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                name: trimmed
                            })
                        });

                        const data = await response.json();

                        if (!response.ok) {
                            const errorMsg = data.errors?.name?.[0] || data.message || 'Gagal memperbarui kategori.';
                            this.categoryError = errorMsg;
                            return;
                        }

                        const target = this.categoriesList.find(c => c.id === id);
                        if (target) {
                            target.name = data.category.name;
                            target.slug = data.category.slug;
                        }
                        if (this.categoriesListMap[id]) {
                            this.categoriesListMap[id].name = data.category.name;
                        }

                        this.categorySuccess = data.message || 'Kategori berhasil diperbarui.';
                        setTimeout(() => { this.categorySuccess = null; }, 3000);
                    } catch (err) {
                        this.categoryError = 'Terjadi kesalahan koneksi saat memperbarui kategori.';
                    }
                },
                async deleteCategory(id, actionUrl) {
                    this.categoryLoading = true;
                    this.categoryError = null;

                    try {
                        const response = await fetch(actionUrl || ('{{ url('admin/categories') }}/' + id), {
                            method: 'DELETE',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            }
                        });

                        const data = await response.json();

                        if (!response.ok) {
                            this.categoryError = data.message || 'Gagal menghapus kategori.';
                            return;
                        }

                        this.categoriesList = this.categoriesList.filter(c => c.id !== id);
                        delete this.categoriesListMap[id];

                        this.categorySuccess = data.message || 'Kategori berhasil dihapus.';
                        setTimeout(() => { this.categorySuccess = null; }, 3000);
                    } catch (err) {
                        this.categoryError = 'Terjadi kesalahan koneksi saat menghapus kategori.';
                    } finally {
                        this.categoryLoading = false;
                    }
                },
                categoriesListMap: {{ Js::from($categories->keyBy('id')) }},
                confirmDeleteCategory(id) {
                    const cat = this.categoriesList.find(c => c.id === id) || this.categoriesListMap[id];
                    if (!cat) return;
                    const count = cat.products_count || 0;
                    this.confirmModal = {
                        open: true,
                        title: 'Hapus Kategori Skincare',
                        message: `Apakah Anda yakin ingin menghapus kategori "${cat.name}"?`,
                        submessage: count > 0 
                            ? `Kategori ini saat ini terhubung ke ${count} produk skincare. Menghapus kategori akan melepas asosiasi dari produk tersebut (data produk TIDAK dihapus).` 
                            : 'Kategori ini akan dihapus permanen dari sistem.',
                        confirmText: 'Hapus Kategori',
                        cancelText: 'Batal',
                        type: 'danger',
                        actionUrl: '{{ url('admin/categories') }}/' + id,
                        method: 'DELETE',
                        isCategoryDelete: true,
                        categoryId: id
                    };
                },
                confirmDeleteProduct(id, name) {
                    this.confirmModal = {
                        open: true,
                        title: 'Hapus Produk Skincare',
                        message: `Hapus produk "${name}"?`,
                        submessage: 'Produk dan gambar tersimpan akan dihapus permanen dari katalog.',
                        confirmText: 'Ya, Hapus Produk',
                        cancelText: 'Batal',
                        type: 'danger',
                        actionUrl: '{{ url('admin/products') }}/' + id,
                        method: 'DELETE',
                        isCategoryDelete: false,
                        categoryId: null
                    };
                },
                async submitConfirmForm() {
                    if (this.confirmModal.isCategoryDelete) {
                        const catId = this.confirmModal.categoryId;
                        const actionUrl = this.confirmModal.actionUrl;
                        this.confirmModal.open = false;
                        await this.deleteCategory(catId, actionUrl);
                        return;
                    }
                    const form = this.$refs.customConfirmForm;
                    form.action = this.confirmModal.actionUrl;
                    this.$refs.customConfirmMethod.value = this.confirmModal.method;
                    form.submit();
                },
                createPreviewUrl: '',
                createOriginalSourceUrl: '',
                createImageUrlInput: '',
                editPreviewUrl: '',
                editOriginalSourceUrl: '',
                editImageUrlInput: '',

                // Cropper state (1:1 square ratio for products)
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
                cropCanvasHeight: 800,
                croppedFiles: {
                    create: null,
                    edit: null
                },

                openCropper(imageUrl, target) {
                    if (!imageUrl) return;
                    this.cropTarget = target;
                    this.cropImageUrl = imageUrl;
                    this.cropZoom = 1;
                    this.cropOffsetX = 0;
                    this.cropOffsetY = 0;
                    this.cropError = '';
                    this.cropModalOpen = true;

                    const img = new Image();
                    img.crossOrigin = 'anonymous';
                    img.onload = () => {
                        this.cropImage = img;
                        this.renderCropCanvas();
                    };
                    img.onerror = () => {
                        this.cropError = 'Gagal memuat gambar untuk proses crop. Coba file lokal.';
                    };
                    img.src = imageUrl;
                },

                renderCropCanvas() {
                    const canvas = this.$refs.cropCanvas;
                    if (!canvas || !this.cropImage) return;
                    const ctx = canvas.getContext('2d');
                    const w = canvas.width;
                    const h = canvas.height;

                    ctx.clearRect(0, 0, w, h);
                    ctx.fillStyle = '#0f172a';
                    ctx.fillRect(0, 0, w, h);

                    const img = this.cropImage;
                    const baseScale = Math.max(w / img.width, h / img.height);
                    const scale = baseScale * this.cropZoom;
                    const drawWidth = img.width * scale;
                    const drawHeight = img.height * scale;

                    const maxOffsetX = Math.max(0, (drawWidth - w) / 2);
                    const maxOffsetY = Math.max(0, (drawHeight - h) / 2);
                    this.cropOffsetX = Math.min(maxOffsetX, Math.max(-maxOffsetX, this.cropOffsetX));
                    this.cropOffsetY = Math.min(maxOffsetY, Math.max(-maxOffsetY, this.cropOffsetY));

                    const x = (w - drawWidth) / 2 + this.cropOffsetX;
                    const y = (h - drawHeight) / 2 + this.cropOffsetY;

                    ctx.drawImage(img, x, y, drawWidth, drawHeight);
                },

                updateCropZoom() {
                    this.renderCropCanvas();
                },

                resetCrop() {
                    this.cropZoom = 1;
                    this.cropOffsetX = 0;
                    this.cropOffsetY = 0;
                    this.renderCropCanvas();
                },

                startCropDrag(e) {
                    this.cropDragging = true;
                    this.cropLastX = e.clientX;
                    this.cropLastY = e.clientY;
                },

                moveCropDrag(e) {
                    if (!this.cropDragging) return;
                    const dx = e.clientX - this.cropLastX;
                    const dy = e.clientY - this.cropLastY;
                    this.cropLastX = e.clientX;
                    this.cropLastY = e.clientY;

                    const canvas = this.$refs.cropCanvas;
                    const scaleFactor = canvas ? (canvas.width / canvas.clientWidth) : 1;
                    this.cropOffsetX += dx * scaleFactor;
                    this.cropOffsetY += dy * scaleFactor;
                    this.renderCropCanvas();
                },

                stopCropDrag() {
                    this.cropDragging = false;
                },

                applyCrop() {
                    const canvas = this.$refs.cropCanvas;
                    if (!canvas) return;

                    canvas.toBlob((blob) => {
                        if (!blob) {
                            this.cropError = 'Gagal memproses hasil crop gambar.';
                            return;
                        }

                        const file = new File([blob], 'product-square-cropped.jpg', { type: 'image/jpeg' });
                        this.croppedFiles[this.cropTarget] = file;

                        // Immediate input injection via DataTransfer
                        const fileInput = this.cropTarget === 'create' ? this.$refs.createImageFile : this.$refs.editImageFile;
                        if (fileInput) {
                            const dataTransfer = new DataTransfer();
                            dataTransfer.items.add(file);
                            fileInput.files = dataTransfer.files;
                        }

                        const previewUrl = URL.createObjectURL(blob);
                        if (this.cropTarget === 'create') {
                            this.createPreviewUrl = previewUrl;
                        } else {
                            this.editPreviewUrl = previewUrl;
                        }

                        this.cropModalOpen = false;
                    }, 'image/jpeg', 0.92);
                },

                handleFileDrop(event, target) {
                    this.isDragging[target] = false;
                    const file = event.dataTransfer?.files?.[0];
                    if (!file) return;
                    this.processProductFile(file, target);
                },

                handleFileSelect(event, target) {
                    const file = event.target.files?.[0];
                    if (!file) return;
                    this.processProductFile(file, target);
                },

                processProductFile(file, target) {
                    this.cropError = '';
                    if (!file.type.startsWith('image/')) {
                        this.cropError = 'Harap pilih file gambar (JPG, PNG, atau WebP).';
                        return;
                    }
                    if (file.size > 20 * 1024 * 1024) {
                        this.cropError = 'Ukuran file melebihi batas maksimal 20 MB.';
                        return;
                    }

                    const reader = new FileReader();
                    reader.onload = (e) => {
                        const url = e.target.result;
                        if (target === 'create') {
                            this.createOriginalSourceUrl = url;
                            this.createPreviewUrl = url;
                        } else {
                            this.editOriginalSourceUrl = url;
                            this.editPreviewUrl = url;
                        }
                        this.openCropper(url, target);
                    };
                    reader.readAsDataURL(file);
                },

                attachCroppedFile(target, event) {
                    const cropped = this.croppedFiles[target];
                    if (cropped) {
                        const fileInput = target === 'create' ? this.$refs.createImageFile : this.$refs.editImageFile;
                        if (fileInput) {
                            const dataTransfer = new DataTransfer();
                            dataTransfer.items.add(cropped);
                            fileInput.files = dataTransfer.files;
                        }
                    }
                },

                editProduct: {
                    id: null,
                    name: '',
                    category_id: '',
                    size: '',
                    normal_price: '',
                    promo_price: '',
                    promo_start: '',
                    promo_end: '',
                    stock: 0,
                    points_earned: 0,
                    image_url: '',
                    description: '',
                    benefits: '',
                    status: 'active',
                    is_featured: false
                },

                openCreate() {
                    this.createStock = null;
                    this.showCreateModal = true;
                },

                openEdit(product) {
                    this.editProduct = {
                        id: product.id,
                        name: product.name,
                        category_id: product.category_id || '',
                        size: product.size || '',
                        normal_price: formatPriceValue(product.normal_price),
                        promo_price: formatPriceValue(product.promo_price),
                        promo_start: product.promo_start ? product.promo_start.substring(0, 10) : '',
                        promo_end: product.promo_end ? product.promo_end.substring(0, 10) : '',
                        stock: product.stock,
                        points_earned: product.points_earned,
                        image_url: product.image_url || '',
                        description: product.description || '',
                        benefits: Array.isArray(product.benefits) ? product.benefits.join('\n') : (product.benefits || ''),
                        status: product.status,
                        is_featured: Boolean(product.is_featured)
                    };
                    const resolvedImage = product.image || (product.image_url ? (product.image_url.startsWith('http') ? product.image_url : '/storage/' + product.image_url) : '');
                    this.editPreviewUrl = resolvedImage;
                    this.editOriginalSourceUrl = resolvedImage;
                    this.editImageUrlInput = (product.image_url && product.image_url.startsWith('http')) ? product.image_url : '';
                    this.croppedFiles.edit = null;
                    if (this.$refs.editImageFile) {
                        this.$refs.editImageFile.value = '';
                    }
                    this.showEditModal = true;
                }
            };
        }
    </script>

    <div x-data="productManagerData()" class="space-y-6">
        <!-- Alerts & Notifications -->
        @if(session('success'))
            <x-ui.alert variant="success" dismissible="true">
                {{ session('success') }}
            </x-ui.alert>
        @endif

        @if(session('warning') || session('error'))
            <x-ui.alert variant="warning" dismissible="true">
                {{ session('warning') ?: session('error') }}
            </x-ui.alert>
        @endif

        @if($errors->any())
            <x-ui.alert variant="danger">
                <p class="font-bold mb-1">Data belum dapat disimpan:</p>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        {{-- Page Header --}}
        <x-admin.page-header 
            title="Katalog Produk Skincare" 
            description="Kelola lini produk skincare formula medis dr. Eny, harga promo, stok inventaris, dan poin loyalty."
        >
            <x-slot name="actions">
                <div class="flex items-center gap-2 flex-wrap">
                    <x-ui.button 
                        type="button" 
                        @click.stop="openCategoryManager()"
                        variant="secondary" 
                        size="sm"
                        title="Buka panel kelola seluruh kategori produk skincare"
                    >
                        <svg class="w-3.5 h-3.5 mr-1 text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                        </svg>
                        <span>Kategori (<span x-text="categoriesList.length">{{ $categories->count() }}</span>)</span>
                    </x-ui.button>

                    <x-ui.button 
                        href="{{ route('admin.pos', ['type' => 'product']) }}" 
                        variant="secondary" 
                        size="sm"
                        title="Buka Terminal Kasir POS untuk penjualan produk skincare"
                    >
                        <svg class="w-3.5 h-3.5 mr-1 text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                        </svg>
                        <span>Kasir POS</span>
                    </x-ui.button>

                    <x-ui.button 
                        type="button" 
                        @click="openCreate()"
                        variant="primary" 
                        size="sm"
                    >
                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        <span>Tambah produk</span>
                    </x-ui.button>
                </div>
            </x-slot>
        </x-admin.page-header>

        {{-- KPI Strip (4 Kolom Terpadu) --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 bg-surface-raised border border-border-default rounded-lg overflow-hidden divide-y sm:divide-y-0 sm:divide-x divide-border-default">
            <div class="p-4 sm:p-5">
                <span class="text-xs font-semibold text-muted uppercase tracking-wider block text-xs">Total produk</span>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-text-primary">{{ $stats['total'] }}</span>
                    <span class="text-xs text-muted">produk</span>
                </div>
                <span class="text-xs text-muted mt-1 block">Seluruh varian produk</span>
            </div>

            <div class="p-4 sm:p-5">
                <span class="text-xs font-semibold text-muted uppercase tracking-wider block text-xs">Produk aktif</span>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-text-primary">{{ $stats['active'] }}</span>
                    <span class="text-xs text-muted">tayang</span>
                </div>
                <span class="text-xs text-muted mt-1 block">Tersedia untuk dijual</span>
            </div>

            <div class="p-4 sm:p-5">
                <span class="text-xs font-semibold text-muted uppercase tracking-wider block text-xs">Stok menipis</span>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-xl sm:text-2xl font-bold font-mono tabular-nums {{ $stats['low_stock'] > 0 ? 'text-danger' : 'text-text-primary' }}">
                        {{ $stats['low_stock'] }}
                    </span>
                    <span class="text-xs text-muted">&lt; 10 pcs</span>
                </div>
                <span class="text-xs text-muted mt-1 block">Perlu restock segera</span>
            </div>

            <div class="p-4 sm:p-5">
                <span class="text-xs font-semibold text-muted uppercase tracking-wider block text-xs">Sedang promo</span>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-text-primary">{{ $stats['promo'] }}</span>
                    <span class="text-xs text-muted">diskon</span>
                </div>
                <span class="text-xs text-muted mt-1 block">Harga promo aktif</span>
            </div>
        </div>

        <div 
            x-data="seamlessTable({ 
                perPage: 10, 
                defaultSort: '{{ $sort }}',
                defaultStatus: '{{ $status }}',
                defaultCategory: '{{ $categoryId }}',
                defaultSearch: '{{ $search }}'
            })"
            class="space-y-4"
        >
            {{-- Filter Toolbar (100% Seamless Client-Side) --}}
            <div class="bg-surface-raised border border-border-default rounded-lg p-3.5 sm:p-4">
                <div class="flex flex-col md:flex-row items-stretch md:items-center gap-2.5 sm:gap-3">
                    <div class="relative flex-1">
                        <svg class="w-4 h-4 absolute left-3 top-3 text-muted pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        <input 
                            type="search" 
                            x-model="searchQuery" 
                            placeholder="Cari nama produk skincare..." 
                            class="w-full min-h-[40px] rounded-md border border-border bg-surface-raised pl-9 pr-3 text-base sm:text-xs text-text-primary placeholder:text-muted focus:border-foreground focus:ring-1 focus:ring-foreground focus:outline-none font-normal"
                        />
                    </div>

                    <select 
                        x-model="selectedCategory" 
                        class="min-h-[40px] px-3 rounded-md border border-border bg-surface-raised text-base sm:text-xs font-medium text-text-primary focus:border-foreground focus:outline-none cursor-pointer"
                    >
                        <option value="">Semua kategori ({{ count($products) }} item)</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">
                                {{ $cat->name }} ({{ $cat->products_count }} item)
                            </option>
                        @endforeach
                    </select>

                    <select 
                        x-model="selectedStatus" 
                        class="min-h-[40px] px-3 rounded-md border border-border bg-surface-raised text-base sm:text-xs font-medium text-text-primary focus:border-foreground focus:outline-none cursor-pointer"
                    >
                        <option value="all">Semua status</option>
                        <option value="active">Aktif</option>
                        <option value="draft">Draf</option>
                        <option value="archived">Diarsipkan</option>
                    </select>

                    <select
                        x-model="sortBy"
                        class="min-h-[40px] px-3 rounded-md border border-border bg-surface-raised text-base sm:text-xs font-medium text-text-primary focus:border-foreground focus:outline-none cursor-pointer"
                        aria-label="Urutkan produk"
                    >
                        <option value="newest">Terbaru</option>
                        <option value="oldest">Terlama</option>
                        <option value="name_asc">Nama A–Z</option>
                        <option value="name_desc">Nama Z–A</option>
                        <option value="num_asc">Harga terendah</option>
                        <option value="num_desc">Harga tertinggi</option>
                        <option value="stock_asc">Stok terendah</option>
                        <option value="stock_desc">Stok terbanyak</option>
                    </select>

                    <button 
                        type="button"
                        x-show="searchQuery || (selectedCategory && selectedCategory !== '') || (selectedStatus && selectedStatus !== 'all') || (sortBy !== 'newest')" 
                        @click="resetFilters()"
                        class="min-h-[40px] px-3.5 inline-flex items-center justify-center rounded-md border border-border text-xs font-medium text-muted hover:text-text-primary hover:bg-surface-muted transition-colors touch-manipulation cursor-pointer"
                    >
                        Reset
                    </button>
                </div>
            </div>

            {{-- Products Table --}}
            <x-admin.data-table title="Daftar Produk Skincare" :total="count($products)" seamless defaultSort="newest" tableClass="block md:table w-full">
                <thead class="hidden md:table-header-group">
                    <tr class="border-b border-border bg-surface-muted text-xs font-semibold text-muted">
                        <th scope="col" class="py-3 px-4">Produk</th>
                        <th scope="col" class="py-3 px-4">Kategori</th>
                        <th scope="col" class="py-3 px-4 text-right">Harga normal</th>
                        <th scope="col" class="py-3 px-4">Harga promo</th>
                        <th scope="col" class="py-3 px-4 text-center">Stok</th>
                        <th scope="col" class="py-3 px-4 text-center">Reward poin</th>
                        <th scope="col" class="py-3 px-4 text-center">Status</th>
                        <th scope="col" class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-subtle text-text-primary block md:table-row-group">
                    @forelse($products as $p)
                        <tr 
                            data-sort-name="{{ $p->name }}"
                            data-sort-date="{{ $p->created_at?->timestamp }}"
                            data-sort-num="{{ (float) $p->normal_price }}"
                            data-sort-status="{{ $p->status }}"
                            data-filter-status="{{ $p->status }}"
                            data-filter-categories="{{ $p->categories ? $p->categories->pluck('id')->push($p->category_id)->filter()->unique()->implode(',') : ($p->category_id ?? '') }}"
                        class="block md:table-row p-3.5 sm:p-4 md:p-0 hover:bg-surface-muted transition-colors border-b border-border md:border-b-0 space-y-1.5 md:space-y-0 {{ $p->status === 'archived' ? 'opacity-60 bg-surface-muted/50' : '' }}"
                    >
                        <td class="block md:table-cell py-1 md:py-3.5 px-0 md:px-4">
                            <div class="flex items-center gap-3">
                                <img 
                                    src="{{ $p->image }}" 
                                    alt="{{ $p->name }}" 
                                    class="w-10 h-10 rounded-md object-cover bg-surface-muted border border-border shrink-0"
                                    onerror="this.onerror=null;this.src='{{ asset('images/placeholder/product.jpg') }}';" loading="lazy" decoding="async"
                                />
                                <div>
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="font-semibold text-text-primary text-sm md:text-xs leading-snug">{{ $p->name }}</span>
                                        <span
                                            x-cloak
                                            x-show="productsMap[{{ $p->id }}]?.is_featured"
                                            class="px-1.5 py-0.5 rounded text-xs font-semibold bg-accent-subtle text-text-primary"
                                        >Featured</span>
                                    </div>
                                    @if($p->size)
                                        <span class="text-xs text-muted block mt-0.5">{{ $p->size }}</span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="inline-block md:table-cell py-0.5 md:py-3.5 px-0 md:px-4 text-muted text-xs mr-3 md:mr-0">
                            {{ $p->category_name }}
                        </td>
                        <td class="inline-block md:table-cell py-0.5 md:py-3.5 px-0 md:px-4 text-left md:text-right font-mono font-semibold tabular-nums text-text-primary text-xs mr-2 md:mr-0">
                            Rp {{ number_format($p->normal_price, 0, ',', '.') }}
                        </td>
                        <td class="inline-block md:table-cell py-0.5 md:py-3.5 px-0 md:px-4 text-xs mr-2 md:mr-0">
                            @if($p->hasActivePromo())
                                <span class="font-mono font-semibold text-success dark:text-success tabular-nums">
                                    Rp {{ number_format($p->promo_price, 0, ',', '.') }}
                                </span>
                            @else
                                <span class="text-muted font-mono hidden md:inline">-</span>
                            @endif
                        </td>
                        <td class="inline-block md:table-cell py-0.5 md:py-3.5 px-0 md:px-4 text-center text-xs mr-2 md:mr-0">
                            <a href="{{ route('admin.inventory', ['type' => 'retail', 'search' => $p->name]) }}" title="Lihat kloter & kelola stok FEFO di Inventaris" class="inline-block hover:opacity-80 transition-opacity">
                                @if($p->stock <= 5)
                                    <x-ui.badge variant="danger" size="sm">{{ $p->stock }} {{ strtolower($p->unit ?: 'pcs') }}</x-ui.badge>
                                @elseif($p->stock < 15)
                                    <x-ui.badge variant="warning" size="sm">{{ $p->stock }} {{ strtolower($p->unit ?: 'pcs') }}</x-ui.badge>
                                @else
                                    <x-ui.badge variant="neutral" size="sm">{{ $p->stock }} {{ strtolower($p->unit ?: 'pcs') }}</x-ui.badge>
                                @endif
                            </a>
                        </td>
                        <td class="inline-block md:table-cell py-0.5 md:py-3.5 px-0 md:px-4 text-center font-mono tabular-nums text-text-primary text-xs mr-2 md:mr-0">
                            +{{ $p->points }} Poin
                        </td>
                        <td class="inline-block md:table-cell py-0.5 md:py-3.5 px-0 md:px-4 text-center whitespace-nowrap mr-2 md:mr-0">
                            @if($p->status === 'active')
                                <x-ui.badge variant="success" size="sm">Aktif</x-ui.badge>
                            @elseif($p->status === 'draft')
                                <x-ui.badge variant="warning" size="sm">Draf</x-ui.badge>
                            @else
                                <x-ui.badge variant="neutral" size="sm">Diarsipkan</x-ui.badge>
                            @endif
                        </td>
                        <td class="block md:table-cell py-1.5 md:py-3.5 px-0 md:px-4 text-left md:text-right whitespace-nowrap pt-2 md:pt-3.5 border-t border-border/40 md:border-t-0">
                            <div class="flex items-center md:justify-end gap-1.5 text-xs flex-wrap md:flex-nowrap">
                                <x-ui.table-action 
                                    type="edit" 
                                    @click="openEdit({{ json_encode($p) }})" 
                                />
                                <x-ui.table-action
                                    type="view"
                                    href="{{ route('products.show', $p->slug) }}"
                                    target="_blank"
                                    rel="noopener"
                                    title="Pratinjau produk"
                                />

                                <form action="{{ route('admin.products.toggle-featured', $p) }}" method="POST" class="inline" @submit.prevent="toggleFeatured({{ $p->id }}, $event.currentTarget)">
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        type="submit"
                                        :disabled="featuredToggleLoading[{{ $p->id }}]"
                                        :class="productsMap[{{ $p->id }}]?.is_featured ? 'border-warning/30 bg-warning-subtle text-warning' : 'border-border bg-surface text-muted hover:text-text-primary'"
                                        class="inline-flex min-h-[40px] min-w-[40px] h-10 w-10 md:h-7 md:w-7 md:min-h-0 md:min-w-0 items-center justify-center rounded-md border text-xs font-semibold shadow-none transition-colors cursor-pointer touch-manipulation disabled:cursor-wait disabled:opacity-50"
                                        :title="productsMap[{{ $p->id }}]?.is_featured ? 'Hapus dari Featured Beranda' : 'Jadikan Featured di Beranda'"
                                        :aria-label="productsMap[{{ $p->id }}]?.is_featured ? 'Hapus dari Featured Beranda' : 'Jadikan Featured di Beranda'"
                                    >
                                        <svg class="h-4 w-4 md:h-3.5 md:w-3.5" :fill="productsMap[{{ $p->id }}]?.is_featured ? 'currentColor' : 'none'" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path>
                                        </svg>
                                    </button>
                                </form>
                                <span
                                    x-cloak
                                    x-show="featuredToggleErrors[{{ $p->id }}]"
                                    x-text="featuredToggleErrors[{{ $p->id }}]"
                                    class="max-w-[120px] text-xs font-semibold text-danger"
                                    role="alert"
                                ></span>

                                <form action="{{ route('admin.products.toggle-archive', $p) }}" method="POST" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <x-ui.table-action 
                                        :type="$p->status === 'archived' ? 'restore' : 'archive'" 
                                        typeAttr="submit" 
                                    />
                                </form>

                                <form action="{{ route('admin.products.destroy', $p) }}" method="POST" class="inline" @submit.prevent="confirmDeleteProduct({{ $p->id }}, {{ Js::from($p->name) }})">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.table-action 
                                        type="delete" 
                                        typeAttr="submit" 
                                    />
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr class="block md:table-row">
                        <td colspan="8" class="block md:table-cell">
                            <x-ui.empty-state 
                                icon="sparkles" 
                                title="Belum ada produk skincare" 
                                description="Belum ada produk skincare yang sesuai dengan filter pencarian. Silakan tambahkan produk baru." 
                                actionText="Tambah Produk Skincare"
                                actionClick="openCreate()"
                            />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-admin.data-table>
        </div>

        {{-- MODAL TAMBAH PRODUK --}}
        <div 
            x-show="showCreateModal" 
            x-cloak 
            class="fixed inset-0 z-50 overflow-y-auto bg-brand-primary/60 flex items-end sm:items-center justify-center p-0 sm:p-4"
        >
            <div 
                @click.outside="showCreateModal = false"
                class="bg-surface-raised rounded-t-lg sm:rounded-lg max-w-2xl w-full p-4 sm:p-6 shadow-overlay border border-border-default space-y-4 max-h-[90dvh] overflow-y-auto text-text-primary"
            >
                <div class="flex items-center justify-between border-b border-border-default pb-3">
                    <h3 class="text-base font-bold text-text-primary">Tambah Produk Skincare Baru</h3>
                    <button type="button" @click="showCreateModal = false" class="text-text-secondary hover:text-text-primary cursor-pointer p-1.5 rounded-lg hover:bg-surface-muted transition-colors min-h-[40px] min-w-[40px] flex items-center justify-center touch-manipulation" title="Tutup">
                        <x-ui.icon name="x" size="xs" />
                    </button>
                </div>

                <form action="{{ route('admin.products.store') }}" method="POST" enctype="multipart/form-data" @submit="attachCroppedFile('create', $event)" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-text-primary mb-1">Nama produk <span class="text-danger">*</span></label>
                            <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Gentle Facial Wash Ceramide" class="w-full min-h-[40px] px-3 rounded-md border border-border-control bg-surface text-text-primary text-base sm:text-xs focus:border-brand-primary focus:outline-none" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-text-primary mb-1">Kategori</label>
                            <select name="category_id" class="w-full min-h-[40px] px-3 rounded-md border border-border-control bg-surface text-text-primary text-base sm:text-xs focus:border-brand-primary focus:outline-none">
                                <option value="">Pilih Kategori</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-text-primary mb-1">Ukuran / isi kemasan</label>
                            <input type="text" name="size" placeholder="Contoh: 100 ml atau 30 gr" class="w-full min-h-[40px] px-3 rounded-md border border-border-control bg-surface text-text-primary text-base sm:text-xs focus:border-brand-primary focus:outline-none" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-text-primary mb-1">Harga normal (Rp) <span class="text-danger">*</span></label>
                            <input type="text" name="normal_price" value="{{ old('normal_price') }}" data-price-input required inputmode="numeric" placeholder="150.000" class="w-full min-h-[40px] px-3 rounded-md border border-border-control bg-surface text-text-primary text-base sm:text-xs font-mono tabular-nums focus:border-brand-primary focus:outline-none" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-text-primary mb-1">Harga promo (Rp, Opsional)</label>
                            <input type="text" name="promo_price" value="{{ old('promo_price') }}" data-price-input inputmode="numeric" placeholder="125.000" class="w-full min-h-[40px] px-3 rounded-md border border-border-control bg-surface text-text-primary text-base sm:text-xs font-mono tabular-nums focus:border-brand-primary focus:outline-none" />
                        </div>

                        <div>
                            <x-ui.date-picker 
                                name="promo_start" 
                                label="Periode promo mulai" 
                                placeholder="Pilih tgl mulai" 
                            />
                        </div>

                        <div>
                            <x-ui.date-picker 
                                name="promo_end" 
                                label="Periode promo selesai" 
                                placeholder="Pilih tgl selesai" 
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-text-primary mb-1">Stok awal fisik <span class="text-danger">*</span></label>
                            <input type="number" name="stock" x-model.number="createStock" min="1" required value="{{ old('stock', '') }}" placeholder="Minimal 1 (Contoh: 10)" class="w-full min-h-[40px] px-3 rounded-md border border-border-control bg-surface text-text-primary text-base sm:text-xs font-mono focus:border-brand-primary focus:outline-none" />
                            <p class="mt-1 text-xs text-text-secondary">Wajib minimal 1 unit agar kloter FEFO langsung terbentuk di Stok &amp; Inventaris.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-text-primary mb-1">Satuan barang</label>
                            <input type="text" name="unit" value="{{ old('unit', 'Pcs') }}" placeholder="Contoh: Pcs, Botol, Tube, Pot" class="w-full min-h-[40px] px-3 rounded-md border border-border-control bg-surface text-text-primary text-base sm:text-xs focus:border-brand-primary focus:outline-none" />
                        </div>

                        <div class="rounded-md border border-border-default bg-surface-muted/60 p-3">
                            <x-ui.date-picker 
                                name="expired_date" 
                                label="Tanggal Kedaluwarsa (ED) Stok Awal (Opsional)" 
                                placeholder="Kosongkan jika tanpa ED" 
                            />
                            <p class="mt-1 text-xs text-text-secondary">Isi tanggal ED agar urutan pengeluaran stok (FEFO) di kasir langsung akurat.</p>
                        </div>

                        <div class="space-y-3">
                            <div>
                                <label class="block text-xs font-semibold text-text-primary mb-1">Batas stok menipis (Inventaris)</label>
                                <input type="number" name="min_stock_alert" min="1" value="{{ old('min_stock_alert', 5) }}" class="w-full min-h-[40px] px-3 rounded-md border border-border-control bg-surface text-text-primary text-base sm:text-xs font-mono focus:border-brand-primary focus:outline-none" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-text-primary mb-1">Poin reward member</label>
                                <div class="w-full min-h-[40px] px-3 py-2 rounded-md border border-border-default bg-surface-muted flex items-center justify-between gap-2 text-xs text-text-secondary">
                                    <span>Dihitung otomatis dari harga &amp; Aturan Poin</span>
                                </div>
                            </div>
                        </div>

                        <div class="sm:col-span-2 rounded-lg border border-border-subtle bg-surface-muted/50 p-3.5 sm:p-4 space-y-3">
                            <div class="flex items-center justify-between border-b border-border-subtle pb-2">
                                <div>
                                    <label class="block text-xs font-semibold text-text-primary">Visual &amp; Foto Produk</label>
                                    <p class="text-xs text-text-secondary">Foto kemasan botol atau jar skincare dengan rasio persegi (1:1).</p>
                                </div>
                                <span class="text-xs font-semibold text-text-secondary bg-surface px-2 py-0.5 rounded border border-border-subtle">Katalog 1:1 · 800 × 800 px</span>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-3 items-center">
                                <div class="sm:col-span-2">
                                    {{-- Drag & Drop Upload Zone --}}
                                    <input 
                                        type="file" 
                                        name="image_file" 
                                        x-ref="createImageFile"
                                        accept="image/png,image/jpeg,image/jpg,image/webp" 
                                        @change="handleFileSelect($event, 'create')"
                                        class="sr-only" 
                                    />

                                    <div 
                                        @dragover.prevent="isDragging.create = true"
                                        @dragleave.prevent="isDragging.create = false"
                                        @drop.prevent="handleFileDrop($event, 'create')"
                                        @click="$refs.createImageFile.click()"
                                        :class="isDragging.create ? 'border-brand-primary bg-brand-primary/5 ring-2 ring-brand-primary/20' : 'border-border-control hover:border-brand-primary/60 bg-surface hover:bg-surface-muted/50'"
                                        class="relative flex flex-col items-center justify-center rounded-lg border-2 border-dashed p-4 text-center cursor-pointer transition-all duration-200 group"
                                    >
                                        <div class="h-10 w-10 rounded-full bg-brand-primary/10 text-brand-primary flex items-center justify-center mb-2 transition-transform">
                                            <x-ui.icon name="upload-cloud" size="sm" />
                                        </div>
                                        <p class="text-xs font-semibold text-text-primary">
                                            <span class="text-brand-primary underline decoration-brand-primary/40 underline-offset-2">Klik untuk pilih</span> atau tarik foto kemasan ke sini
                                        </p>
                                        <p class="text-xs text-text-secondary mt-1">
                                            PNG, JPG, atau WebP (Maks. 20MB). Pop-up crop 1:1 langsung terbuka.
                                        </p>
                                    </div>
                                </div>

                                {{-- Live Preview Box & Crop Trigger --}}
                                <div class="flex flex-col items-center justify-center">
                                    <span class="text-xs font-semibold text-text-secondary mb-1 block">Live Preview (1:1)</span>
                                    <div class="relative h-24 w-24 rounded-lg border border-dashed border-border-control bg-surface flex items-center justify-center overflow-hidden shadow-none">
                                        <template x-if="createPreviewUrl">
                                            <img :src="createPreviewUrl" alt="Preview Produk" class="h-full w-full object-cover" decoding="async">
                                        </template>
                                        <template x-if="!createPreviewUrl">
                                            <div class="text-center p-2">
                                                <x-ui.icon name="image" size="xs" class="mx-auto text-text-muted mb-1" />
                                                <span class="text-xs text-text-secondary leading-tight block">Belum ada foto</span>
                                            </div>
                                        </template>
                                    </div>
                                    <button 
                                        type="button" 
                                        x-show="createPreviewUrl" 
                                        @click="openCropper(createOriginalSourceUrl || createPreviewUrl, 'create')" 
                                        class="mt-1.5 text-xs font-semibold text-brand-primary hover:text-brand-primary-hover underline cursor-pointer min-h-[36px] flex items-center justify-center touch-manipulation gap-1"
                                    >
                                        <x-ui.icon name="crop" size="xs" />
                                        <span>Crop Ulang (1:1)</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-text-primary mb-1">Deskripsi produk</label>
                            <textarea name="description" rows="2" placeholder="Formula pembersih dengan pH seimbang..." class="w-full px-3 py-2 rounded-md border border-border-control bg-surface text-base sm:text-xs text-text-primary focus:border-brand-primary focus:outline-none"></textarea>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-text-primary mb-1">Manfaat / keunggulan (1 baris per poin)</label>
                            <textarea name="benefits" rows="2" placeholder="Menjaga kelembapan skin barrier&#10;Bebas SLS dan alkohol" class="w-full px-3 py-2 rounded-md border border-border-control bg-surface text-base sm:text-xs text-text-primary focus:border-brand-primary focus:outline-none"></textarea>
                        </div>

                        <div class="flex items-center gap-4 sm:col-span-2 pt-1">
                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-text-primary cursor-pointer min-h-[40px] touch-manipulation">
                                <input type="checkbox" name="is_featured" value="1" class="rounded border-border-control text-brand-primary focus:ring-brand-primary w-4 h-4" />
                                <span>Tampilkan sebagai produk unggulan di homepage</span>
                            </label>
                        </div>
                    </div>

                    @if($errors->hasAny(['normal_price', 'promo_price', 'stock', 'unit', 'min_stock_alert', 'expired_date', 'image_file', 'description']))
                        <div role="alert" class="p-3 rounded-md bg-danger-subtle border border-danger/30 text-danger text-xs">
                            <p class="font-bold mb-1">Data produk belum dapat disimpan:</p>
                            <ul class="list-disc pl-4 space-y-0.5">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="flex flex-col-reverse sm:flex-row justify-end gap-2 pt-3 border-t border-border-default">
                        <x-ui.button type="button" @click="showCreateModal = false" variant="secondary" size="sm" class="w-full sm:w-auto min-h-[44px] sm:min-h-0">Batal</x-ui.button>
                        <x-ui.button type="submit" variant="primary" size="sm" class="w-full sm:w-auto min-h-[44px] sm:min-h-0">Simpan produk</x-ui.button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL EDIT PRODUK --}}
        <div 
            x-show="showEditModal" 
            x-cloak 
            class="fixed inset-0 z-50 overflow-y-auto bg-brand-primary/60 flex items-end sm:items-center justify-center p-0 sm:p-4"
        >
            <div 
                @click.outside="showEditModal = false"
                class="bg-surface-raised rounded-t-lg sm:rounded-lg max-w-2xl w-full p-4 sm:p-6 shadow-overlay border border-border-default space-y-4 max-h-[90dvh] overflow-y-auto text-text-primary"
            >
                <div class="flex items-center justify-between border-b border-border-default pb-3">
                    <h3 class="text-base font-bold text-text-primary">Edit Produk Skincare</h3>
                    <button type="button" @click="showEditModal = false" class="text-text-secondary hover:text-text-primary cursor-pointer p-1.5 rounded-lg hover:bg-surface-muted transition-colors min-h-[40px] min-w-[40px] flex items-center justify-center touch-manipulation" title="Tutup">
                        <x-ui.icon name="x" size="xs" />
                    </button>
                </div>

                <form :action="'/admin/products/' + editProduct.id" method="POST" enctype="multipart/form-data" @submit="attachCroppedFile('edit', $event)" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-text-primary mb-1">Nama produk <span class="text-danger">*</span></label>
                            <input type="text" name="name" x-model="editProduct.name" required class="w-full min-h-[40px] px-3 rounded-md border border-border-control bg-surface text-text-primary text-base sm:text-xs focus:border-brand-primary focus:outline-none" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-text-primary mb-1">Kategori</label>
                            <select name="category_id" x-model="editProduct.category_id" class="w-full min-h-[40px] px-3 rounded-md border border-border-control bg-surface text-text-primary text-base sm:text-xs focus:border-brand-primary focus:outline-none">
                                <option value="">Pilih Kategori</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-text-primary mb-1">Ukuran / isi kemasan</label>
                            <input type="text" name="size" x-model="editProduct.size" class="w-full min-h-[40px] px-3 rounded-md border border-border-control bg-surface text-text-primary text-base sm:text-xs focus:border-brand-primary focus:outline-none" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-text-primary mb-1">Harga normal (Rp) <span class="text-danger">*</span></label>
                            <input type="text" name="normal_price" x-model="editProduct.normal_price" data-price-input required inputmode="numeric" class="w-full min-h-[40px] px-3 rounded-md border border-border-control bg-surface text-text-primary text-base sm:text-xs font-mono tabular-nums focus:border-brand-primary focus:outline-none" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-text-primary mb-1">Harga promo (Rp)</label>
                            <input type="text" name="promo_price" x-model="editProduct.promo_price" data-price-input inputmode="numeric" class="w-full min-h-[40px] px-3 rounded-md border border-border-control bg-surface text-text-primary text-base sm:text-xs font-mono tabular-nums focus:border-brand-primary focus:outline-none" />
                        </div>

                        <div>
                            <x-ui.date-picker 
                                name="promo_start" 
                                label="Periode promo mulai" 
                                model="editProduct.promo_start"
                                placeholder="Pilih tgl mulai" 
                            />
                        </div>

                        <div>
                            <x-ui.date-picker 
                                name="promo_end" 
                                label="Periode promo selesai" 
                                model="editProduct.promo_end"
                                placeholder="Pilih tgl selesai" 
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-text-primary mb-1">Stok fisik saat ini (Dikelola di Inventaris)</label>
                            <div class="w-full min-h-[40px] px-3 py-2 rounded-md border border-border-default bg-surface-muted flex items-center justify-between gap-2 text-xs">
                                <span class="font-mono font-bold text-text-primary tabular-nums" x-text="Number(editProduct.stock || 0).toLocaleString('id-ID') + ' pcs'"></span>
                                <a href="{{ route('admin.inventory', ['type' => 'retail']) }}" class="text-xs font-semibold text-brand-primary hover:underline whitespace-nowrap">
                                    Kelola Stok &amp; ED &rarr;
                                </a>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-text-primary mb-1">Poin reward member</label>
                            <div class="w-full min-h-[40px] px-3 py-2 rounded-md border border-border-default bg-surface-muted flex items-center justify-between gap-2 text-xs text-text-secondary">
                                <span>Dihitung otomatis dari harga &amp; Aturan Poin</span>
                            </div>
                        </div>

                        <div class="sm:col-span-2 rounded-lg border border-border-subtle bg-surface-muted/50 p-3.5 sm:p-4 space-y-3">
                            <div class="flex items-center justify-between border-b border-border-subtle pb-2">
                                <div>
                                    <label class="block text-xs font-semibold text-text-primary">Ganti Foto Produk (Opsional)</label>
                                    <p class="text-xs text-text-secondary">Biarkan kosong jika tetap menggunakan foto produk yang sudah ada.</p>
                                </div>
                                <span class="text-xs font-semibold text-text-secondary bg-surface px-2 py-0.5 rounded border border-border-subtle">Katalog 1:1 · 800 × 800 px</span>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-3 items-center">
                                <div class="sm:col-span-2">
                                    {{-- Drag & Drop Upload Zone --}}
                                    <input 
                                        type="file" 
                                        name="image_file" 
                                        x-ref="editImageFile"
                                        accept="image/png,image/jpeg,image/jpg,image/webp" 
                                        @change="handleFileSelect($event, 'edit')"
                                        class="sr-only" 
                                    />

                                    <div 
                                        @dragover.prevent="isDragging.edit = true"
                                        @dragleave.prevent="isDragging.edit = false"
                                        @drop.prevent="handleFileDrop($event, 'edit')"
                                        @click="$refs.editImageFile.click()"
                                        :class="isDragging.edit ? 'border-brand-primary bg-brand-primary/5 ring-2 ring-brand-primary/20' : 'border-border-control hover:border-brand-primary/60 bg-surface hover:bg-surface-muted/50'"
                                        class="relative flex flex-col items-center justify-center rounded-lg border-2 border-dashed p-4 text-center cursor-pointer transition-all duration-200 group"
                                    >
                                        <div class="h-10 w-10 rounded-full bg-brand-primary/10 text-brand-primary flex items-center justify-center mb-2 transition-transform">
                                            <x-ui.icon name="upload-cloud" size="sm" />
                                        </div>
                                        <p class="text-xs font-semibold text-text-primary">
                                            <span class="text-brand-primary underline decoration-brand-primary/40 underline-offset-2">Klik untuk ganti file</span> atau tarik foto baru ke sini
                                        </p>
                                        <p class="text-xs text-text-secondary mt-1">
                                            PNG, JPG, atau WebP (Maks. 20MB). Pop-up crop 1:1 langsung terbuka.
                                        </p>
                                    </div>
                                </div>

                                {{-- Live Preview Box & Crop Trigger --}}
                                <div class="flex flex-col items-center justify-center">
                                    <span class="text-xs font-semibold text-text-secondary mb-1 block">Live Preview (1:1)</span>
                                    <div class="relative h-24 w-24 rounded-lg border border-dashed border-border-control bg-surface flex items-center justify-center overflow-hidden shadow-none">
                                        <template x-if="editPreviewUrl">
                                            <img :src="editPreviewUrl" alt="Preview Produk" class="h-full w-full object-cover" decoding="async">
                                        </template>
                                        <template x-if="!editPreviewUrl">
                                            <div class="text-center p-2">
                                                <x-ui.icon name="image" size="xs" class="mx-auto text-text-muted mb-1" />
                                                <span class="text-xs text-text-secondary leading-tight block">Belum ada foto</span>
                                            </div>
                                        </template>
                                    </div>
                                    <button 
                                        type="button" 
                                        x-show="editPreviewUrl" 
                                        @click="openCropper(editOriginalSourceUrl || editPreviewUrl, 'edit')" 
                                        class="mt-1.5 text-xs font-semibold text-brand-primary hover:text-brand-primary-hover underline cursor-pointer min-h-[36px] flex items-center justify-center touch-manipulation gap-1"
                                    >
                                        <x-ui.icon name="crop" size="xs" />
                                        <span>Crop Ulang (1:1)</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-text-primary mb-1">Deskripsi produk</label>
                            <textarea name="description" x-model="editProduct.description" rows="2" class="w-full px-3 py-2 rounded-md border border-border-control bg-surface text-base sm:text-xs text-text-primary focus:border-brand-primary focus:outline-none"></textarea>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-text-primary mb-1">Manfaat / keunggulan (1 baris per poin)</label>
                            <textarea name="benefits" x-model="editProduct.benefits" rows="2" class="w-full px-3 py-2 rounded-md border border-border-control bg-surface text-base sm:text-xs text-text-primary focus:border-brand-primary focus:outline-none"></textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-text-primary mb-1">Status produk</label>
                            <select name="status" x-model="editProduct.status" class="w-full min-h-[40px] px-3 rounded-md border border-border-control bg-surface text-base sm:text-xs text-text-primary focus:border-brand-primary focus:outline-none">
                                <option value="active">Active (Tayang)</option>
                                <option value="draft">Draft (Draf)</option>
                                <option value="archived">Archived (Diarsipkan)</option>
                            </select>
                        </div>

                        <div class="flex items-center pt-4">
                            <label class="inline-flex items-center gap-2 text-xs font-semibold text-text-primary cursor-pointer min-h-[40px] touch-manipulation">
                                <input type="checkbox" name="is_featured" value="1" x-model="editProduct.is_featured" class="rounded border-border-control text-brand-primary focus:ring-brand-primary w-4 h-4" />
                                <span>Produk unggulan homepage</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row justify-end gap-2 pt-3 border-t border-border-default">
                        <x-ui.button type="button" @click="showEditModal = false" variant="secondary" size="sm" class="w-full sm:w-auto min-h-[44px] sm:min-h-0">Batal</x-ui.button>
                        <x-ui.button type="submit" variant="primary" size="sm" class="w-full sm:w-auto min-h-[44px] sm:min-h-0">Perbarui produk</x-ui.button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL CROP GAMBAR PRODUK (WITH REAL 1:1 PACKSHOT VISUAL GUIDE) --}}
        <div 
            x-show="cropModalOpen" 
            x-cloak 
            @click.stop
            x-transition 
            class="fixed inset-0 z-[120] flex items-center justify-center bg-brand-primary/75 p-4"
        >
            <div @click.outside="cropModalOpen = false" class="w-full max-w-xl rounded-lg border border-border-default bg-surface-raised p-5 shadow-overlay space-y-4 text-text-primary">
                <div class="flex items-start justify-between gap-4 border-b border-border-default pb-3">
                    <div>
                        <h3 class="font-sans text-base font-bold text-text-primary">Atur Crop Foto Produk (1:1)</h3>
                        <p class="mt-0.5 text-xs text-text-secondary">Posisikan botol atau jar produk di tengah agar tampilan katalog simetris &amp; elegan.</p>
                    </div>
                    <button type="button" @click="cropModalOpen = false" class="text-text-secondary hover:text-text-primary p-1.5 rounded-md hover:bg-surface-muted transition-colors cursor-pointer" aria-label="Tutup">
                        <x-ui.icon name="x" size="xs" />
                    </button>
                </div>

                {{-- Real Scale Guide Info Bar --}}
                <div class="flex items-center justify-between bg-surface-muted/60 px-3.5 py-2 rounded-md border border-border-subtle text-xs text-text-secondary">
                    <div class="flex items-center gap-1.5 font-medium text-text-primary">
                        <x-ui.icon name="crop" size="xs" class="text-brand-primary" />
                        <span>Skala Riil: <strong class="text-brand-primary font-mono">1:1 Persegi (800 × 800 px)</strong></span>
                    </div>
                    <span class="text-xs text-text-muted">Gunakan garis tengah untuk simetri botol/jar</span>
                </div>

                {{-- Canvas Area with Real Visual Guide Overlay --}}
                <div class="relative overflow-hidden rounded-lg border border-border-default bg-brand-primary flex items-center justify-center p-2 shadow-none">
                    <canvas 
                        x-ref="cropCanvas" 
                        width="800" 
                        height="800" 
                        @pointerdown="startCropDrag($event)" 
                        @pointermove="moveCropDrag($event)" 
                        @pointerup="stopCropDrag()" 
                        @pointerleave="stopCropDrag()" 
                        class="block aspect-square h-auto w-full cursor-grab touch-none active:cursor-grabbing max-h-[48vh] max-w-[360px] object-contain mx-auto"
                    ></canvas>

                    {{-- Real Visual Guide Overlay (Center Crosshair + Safe Packshot Margin) --}}
                    <div class="pointer-events-none absolute inset-2 flex items-center justify-center max-w-[360px] mx-auto aspect-square">
                        {{-- 3x3 Grid --}}
                        <div class="absolute inset-0 grid grid-cols-3 grid-rows-3">
                            <div class="border-r border-b border-white/20"></div>
                            <div class="border-r border-b border-white/20"></div>
                            <div class="border-b border-white/20"></div>
                            <div class="border-r border-b border-white/20"></div>
                            <div class="border-r border-b border-white/20"></div>
                            <div class="border-b border-white/20"></div>
                            <div class="border-r border-white/20"></div>
                            <div class="border-r border-white/20"></div>
                            <div></div>
                        </div>

                        {{-- Sumbu Simetri Vertikal (Garis Tengah Kemasan) --}}
                        <div class="absolute inset-y-0 left-1/2 w-px -translate-x-1/2 border-l border-dashed border-accent/80"></div>
                        {{-- Sumbu Simetri Horizontal --}}
                        <div class="absolute inset-x-0 top-1/2 h-px -translate-y-1/2 border-t border-dashed border-accent/80"></div>

                        {{-- Packshot Safe Zone Border --}}
                        <div class="absolute inset-6 sm:inset-8 rounded-lg border-2 border-dashed border-accent/70 flex flex-col justify-between p-2">
                            <span class="text-xs uppercase tracking-wider font-semibold text-accent bg-brand-primary/80 px-1.5 py-0.5 rounded self-start">Area Aman Kemasan</span>
                            <span class="text-xs text-accent/90 bg-brand-primary/80 px-1.5 py-0.5 rounded self-end">Simetri Tengah</span>
                        </div>
                    </div>
                </div>

                <p x-show="cropError" x-text="cropError" class="rounded-md bg-danger/10 border border-danger/20 px-3 py-2 text-xs font-medium text-danger"></p>

                <div class="flex items-center gap-3">
                    <label for="product_crop_zoom" class="text-xs font-semibold text-text-primary shrink-0">Zoom</label>
                    <input 
                        id="product_crop_zoom" 
                        type="range" 
                        min="1" 
                        max="3" 
                        step="0.05" 
                        x-model.number="cropZoom" 
                        @input="updateCropZoom()" 
                        class="w-full accent-brand-primary cursor-pointer"
                    >
                    <span class="w-10 text-right text-xs font-mono text-text-secondary shrink-0" x-text="cropZoom.toFixed(2) + 'x'"></span>
                    <button 
                        type="button" 
                        @click="resetCrop()" 
                        class="shrink-0 text-xs font-semibold px-2.5 py-1 rounded border border-border-default bg-surface hover:bg-surface-muted text-text-primary transition-colors cursor-pointer"
                    >
                        Reset
                    </button>
                </div>

                <div class="flex justify-end gap-2 border-t border-border-default pt-3">
                    <x-ui.button type="button" @click="cropModalOpen = false" variant="secondary" size="sm">Batal</x-ui.button>
                    <x-ui.button type="button" @click="applyCrop()" variant="primary" size="sm">Gunakan hasil crop (1:1)</x-ui.button>
                </div>
            </div>
        </div>
          <!-- MODAL KELOLA SELURUH KATEGORI PRODUK SKINCARE -->
        <div 
            x-show="categoryManagerModal.open" 
            x-cloak
            class="fixed inset-0 z-[100] overflow-y-auto flex items-end sm:items-center justify-center p-0 sm:p-4 bg-brand-primary/60"
        >
            <div 
                @click.stop
                class="relative bg-surface-raised rounded-lg border border-border-default shadow-overlay max-w-xl w-full overflow-hidden flex flex-col max-h-[90dvh] sm:max-h-[85vh] z-10 text-text-primary"
            >
                <!-- Manager Header -->
                <div class="px-5 py-4 border-b border-border-default bg-surface-raised flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-text-primary">Kelola Kategori Skincare</h3>
                        <p class="text-xs text-text-secondary mt-0.5">Tambah, ubah nama, atau hapus kategori khusus produk skincare.</p>
                    </div>
                    <button 
                        type="button" 
                        @click="categoryManagerModal.open = false" 
                        class="h-8 w-8 flex items-center justify-center rounded-md text-text-muted hover:text-text-primary hover:bg-surface-muted transition-colors cursor-pointer"
                        title="Tutup dialog"
                    >
                        <x-ui.icon name="x" size="sm" />
                    </button>
                </div>

                <!-- Quick Add Category Bar -->
                <div class="p-4 border-b border-border-default bg-surface-raised space-y-2.5">
                    <!-- Alert Feedback Asynchronous -->
                    <div 
                        x-show="categorySuccess" 
                        x-cloak 
                        x-transition
                        class="p-2.5 rounded-md bg-success-subtle text-success border border-success/30 text-xs flex items-center justify-between"
                    >
                        <div class="flex items-center gap-2">
                            <x-ui.icon name="check-circle" size="xs" />
                            <span x-text="categorySuccess"></span>
                        </div>
                        <button type="button" @click="categorySuccess = null" class="text-success hover:opacity-75 cursor-pointer">
                            <x-ui.icon name="x" size="2xs" />
                        </button>
                    </div>

                    <div 
                        x-show="categoryError" 
                        x-cloak 
                        x-transition
                        class="p-2.5 rounded-md bg-danger-subtle text-danger border border-danger/30 text-xs flex items-center justify-between"
                    >
                        <div class="flex items-center gap-2">
                            <x-ui.icon name="alert-triangle" size="xs" />
                            <span x-text="categoryError"></span>
                        </div>
                        <button type="button" @click="categoryError = null" class="text-danger hover:opacity-75 cursor-pointer">
                            <x-ui.icon name="x" size="2xs" />
                        </button>
                    </div>

                    <form @submit.prevent="addCategory()" class="flex items-center gap-2">
                        <input 
                            type="text" 
                            x-model="newCategoryName"
                            x-ref="newCategoryInput"
                            required 
                            maxlength="100" 
                            placeholder="Tulis nama kategori produk baru..." 
                            :disabled="categoryLoading"
                            class="flex-1 h-10 px-3.5 rounded-md border border-border-control bg-surface text-text-primary text-sm placeholder:text-text-muted focus:border-brand-primary focus:ring-1 focus:ring-brand-primary/20 focus:outline-none transition-colors disabled:opacity-50"
                        />
                        <button 
                            type="submit" 
                            :disabled="categoryLoading || !newCategoryName.trim()"
                            class="h-10 px-4 inline-flex items-center justify-center gap-1.5 rounded-md bg-brand-primary text-text-inverse hover:bg-brand-primary-hover font-semibold text-xs tracking-wide transition-colors cursor-pointer shrink-0 disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <span x-show="!categoryLoading">+ Tambah</span>
                            <span x-show="categoryLoading" class="inline-flex items-center gap-1">
                                <svg class="animate-spin h-3.5 w-3.5 text-text-inverse" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                </svg>
                                Menyimpan...
                            </span>
                        </button>
                    </form>
                </div>

                <!-- Categories List -->
                <div class="p-4 overflow-y-auto space-y-2 flex-1 bg-surface-raised">
                    <template x-for="cat in categoriesList" :key="cat.id">
                        <div 
                            x-data="{ editing: false, editName: '' }"
                            class="p-3.5 rounded-lg border border-border-default bg-surface-raised hover:border-brand-primary/30 transition-colors"
                        >
                            <!-- Normal Display State -->
                            <div x-show="!editing" class="flex items-center justify-between gap-3">
                                <div>
                                    <h4 class="font-semibold text-text-primary text-xs sm:text-sm" x-text="cat.name"></h4>
                                    <span class="text-xs text-text-muted" x-text="(cat.products_count || 0) + ' produk terhubung'"></span>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <button 
                                        type="button" 
                                        @click="editing = true; editName = cat.name; $nextTick(() => $refs.editInput.focus())"
                                        class="px-3 py-1.5 rounded-md text-xs font-medium text-text-primary border border-border-control bg-transparent hover:bg-surface-muted transition-colors cursor-pointer"
                                        title="Ubah nama kategori"
                                    >
                                        Edit
                                    </button>
                                    <button 
                                        type="button" 
                                        @click="confirmDeleteCategory(cat.id)"
                                        class="px-3 py-1.5 rounded-md text-xs font-medium text-danger border border-danger/30 bg-transparent hover:bg-danger-subtle transition-colors cursor-pointer"
                                        title="Hapus kategori ini"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </div>

                            <!-- Inline Edit Form State -->
                            <form 
                                x-show="editing" 
                                x-cloak 
                                @submit.prevent="await updateCategory(cat.id, editName); editing = false"
                                class="flex items-center gap-2"
                            >
                                <input 
                                    type="text" 
                                    x-model="editName" 
                                    x-ref="editInput" 
                                    required 
                                    maxlength="100" 
                                    class="flex-1 h-9 px-3 rounded-md border border-border-control text-xs font-medium text-text-primary bg-surface focus:border-brand-primary focus:ring-1 focus:ring-brand-primary/20 focus:outline-none"
                                />
                                <button 
                                    type="submit" 
                                    class="h-9 px-3 inline-flex items-center justify-center rounded-md bg-brand-primary text-text-inverse hover:bg-brand-primary-hover text-xs font-semibold cursor-pointer shrink-0"
                                >
                                    Simpan
                                </button>
                                <button 
                                    type="button" 
                                    @click="editing = false; editName = cat.name" 
                                    class="h-9 px-3 inline-flex items-center justify-center rounded-md border border-border-control bg-transparent text-text-primary hover:bg-surface-muted text-xs font-medium cursor-pointer shrink-0"
                                >
                                    Batal
                                </button>
                            </form>
                        </div>
                    </template>

                    <div x-show="categoriesList.length === 0" class="py-10 text-center text-text-muted bg-surface-raised">
                        <x-ui.icon name="info" size="md" class="mx-auto text-text-tertiary mb-2" />
                        <p class="text-xs">Belum ada kategori produk skincare. Tambahkan kategori baru di atas.</p>
                    </div>
                </div>

                <!-- Footer -->
                <div class="p-3.5 sm:px-5 sm:py-3.5 border-t border-border-default bg-surface-raised flex items-center justify-between text-xs gap-3">
                    <div class="flex items-center gap-1.5 text-xs text-text-muted">
                        <x-ui.icon name="info" size="xs" class="shrink-0 text-brand-secondary" />
                        <span>Menghapus kategori tidak akan menghapus data produk skincare.</span>
                    </div>
                    <button 
                        type="button" 
                        @click="categoryManagerModal.open = false" 
                        class="px-4 py-2 rounded-md border border-border-control bg-transparent text-text-primary hover:bg-surface-muted text-xs font-semibold cursor-pointer shrink-0"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        <!-- CUSTOM CONFIRMATION MODAL -->
        <div 
            x-show="confirmModal.open" 
            x-cloak
            class="fixed inset-0 z-[110] overflow-y-auto flex items-center justify-center p-4 bg-brand-primary/60"
        >
            <div 
                @click.stop
                class="relative bg-surface-raised rounded-lg border border-border-default shadow-overlay max-w-md w-full overflow-hidden p-6 text-center space-y-4 z-10 text-text-primary"
            >
                <div class="space-y-1.5">
                    <h3 class="text-base font-bold text-text-primary" x-text="confirmModal.title"></h3>
                    <p class="text-xs text-text-secondary leading-relaxed" x-text="confirmModal.message"></p>
                </div>

                <!-- Explanatory Submessage -->
                <div class="p-3 rounded-md border border-border-default bg-surface text-left text-xs text-text-secondary">
                    <span x-text="confirmModal.submessage" class="leading-relaxed"></span>
                </div>

                <!-- Action Buttons -->
                <div class="flex items-center justify-end gap-2 pt-2">
                    <x-ui.button 
                        type="button" 
                        @click="confirmModal.open = false" 
                        variant="secondary" 
                        size="sm"
                    >
                        <span x-text="confirmModal.cancelText"></span>
                    </x-ui.button>
                    <x-ui.button 
                        type="button" 
                        @click="submitConfirmForm()" 
                        variant="danger" 
                        size="sm"
                    >
                        <span x-text="confirmModal.confirmText"></span>
                    </x-ui.button>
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
