@extends('layouts.admin')

@section('title', 'Katalog Treatment — D\'Aesthetic Clinic')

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

        function treatmentManagerData() {
            return {
                searchQuery: '{{ request('search', '') }}',
                selectedCategory: '{{ request('category_id', '') }}',
                showFormModal: {{ ($errors->has('normal_price') || $errors->has('duration_minutes') || $errors->has('benefits') || $errors->has('image_file')) ? 'true' : 'false' }},
                formMode: 'create', // 'create' | 'edit'
                activeTab: 'basic', // 'basic' | 'pricing' | 'settings' | 'media'
                formWarningMessage: '',
                formErrors: {
                    name: false,
                    normal_price: false,
                    duration_minutes: false
                },
                clearFormErrors() {
                    this.formErrors = {
                        name: false,
                        normal_price: false,
                        duration_minutes: false
                    };
                },
                imagePreviewUrl: null,
                editId: null,
                openCategoryDropdown: false,
                openStaffDropdown: false,
                featuredToggleLoading: {},
                featuredToggleErrors: {},
                dbFeaturedCount: {{ $stats['featured'] ?? 0 }},
                maxFeatured: {{ \App\Models\Treatment::MAX_FEATURED }},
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
                // Reaktif Kategori untuk AJAX tanpa refresh
                categoriesList: {{ Js::from($categories->map(fn($c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'slug' => $c->slug,
                    'treatments_count' => $c->treatments_count ?? 0,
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
                                type: 'treatment'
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
                            treatments_count: 0
                        };
                        this.categoriesList.unshift(newCat);
                        this.categoriesMap[newCat.id] = newCat.name;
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
                        this.categoriesMap[id] = data.category.name;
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
                        delete this.categoriesMap[id];
                        delete this.categoriesListMap[id];
                        this.removeCategory(id);

                        this.categorySuccess = data.message || 'Kategori berhasil dihapus.';
                        setTimeout(() => { this.categorySuccess = null; }, 3000);
                    } catch (err) {
                        this.categoryError = 'Terjadi kesalahan koneksi saat menghapus kategori.';
                    } finally {
                        this.categoryLoading = false;
                    }
                },
                confirmArchiveTreatment(id) {
                    const item = this.treatmentsMap[id];
                    if (!item) return;
                    this.confirmModal = {
                        open: true,
                        title: 'Arsipkan Layanan Treatment',
                        message: `Apakah Anda yakin ingin mengarsipkan treatment "${item.name}"?`,
                        submessage: 'Treatment yang diarsipkan akan disembunyikan dari katalog publik dan tidak dapat dipesan oleh pasien.',
                        confirmText: 'Arsipkan Treatment',
                        cancelText: 'Batal',
                        type: 'warning',
                        actionUrl: '{{ url('admin/treatments') }}/' + id + '/archive',
                        method: 'PATCH',
                        isCategoryDelete: false,
                        categoryId: null
                    };
                },
                confirmDeleteTreatment(id) {
                    const item = this.treatmentsMap[id];
                    if (!item) return;
                    this.confirmModal = {
                        open: true,
                        title: 'Hapus Treatment',
                        message: `Apakah Anda yakin ingin menghapus treatment "${item.name}"?`,
                        submessage: 'Data yang belum memiliki riwayat reservasi akan dihapus permanen. Treatment yang sudah pernah dipesan akan otomatis diarsipkan agar riwayat pasien tetap aman.',
                        confirmText: 'Hapus Treatment',
                        cancelText: 'Batal',
                        type: 'danger',
                        actionUrl: '{{ url('admin/treatments') }}/' + id,
                        method: 'DELETE',
                        isCategoryDelete: false,
                        categoryId: null
                    };
                },
                confirmDeleteCategory(id) {
                    const cat = this.categoriesList.find(c => c.id === id) || this.categoriesListMap[id];
                    if (!cat) return;
                    const count = cat.treatments_count || 0;
                    this.confirmModal = {
                        open: true,
                        title: 'Hapus Kategori Treatment',
                        message: `Apakah Anda yakin ingin menghapus kategori "${cat.name}"?`,
                        submessage: count > 0 
                            ? `Kategori ini saat ini terhubung ke ${count} treatment. Menghapus kategori akan melepas asosiasi dari treatment tersebut (data treatment TIDAK dihapus).` 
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
                treatmentsMap: {{ Js::from($treatments->keyBy('id')) }},
                categoriesListMap: {{ Js::from($categories->keyBy('id')) }},
                categoriesMap: {{ Js::from($categories->pluck('name', 'id')) }},
                getCategoryName(id) {
                    return this.categoriesMap[id] || '';
                },
                toggleCategory(id) {
                    id = parseInt(id);
                    const idx = this.formData.category_ids.indexOf(id);
                    if (idx > -1) {
                        this.formData.category_ids.splice(idx, 1);
                    } else {
                        this.formData.category_ids.push(id);
                    }
                    this.formData.category_id = this.formData.category_ids[0] || '';
                },
                removeCategory(id) {
                    id = parseInt(id);
                    const idx = this.formData.category_ids.indexOf(id);
                    if (idx > -1) {
                        this.formData.category_ids.splice(idx, 1);
                    }
                    this.formData.category_id = this.formData.category_ids[0] || '';
                },
                isCategorySelected(id) {
                    return this.formData.category_ids.includes(parseInt(id));
                },
                async toggleFeatured(id, form) {
                    if (this.featuredToggleLoading[id]) {
                        return;
                    }

                    const treatment = this.treatmentsMap[id];
                    if (!treatment) {
                        this.featuredToggleErrors[id] = 'Data treatment tidak ditemukan.';
                        return;
                    }

                    // Client-side guard: block turning on 9th star and show alert dialog
                    if (!treatment.is_featured && this.dbFeaturedCount >= this.maxFeatured) {
                        window.dispatchEvent(new CustomEvent('app-alert', {
                            detail: {
                                title: 'Batas Maksimal Unggulan Tercapai',
                                message: 'Maksimal hanya ' + this.maxFeatured + ' treatment yang dapat ditampilkan di Beranda. Silakan nonaktifkan salah satu bintang treatment unggulan lain terlebih dahulu sebelum menambahkan yang baru.',
                                submessage: 'Saat ini terdapat ' + this.dbFeaturedCount + ' treatment aktif berstatus Unggulan (Kapasitas: ' + this.maxFeatured + ' slot).',
                                variant: 'warning',
                                confirmText: 'Mengerti'
                            }
                        }));
                        return;
                    }

                    this.featuredToggleLoading[id] = true;
                    this.featuredToggleErrors[id] = '';

                    try {
                        const csrfToken = form.querySelector('input[name="_token"]')?.value;
                        if (!csrfToken) {
                            throw new Error('Token keamanan tidak ditemukan. Muat ulang halaman.');
                        }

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

                        if (!response.ok || result.success !== true) {
                            const errorMsg = result.message || 'Status Featured gagal diperbarui.';
                            window.dispatchEvent(new CustomEvent('app-alert', {
                                detail: {
                                    title: 'Peringatan Unggulan Beranda',
                                    message: errorMsg,
                                    variant: 'warning',
                                    confirmText: 'Tutup'
                                }
                            }));
                            throw new Error(errorMsg);
                        }

                        treatment.is_featured = Boolean(result.is_featured);
                        if (typeof result.featured_count !== 'undefined') {
                            this.dbFeaturedCount = Number(result.featured_count);
                        } else {
                            this.dbFeaturedCount += treatment.is_featured ? 1 : -1;
                        }
                    } catch (error) {
                        this.featuredToggleErrors[id] = error instanceof Error
                            ? error.message
                            : 'Status Featured gagal diperbarui. Silakan coba lagi.';
                    } finally {
                        this.featuredToggleLoading[id] = false;
                    }
                },
                formData: {
                    name: '',
                    category_id: '',
                    category_ids: [],
                    new_category_name: '',
                    description: '',
                    benefits: [''],
                    normal_price: null,
                    promo_price: null,
                    promo_start: '',
                    promo_end: '',
                    duration_minutes: 60,
                    staff_type: 'Beautician',
                    points_earned: 100,
                    is_featured: false,
                    downtime: '',
                    suitable_for: '',
                    frequency: '',
                    image_url: ''
                },
                openCreate() {
                    this.categoryManagerModal.open = false;
                    this.formMode = 'create';
                    this.activeTab = 'basic';
                    this.formWarningMessage = '';
                    this.clearFormErrors();
                    this.imagePreviewUrl = null;
                    this.editId = null;
                    const defaultCatId = {{ $categories->first()?->id ?? 'null' }};
                    this.formData = {
                        name: '',
                        category_id: defaultCatId || '',
                        category_ids: defaultCatId ? [defaultCatId] : [],
                        description: '',
                        benefits: ['Pembersihan mendalam pori-pori kulit', 'Mencerahkan wajah secara merata'],
                        normal_price: null,
                        promo_price: null,
                        promo_start: '',
                        promo_end: '',
                        duration_minutes: 60,
                        staff_type: 'Beautician',
                        points_earned: null,
                        is_featured: false,
                        downtime: 'Tidak ada downtime (zero downtime)',
                        suitable_for: 'Semua jenis kulit',
                        frequency: 'Dianjurkan setiap 3–4 minggu',
                        image_url: ''
                    };
                    this.showFormModal = true;
                },
                openEdit(id) {
                    const item = typeof id === 'object' ? id : this.treatmentsMap[id];
                    if (!item) return;
                    this.categoryManagerModal.open = false;
                    this.formMode = 'edit';
                    this.activeTab = 'basic';
                    this.formWarningMessage = '';
                    this.clearFormErrors();
                    this.editId = item.id;
                    this.imagePreviewUrl = item.image || item.image_url;

                    const catIds = [];
                    if (Array.isArray(item.categories) && item.categories.length > 0) {
                        item.categories.forEach(c => catIds.push(c.id));
                    } else if (item.category_id) {
                        catIds.push(item.category_id);
                    }

                    let rawBenefits = [];
                    if (Array.isArray(item.benefits)) {
                        rawBenefits = [...item.benefits];
                    } else if (typeof item.benefits === 'string' && item.benefits.trim() !== '') {
                        try {
                            const parsed = JSON.parse(item.benefits);
                            rawBenefits = Array.isArray(parsed) ? parsed : [item.benefits];
                        } catch (e) {
                            rawBenefits = [item.benefits];
                        }
                    }

                    if (rawBenefits.length === 0) {
                        rawBenefits = [''];
                    }

                    this.formData = {
                        name: item.name,
                        category_id: item.category_id || (catIds[0] || ''),
                        category_ids: catIds,
                        description: item.description || '',
                        benefits: rawBenefits,
                        normal_price: formatPriceValue(item.normal_price),
                        promo_price: formatPriceValue(item.promo_price),
                        promo_start: item.promo_start ? item.promo_start.substring(0, 10) : '',
                        promo_end: item.promo_end ? item.promo_end.substring(0, 10) : '',
                        duration_minutes: item.duration_minutes || 60,
                        staff_type: item.staff_type || 'Beautician',
                        points_earned: item.points_earned,
                        is_featured: Boolean(item.is_featured),
                        downtime: item.downtime || '',
                        suitable_for: item.suitable_for || '',
                        frequency: item.frequency || '',
                        image_url: item.image_url || ''
                    };
                    this.showFormModal = true;
                },
                addBenefit() {
                    this.formData.benefits.push('');
                },
                removeBenefit(idx) {
                    if (this.formData.benefits.length > 1) {
                        this.formData.benefits.splice(idx, 1);
                    } else {
                        this.formData.benefits[0] = '';
                    }
                },
                handleImageChange(e) {
                    const file = e.target.files[0];
                    if (!file) return;
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        this.imagePreviewUrl = e.target.result;
                    };
                    reader.readAsDataURL(file);
                },
                checkFormValidity() {
                    const nameVal = (this.formData.name || '').trim();
                    if (!nameVal) {
                        return {
                            valid: false,
                            tab: 'basic',
                            field: 'name',
                            message: 'Nama treatment wajib diisi pada tab 1. Basic Info sebelum menyimpan.'
                        };
                    }

                    const priceRaw = String(this.formData.normal_price || '').replace(/\D/g, '');
                    const priceNum = parseInt(priceRaw, 10);
                    if (!priceRaw || isNaN(priceNum) || priceNum <= 0) {
                        return {
                            valid: false,
                            tab: 'pricing',
                            field: 'normal_price',
                            message: 'Harga normal treatment wajib diisi (nominal > 0) pada tab 2. Harga & Promo.'
                        };
                    }

                    const durationNum = parseInt(this.formData.duration_minutes, 10);
                    if (isNaN(durationNum) || durationNum < 5) {
                        return {
                            valid: false,
                            tab: 'settings',
                            field: 'duration_minutes',
                            message: 'Durasi tindakan treatment wajib diisi minimal 5 menit pada tab 3. Medis & Poin.'
                        };
                    }

                    return { valid: true };
                },
                submitTreatmentForm(e) {
                    this.clearFormErrors();
                    this.formWarningMessage = '';

                    const check = this.checkFormValidity();
                    if (!check.valid) {
                        e.preventDefault();
                        e.stopPropagation();
                        this.activeTab = check.tab;
                        this.formErrors[check.field] = true;
                        this.formWarningMessage = check.message;
                        this.$nextTick(() => {
                            const el = document.querySelector(`[name="${check.field}"]`);
                            if (el) {
                                el.focus();
                                if (el.scrollIntoView) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            }
                        });
                        return false;
                    }

                    // Pastikan input harga dinormalisasi ke integer polos sebelum dikirim
                    const form = e.target;
                    form.querySelectorAll('[data-price-input]').forEach((input) => {
                        input.value = input.value.replace(/\D/g, '');
                    });

                    return true;
                }
            };
        }
    </script>

    <div 
        @open-category-modal.window="openCategoryManager()"
        x-data="treatmentManagerData()"
        class="space-y-6"
    >
        <!-- Alerts & Notifications -->
        @if(session('success'))
            <x-ui.alert variant="success" dismissible="true">
                {{ session('success') }}
            </x-ui.alert>
        @endif

        @if(session('warning'))
            <x-ui.alert variant="warning" dismissible="true">
                {{ session('warning') }}
            </x-ui.alert>
        @endif

        @if($errors->any())
            <x-ui.alert variant="danger">
                <p class="font-bold mb-1">Gagal menyimpan data treatment. Silakan periksa isian form:</p>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <!-- Page Header & Action Controls -->
        <x-admin.page-header 
            title="Katalog Treatment" 
            description="Kelola jenis perawatan medis &amp; estetika dokter, penetapan harga promo, dan perolehan poin loyalitas."
        >
            <x-slot name="actions">
                <div class="flex items-center gap-2 flex-wrap">
                    <x-ui.button 
                        href="{{ route('treatments.index') }}" 
                        target="_blank" 
                        variant="secondary" 
                        size="sm"
                    >
                        <span>Lihat di web publik</span>
                        <svg class="w-3.5 h-3.5 ml-1 text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"></path>
                        </svg>
                    </x-ui.button>

                    <x-ui.button 
                        type="button" 
                        id="btn-manage-categories-treatment"
                        @click.stop="openCategoryManager()"
                        variant="secondary" 
                        size="sm"
                        title="Buka panel kelola seluruh kategori treatment"
                    >
                        <svg class="w-3.5 h-3.5 mr-1 text-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                        </svg>
                        <span>Kategori (<span x-text="categoriesList.length">{{ $categories->count() }}</span>)</span>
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
                        <span>Tambah treatment</span>
                    </x-ui.button>
                </div>
            </x-slot>
        </x-admin.page-header>

        <!-- KPI Strip (4 Kolom Terpadu) -->
        <div class="grid grid-cols-2 lg:grid-cols-4 bg-surface-raised border border-border-default rounded-lg overflow-hidden divide-y sm:divide-y-0 sm:divide-x divide-border-default">
            <div class="p-4 sm:p-5">
                <span class="text-xs font-semibold text-muted uppercase tracking-wider block">Total treatment</span>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-text-primary">{{ $stats['total'] }}</span>
                    <span class="text-xs text-muted">layanan</span>
                </div>
                <span class="text-xs text-muted mt-1 block">Seluruh data dalam katalog</span>
            </div>

            <div class="p-4 sm:p-5">
                <span class="text-xs font-semibold text-muted uppercase tracking-wider block">Layanan aktif</span>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-text-primary">{{ $stats['active'] }}</span>
                    <span class="text-xs text-muted">tersedia</span>
                </div>
                <span class="text-xs text-muted mt-1 block">Dapat dipesan oleh pasien</span>
            </div>

            <div class="p-4 sm:p-5">
                <span class="text-xs font-semibold text-muted uppercase tracking-wider block">Sedang promo</span>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-text-primary">{{ $stats['promo'] }}</span>
                    <span class="text-xs text-muted">promo aktif</span>
                </div>
                <span class="text-xs text-muted mt-1 block">Memiliki harga diskon</span>
            </div>

            <div class="p-4 sm:p-5">
                <span class="text-xs font-semibold text-muted uppercase tracking-wider block">Diarsipkan</span>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-text-primary">{{ $stats['archived'] }}</span>
                    <span class="text-xs text-muted">tersimpan</span>
                </div>
                <span class="text-xs text-muted mt-1 block">Disembunyikan dari publik</span>
            </div>
        </div>

        <div 
            x-data="seamlessTable({ 
                perPage: 10, 
                defaultSort: 'newest',
                defaultStatus: '{{ $status }}',
                defaultCategory: '{{ $categoryId }}',
                defaultSearch: '{{ $search }}'
            })"
            class="space-y-4"
        >
            <!-- Filter & Search Toolbar (100% Client-Side Tanpa Reload) -->
            <div class="bg-surface-raised rounded-lg border border-border-default p-3.5 sm:p-4 flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4">
                <div class="flex flex-1 flex-col sm:flex-row items-stretch sm:items-center gap-2.5 sm:gap-3">
                    <div class="relative flex-1 max-w-md">
                        <svg class="w-4 h-4 text-muted absolute left-3 top-3 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        <input 
                            type="search" 
                            x-model="searchQuery" 
                            placeholder="Cari nama atau deskripsi perawatan..." 
                            class="w-full min-h-[40px] pl-9 pr-3 rounded-md border border-border bg-surface-raised text-text-primary placeholder:text-muted focus:border-foreground focus:ring-1 focus:ring-foreground focus:outline-none text-base sm:text-xs font-normal"
                        />
                    </div>

                    {{-- Category Filter --}}
                    <select 
                        x-model="selectedCategory" 
                        class="min-h-[40px] px-3 rounded-md border border-border bg-surface-raised text-base sm:text-xs font-medium text-text-primary focus:border-foreground focus:outline-none cursor-pointer"
                    >
                        <option value="">Semua kategori ({{ count($treatments) }} item)</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">
                                {{ $category->name }} ({{ $category->treatments_count }} item)
                            </option>
                        @endforeach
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

                <!-- Status Tabs -->
                <div class="flex items-center gap-1 bg-surface-muted p-1 rounded-md border border-border text-xs self-start md:self-auto overflow-x-auto">
                    <button 
                        type="button"
                        @click="selectedStatus = 'all'"
                        :class="selectedStatus === 'all' ? 'bg-surface-raised text-text-primary font-semibold shadow-none' : 'text-muted hover:text-text-primary'"
                        class="min-h-[36px] px-3 py-1.5 rounded transition-colors flex items-center justify-center touch-manipulation whitespace-nowrap cursor-pointer select-none"
                    >
                        Semua ({{ $stats['total'] }})
                    </button>
                    <button 
                        type="button"
                        @click="selectedStatus = 'active'"
                        :class="selectedStatus === 'active' ? 'bg-surface-raised text-text-primary font-semibold shadow-none' : 'text-muted hover:text-text-primary'"
                        class="min-h-[36px] px-3 py-1.5 rounded transition-colors flex items-center justify-center touch-manipulation whitespace-nowrap cursor-pointer select-none"
                    >
                        Aktif ({{ $stats['active'] }})
                    </button>
                    <button 
                        type="button"
                        @click="selectedStatus = 'featured'"
                        :class="selectedStatus === 'featured' ? 'bg-surface-raised text-warning font-semibold shadow-none' : 'text-muted hover:text-text-primary'"
                        class="min-h-[36px] px-3 py-1.5 rounded transition-colors flex items-center gap-1.5 justify-center touch-manipulation whitespace-nowrap cursor-pointer select-none"
                    >
                        <svg class="h-3.5 w-3.5 text-warning fill-current" viewBox="0 0 24 24"><path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>
                        <span>Unggulan (<span x-text="dbFeaturedCount"></span>/{{ \App\Models\Treatment::MAX_FEATURED }})</span>
                    </button>
                    <button 
                        type="button"
                        @click="selectedStatus = 'archived'"
                        :class="selectedStatus === 'archived' ? 'bg-surface-raised text-text-primary font-semibold shadow-none' : 'text-muted hover:text-text-primary'"
                        class="min-h-[36px] px-3 py-1.5 rounded transition-colors flex items-center justify-center touch-manipulation whitespace-nowrap cursor-pointer select-none"
                    >
                        Diarsipkan ({{ $stats['archived'] }})
                    </button>
                </div>
            </div>

            <!-- Alert Kuota Unggulan Melebihi Kapasitas (jika > 8) -->
            <div x-show="dbFeaturedCount > maxFeatured" class="bg-warning-subtle border border-warning/30 rounded-lg p-3.5 sm:p-4 text-xs flex items-start gap-3 text-warning shadow-none">
                <svg class="w-5 h-5 text-warning shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <div class="flex-1 space-y-1">
                    <p class="font-bold text-warning text-xs sm:text-sm">
                        Kapasitas Unggulan Beranda Terlampaui (<span x-text="dbFeaturedCount"></span> / {{ \App\Models\Treatment::MAX_FEATURED }} Terpasang)
                    </p>
                    <p class="text-warning leading-relaxed">
                        Saat ini terdapat <strong x-text="dbFeaturedCount"></strong> treatment berstatus bintang/unggulan aktif, sedangkan halaman Beranda publik hanya dapat menampilkan maksimal <strong>{{ \App\Models\Treatment::MAX_FEATURED }} treatment</strong>. Treatment ke-9 dan seterusnya tidak akan muncul di website publik. Silakan matikan bintang pada treatment yang tidak diperlukan.
                    </p>
                </div>
                <button type="button" @click="selectedStatus = 'featured'" class="shrink-0 px-3 py-1.5 rounded-md bg-warning text-white font-semibold text-xs hover:bg-warning/90 transition-colors cursor-pointer">
                    Kelola Bintang
                </button>
            </div>

            <!-- Treatment Table Connected to DB -->
            <div class="bg-surface-raised rounded-lg border border-border-default overflow-hidden">
                <div class="p-3.5 sm:p-4 border-b border-border flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-semibold text-text-primary">Daftar Perawatan Medis &amp; Estetika</h3>
                        <p class="text-xs text-muted mt-0.5">
                            Menampilkan <strong class="text-text-primary font-semibold" x-text="startItem"></strong> - <strong class="text-text-primary font-semibold" x-text="endItem"></strong> dari <strong class="text-text-primary font-semibold" x-text="totalItems">{{ count($treatments) }}</strong> data
                        </p>
                    </div>

                    <div class="flex items-center gap-1.5 self-start sm:self-auto">
                        <label class="text-xs font-semibold text-muted whitespace-nowrap text-xs">Urutkan:</label>
                        <select x-model="sortBy" class="min-h-[36px] px-3 py-1.5 rounded-md border border-border bg-surface-raised text-text-primary text-base sm:text-xs focus:border-foreground focus:outline-none font-medium cursor-pointer">
                            <option value="newest">Terbaru</option>
                            <option value="oldest">Terlama</option>
                            <option value="name_asc">Nama treatment (A - Z)</option>
                            <option value="name_desc">Nama treatment (Z - A)</option>
                            <option value="num_desc">Harga (termahal)</option>
                            <option value="num_asc">Harga (termurah)</option>
                        </select>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse block md:table">
                        <thead class="hidden md:table-header-group">
                            <tr class="bg-surface-muted border-b border-border text-xs font-semibold text-muted text-xs">
                                <th scope="col" class="py-3 px-4">Treatment</th>
                                <th scope="col" class="py-3 px-4">Kategori</th>
                                <th scope="col" class="py-3 px-4 text-right">Harga normal</th>
                                <th scope="col" class="py-3 px-4">Promo</th>
                                <th scope="col" class="py-3 px-4 text-center">Reward poin</th>
                                <th scope="col" class="py-3 px-4 text-center">Status</th>
                                <th scope="col" class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle text-text-primary block md:table-row-group">
                            @forelse($treatments as $t)
                                <tr 
                                    data-sort-name="{{ $t->name }}"
                                    data-sort-date="{{ $t->created_at?->timestamp }}"
                                    data-sort-num="{{ (float) $t->normal_price }}"
                                    data-sort-status="{{ $t->status }}"
                                    data-filter-status="{{ $t->status }}"
                                    data-is-featured="{{ $t->is_featured ? '1' : '0' }}"
                                    data-is-promo="{{ $t->hasActivePromo() ? '1' : '0' }}"
                                    data-filter-categories="{{ $t->categories ? $t->categories->pluck('id')->push($t->category_id)->filter()->unique()->implode(',') : ($t->category_id ?? '') }}"
                                class="block md:table-row p-3.5 sm:p-4 md:p-0 hover:bg-surface-muted transition-colors border-b border-border md:border-b-0 space-y-1.5 md:space-y-0 {{ $t->status === 'archived' ? 'opacity-60 bg-surface-muted/50' : '' }}"
                            >
                                <td class="block md:table-cell py-1 md:py-3 px-0 md:px-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-12 h-12 rounded-md overflow-hidden bg-surface-muted border border-border shrink-0">
                                            <img 
                                                src="{{ $t->image }}" 
                                                alt="{{ $t->name }}" 
                                                class="w-full h-full object-cover object-center"
                                                onerror="this.onerror=null;this.src='{{ asset('images/placeholder/treatment.jpg') }}';" loading="lazy" decoding="async"
                                            />
                                        </div>
                                        <div>
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span class="font-semibold text-text-primary text-sm md:text-xs">{{ $t->name }}</span>
                                                <span
                                                    x-cloak
                                                    x-show="treatmentsMap[{{ $t->id }}]?.is_featured"
                                                    class="px-1.5 py-0.5 rounded text-xs font-semibold bg-accent-subtle text-text-primary"
                                                >Featured</span>
                                            </div>
                                            <span class="text-xs text-muted block mt-0.5">
                                                {{ $t->duration }} • {{ $t->staff_type }}
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td class="block md:table-cell py-0.5 md:py-3 px-0 md:px-4">
                                    <div class="flex flex-wrap gap-1 max-w-[220px]">
                                        @if($t->categories && $t->categories->count() > 0)
                                            @foreach($t->categories as $cat)
                                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-xs font-medium bg-surface-muted border border-border text-text-primary">
                                                    {{ $cat->name }}
                                                </span>
                                            @endforeach
                                        @elseif($t->category)
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-xs font-medium bg-surface-muted border border-border text-text-primary">
                                                {{ $t->category->name }}
                                            </span>
                                        @else
                                            <span class="text-muted text-xs italic">Tanpa kategori</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="inline-block md:table-cell py-0.5 md:py-3 px-0 md:px-4 text-left md:text-right font-mono font-semibold tabular-nums text-text-primary mr-3 md:mr-0 text-xs">
                                    Rp {{ number_format($t->normal_price, 0, ',', '.') }}
                                </td>
                                <td class="inline-block md:table-cell py-0.5 md:py-3 px-0 md:px-4 mr-3 md:mr-0 text-xs">
                                    @if($t->promo_price && $t->promo_price > 0)
                                        <p class="font-mono font-semibold text-text-primary tabular-nums">
                                            Rp {{ number_format($t->promo_price, 0, ',', '.') }}
                                        </p>
                                        @if($t->promo_end)
                                            <span class="text-xs text-muted block">s/d {{ $t->promo_end->format('d M Y') }}</span>
                                        @endif
                                    @else
                                        <span class="text-muted font-mono">-</span>
                                    @endif
                                </td>
                                <td class="inline-block md:table-cell py-0.5 md:py-3 px-0 md:px-4 text-left md:text-center font-mono tabular-nums text-text-primary mr-3 md:mr-0 text-xs">
                                    +{{ $t->points }} Poin
                                </td>
                                <td class="inline-block md:table-cell py-0.5 md:py-3 px-0 md:px-4 text-left md:text-center whitespace-nowrap">
                                    @if($t->status === 'archived')
                                        <x-ui.badge variant="neutral" size="sm">Diarsipkan</x-ui.badge>
                                    @elseif($t->hasActivePromo())
                                        <x-ui.badge variant="warning" size="sm">Promo aktif</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="success" size="sm">Aktif</x-ui.badge>
                                    @endif
                                </td>
                                <td class="block md:table-cell py-1.5 md:py-3.5 px-0 md:px-4 text-left md:text-right whitespace-nowrap pt-2 md:pt-3.5 border-t border-border/40 md:border-t-0">
                                    <div class="flex items-center md:justify-end gap-1.5 text-xs flex-wrap md:flex-nowrap">
                                        <!-- Edit Button -->
                                        <x-ui.table-action 
                                            type="edit" 
                                            @click="openEdit({{ $t->id }})" 
                                            title="Edit data treatment"
                                        />

                                        <!-- Preview in Public Web (Lihat) -->
                                        <x-ui.table-action
                                            type="view"
                                            href="{{ route('treatments.show', $t->slug) }}"
                                            target="_blank"
                                            rel="noopener"
                                            title="Pratinjau treatment di web publik"
                                        />

                                        <!-- Toggle Featured Button with Star Icon -->
                                        <form method="POST" action="{{ route('admin.treatments.toggle-featured', $t) }}" class="inline" @submit.prevent="toggleFeatured({{ $t->id }}, $event.currentTarget)">
                                            @csrf @method('PATCH')
                                            <button 
                                                type="submit" 
                                                :class="treatmentsMap[{{ $t->id }}]?.is_featured ? 'border-warning/30 bg-warning-subtle text-warning' : (dbFeaturedCount >= maxFeatured ? 'border-border/60 bg-surface-muted/40 text-muted/50 hover:border-warning/50 hover:text-warning' : 'border-border bg-surface text-muted hover:text-text-primary')"
                                                class="inline-flex min-h-[40px] min-w-[40px] h-10 w-10 md:h-7 md:w-7 md:min-h-0 md:min-w-0 items-center justify-center rounded-md border text-xs font-semibold shadow-none transition-colors cursor-pointer touch-manipulation disabled:cursor-wait disabled:opacity-50"
                                                :disabled="featuredToggleLoading[{{ $t->id }}]"
                                                :title="treatmentsMap[{{ $t->id }}]?.is_featured ? 'Hapus dari Featured Beranda' : (dbFeaturedCount >= maxFeatured ? 'Batas maksimal 8 unggulan tercapai. Klik untuk informasi.' : 'Jadikan Featured di Beranda')"
                                                :aria-label="treatmentsMap[{{ $t->id }}]?.is_featured ? 'Hapus dari Featured Beranda' : 'Jadikan Featured di Beranda'"
                                            >
                                                <svg class="h-4 w-4 md:h-3.5 md:w-3.5" :fill="treatmentsMap[{{ $t->id }}]?.is_featured ? 'currentColor' : 'none'" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path>
                                                </svg>
                                            </button>
                                        </form>
                                        <span
                                            x-cloak
                                            x-show="featuredToggleErrors[{{ $t->id }}]"
                                            x-text="featuredToggleErrors[{{ $t->id }}]"
                                            role="alert"
                                            class="max-w-[120px] text-xs font-semibold text-danger"
                                        ></span>

                                        <!-- Archive / Restore Button with Icon -->
                                        @if($t->status === 'archived')
                                            <form method="POST" action="{{ route('admin.treatments.restore', $t) }}" class="inline">
                                                @csrf @method('PATCH')
                                                <x-ui.table-action 
                                                    type="restore" 
                                                    typeAttr="submit" 
                                                    title="Pulihkan Treatment ke Aktif"
                                                />
                                            </form>
                                        @else
                                            <x-ui.table-action 
                                                 type="archive" 
                                                 @click="confirmArchiveTreatment({{ $t->id }})" 
                                                 title="Arsipkan Treatment"
                                            />
                                        @endif

                                        <!-- Delete Button -->
                                        <x-ui.table-action 
                                            type="delete" 
                                            @click="confirmDeleteTreatment({{ $t->id }})" 
                                            title="Hapus Treatment"
                                        />
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr class="block md:table-row">
                                <td colspan="7" class="block md:table-cell py-12 text-center">
                                    <x-ui.empty-state 
                                        icon="sparkles" 
                                        title="Tidak ada data treatment" 
                                        description="Tidak ada data treatment yang sesuai dengan filter pencarian. Silakan tambahkan treatment baru." 
                                        actionText="Tambah Treatment Baru"
                                        actionClick="openCreate()"
                                    />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            {{-- Seamless Client-side Pagination --}}
            <x-admin.seamless-pagination />
        </div>
        </div>

        <!-- MODAL FORM MODULAR (Basic Info, Pricing, Settings, Media) -->
        <div 
            x-show="showFormModal" 
            x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-brand-primary/60"
        >
            <div 
                @click.stop
                class="relative bg-surface-raised rounded-lg border border-border-default shadow-overlay max-w-2xl w-full overflow-hidden flex flex-col max-h-[92vh] z-10 text-text-primary"
            >
                <form 
                    method="POST" 
                    :action="formMode === 'create' ? '{{ route('admin.treatments.store') }}' : '{{ url('admin/treatments') }}/' + editId" 
                    enctype="multipart/form-data" 
                    novalidate
                    @submit="submitTreatmentForm($event)"
                    class="flex flex-col flex-1 overflow-hidden"
                >
                    @csrf
                    <template x-if="formMode === 'edit'">
                        <input type="hidden" name="_method" value="PUT">
                    </template>

                    <!-- Modal Top Header -->
                    <div class="p-5 border-b border-border-default flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-text-primary" x-text="formMode === 'create' ? 'Tambah Layanan Treatment Baru' : 'Edit Layanan Treatment'"></h3>
                            <p class="text-xs text-text-secondary mt-0.5">Lengkapi data layanan medis &amp; estetika, penetapan harga promo, dan media promosi.</p>
                        </div>
                        <button type="button" @click="showFormModal = false" class="text-text-secondary hover:text-text-primary cursor-pointer p-1.5 rounded-lg hover:bg-surface-muted transition-colors" title="Tutup">
                            <x-ui.icon name="x" size="xs" />
                        </button>
                    </div>

                    <!-- Tab Navigation: 4 Kategori Modular -->
                    <div class="flex items-center border-b border-border-default bg-surface-muted/40 px-5 gap-2 text-xs font-semibold overflow-x-auto">
                        <button 
                            type="button" 
                            @click="activeTab = 'basic'" 
                            :class="activeTab === 'basic' ? 'border-brand-primary text-brand-primary bg-surface-raised font-bold' : 'border-transparent text-text-secondary hover:text-text-primary'"
                            class="py-2.5 px-3 border-b-2 rounded-t transition-colors cursor-pointer whitespace-nowrap flex items-center gap-1.5"
                        >
                            <span>1. Basic Info</span>
                            <span x-show="formErrors.name" x-cloak class="w-2 h-2 rounded-full bg-danger"></span>
                        </button>
                        <button 
                            type="button" 
                            @click="activeTab = 'pricing'" 
                            :class="activeTab === 'pricing' ? 'border-brand-primary text-brand-primary bg-surface-raised font-bold' : 'border-transparent text-text-secondary hover:text-text-primary'"
                            class="py-2.5 px-3 border-b-2 rounded-t transition-colors cursor-pointer whitespace-nowrap flex items-center gap-1.5"
                        >
                            <span>2. Harga &amp; Promo</span>
                            <span x-show="formErrors.normal_price" x-cloak class="w-2 h-2 rounded-full bg-danger"></span>
                        </button>
                        <button 
                            type="button" 
                            @click="activeTab = 'settings'" 
                            :class="activeTab === 'settings' ? 'border-brand-primary text-brand-primary bg-surface-raised font-bold' : 'border-transparent text-text-secondary hover:text-text-primary'"
                            class="py-2.5 px-3 border-b-2 rounded-t transition-colors cursor-pointer whitespace-nowrap flex items-center gap-1.5"
                        >
                            <span>3. Medis &amp; Poin</span>
                            <span x-show="formErrors.duration_minutes" x-cloak class="w-2 h-2 rounded-full bg-danger"></span>
                        </button>
                        <button 
                            type="button" 
                            @click="activeTab = 'media'" 
                            :class="activeTab === 'media' ? 'border-brand-primary text-brand-primary bg-surface-raised font-bold' : 'border-transparent text-text-secondary hover:text-text-primary'"
                            class="py-2.5 px-3 border-b-2 rounded-t transition-colors cursor-pointer whitespace-nowrap"
                        >
                            <span>4. Foto Treatment</span>
                        </button>
                    </div>

                    <!-- In-Modal Warning Banner -->
                    <div x-show="formWarningMessage" x-cloak class="mx-5 mt-3 p-3 rounded-lg bg-warning-subtle border border-warning/30 text-warning text-xs flex items-center justify-between gap-2 transition-all">
                        <div class="flex items-center gap-2 min-w-0">
                            <x-ui.icon name="alert-triangle" size="xs" class="shrink-0 text-warning" />
                            <span class="font-medium" x-text="formWarningMessage"></span>
                        </div>
                        <button type="button" @click="formWarningMessage = ''" class="text-warning hover:text-warning p-1 cursor-pointer shrink-0" aria-label="Tutup pesan">
                            <x-ui.icon name="x" size="2xs" />
                        </button>
                    </div>

                    <!-- Tab Contents (Scrollable Body) -->
                    <div class="p-5 overflow-y-auto space-y-4 text-xs flex-1">
                        <!-- 1. BASIC INFORMATION TAB -->
                        <div x-show="activeTab === 'basic'" class="space-y-4">
                            <div>
                                <label class="block font-semibold text-text-primary mb-1">Nama treatment <span class="text-danger">*</span></label>
                                <input 
                                    type="text" 
                                    name="name" 
                                    x-model="formData.name" 
                                    @input="formErrors.name = false; if(formWarningMessage.includes('Nama')) formWarningMessage = ''"
                                    placeholder="Contoh: Hydra Facial Deluxe" 
                                    class="w-full h-9 px-3 rounded-md border bg-surface text-text-primary text-xs focus:ring-1 focus:ring-brand-primary focus:outline-none transition-colors"
                                    :class="formErrors.name ? 'border-danger ring-1 ring-danger/30 bg-danger-subtle/10' : 'border-border-control focus:border-brand-primary'"
                                />
                                <p x-show="formErrors.name" x-cloak class="mt-1 text-xs text-danger font-medium flex items-center gap-1">
                                    <x-ui.icon name="alert-circle" size="xs" class="shrink-0" />
                                    <span>Nama treatment wajib diisi.</span>
                                </p>
                            </div>

                            <!-- Dynamic Multi-Category Selector -->
                            <div>
                                <label class="block font-semibold text-text-primary mb-1">Kategori treatment</label>

                                <!-- Selected Category Badges -->
                                <div class="flex flex-wrap gap-1.5 mb-2" x-show="formData.category_ids.length > 0">
                                    <template x-for="catId in formData.category_ids" :key="catId">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded text-xs font-medium bg-surface-muted border border-border-subtle text-text-primary">
                                            <span x-text="getCategoryName(catId)"></span>
                                            <button 
                                                type="button" 
                                                @click="removeCategory(catId)" 
                                                class="text-text-secondary hover:text-text-primary cursor-pointer flex items-center justify-center"
                                                title="Hapus kategori ini"
                                            >
                                                <x-ui.icon name="x" size="xs" />
                                            </button>
                                        </span>
                                    </template>
                                </div>

                                <div x-data="{ openCat: false }" @click.outside="openCat = false" class="relative">
                                    <!-- Hidden inputs for form submit -->
                                    <template x-for="catId in formData.category_ids" :key="'input-' + catId">
                                        <input type="hidden" name="category_ids[]" :value="catId">
                                    </template>
                                    <input type="hidden" name="category_id" :value="formData.category_id">

                                    <button 
                                        type="button" 
                                        @click="openCat = !openCat" 
                                        class="w-full h-9 px-3 rounded-md border border-border-control bg-surface text-xs flex items-center justify-between text-left transition-colors cursor-pointer text-text-primary"
                                    >
                                        <span class="truncate font-medium" x-text="formData.category_ids.length > 0 ? (formData.category_ids.length + ' Kategori Terpilih') : 'Pilih satu atau lebih kategori treatment...'"></span>
                                        <svg class="w-4 h-4 text-text-secondary flex-shrink-0" :class="openCat ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                        </svg>
                                    </button>

                                    <!-- Floating Custom Dropdown List -->
                                    <div 
                                        x-show="openCat" 
                                        x-cloak
                                        class="absolute left-0 right-0 mt-1 bg-surface-raised rounded-md border border-border-default shadow-overlay p-1 z-50 max-h-56 overflow-y-auto space-y-0.5"
                                    >
                                        <template x-for="category in categoriesList" :key="category.id">
                                            <button 
                                                type="button" 
                                                @click="toggleCategory(category.id)" 
                                                class="w-full px-2.5 py-1.5 rounded text-left text-xs flex items-center justify-between transition-colors cursor-pointer"
                                                :class="isCategorySelected(category.id) ? 'bg-surface-muted font-bold text-brand-primary' : 'text-text-primary hover:bg-surface'"
                                            >
                                                <span x-text="category.name"></span>
                                                <span x-show="isCategorySelected(category.id)" class="text-xs text-brand-primary">
                                                    <x-ui.icon name="check" size="xs" />
                                                </span>
                                            </button>
                                        </template>
                                        <div x-show="categoriesList.length === 0" class="p-3 text-center text-xs text-text-secondary">
                                            <p>Belum ada kategori treatment.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="block font-semibold text-text-primary mb-1">Deskripsi medis &amp; perawatan</label>
                                <textarea 
                                    name="description" 
                                    rows="3" 
                                    x-model="formData.description" 
                                    placeholder="Penjelasan lengkap mengenai prosedur, indikasi perawatan, dan manfaat bagi kulit..." 
                                    class="w-full px-3 py-2 rounded-md border border-border-control bg-surface text-text-primary text-xs focus:border-brand-primary focus:ring-1 focus:ring-brand-primary focus:outline-none resize-none"
                                ></textarea>
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label class="font-semibold text-text-primary">Manfaat utama (Benefits)</label>
                                    <button type="button" @click="addBenefit()" class="text-brand-primary hover:underline font-semibold text-xs cursor-pointer">
                                        + Tambah manfaat
                                    </button>
                                </div>
                                <div class="space-y-2">
                                    <template x-for="(benefit, idx) in formData.benefits" :key="idx">
                                        <div class="flex items-center gap-2">
                                            <input 
                                                type="text" 
                                                name="benefits[]" 
                                                x-model="formData.benefits[idx]" 
                                                placeholder="Contoh: Mengencangkan kulit wajah & pori-pori" 
                                                class="w-full h-8 px-3 rounded-md border border-border-control bg-surface text-text-primary text-xs focus:border-brand-primary focus:outline-none" 
                                            />
                                            <button 
                                                type="button" 
                                                @click="removeBenefit(idx)" 
                                                class="text-danger hover:underline px-2 py-1 font-semibold cursor-pointer flex items-center justify-center"
                                                title="Hapus manfaat ini"
                                            >
                                                <x-ui.icon name="x" size="xs" />
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <!-- 2. PRICING TAB -->
                        <div x-show="activeTab === 'pricing'" x-cloak class="space-y-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block font-semibold text-text-primary mb-1">Harga normal (Rp) <span class="text-danger">*</span></label>
                                    <input 
                                        type="text" 
                                        name="normal_price" 
                                        x-model="formData.normal_price" 
                                        data-price-input
                                        inputmode="numeric"
                                        @input="formErrors.normal_price = false; if(formWarningMessage.includes('Harga')) formWarningMessage = ''"
                                        placeholder="Contoh: 500.000" 
                                        class="w-full h-9 px-3 rounded-md border bg-surface text-text-primary text-xs font-mono tabular-nums focus:outline-none transition-colors" 
                                        :class="formErrors.normal_price ? 'border-danger ring-1 ring-danger/30 bg-danger-subtle/10' : 'border-border-control focus:border-brand-primary'"
                                    />
                                    <p x-show="formErrors.normal_price" x-cloak class="mt-1 text-xs text-danger font-medium flex items-center gap-1">
                                        <x-ui.icon name="alert-circle" size="xs" class="shrink-0" />
                                        <span>Harga normal treatment wajib diisi (nominal > 0).</span>
                                    </p>
                                </div>
                                <div>
                                    <label class="block font-semibold text-text-primary mb-1">Harga promo (Rp) <span class="font-normal text-text-secondary">(Opsional)</span></label>
                                    <input 
                                        type="text" 
                                        name="promo_price" 
                                        x-model="formData.promo_price" 
                                        data-price-input
                                        inputmode="numeric"
                                        placeholder="Contoh: 399.000" 
                                        class="w-full h-9 px-3 rounded-md border border-border-control bg-surface text-text-primary text-xs font-mono tabular-nums focus:border-brand-primary focus:outline-none" 
                                    />
                                </div>
                            </div>

                            <div class="p-3.5 bg-surface-muted/60 rounded-lg border border-border-subtle space-y-3">
                                <span class="font-semibold text-text-primary block">Periode masa berlaku promo (jika ada):</span>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <x-ui.date-picker 
                                            name="promo_start" 
                                            label="Tanggal mulai promo" 
                                            model="formData.promo_start" 
                                            placeholder="Pilih tgl mulai" 
                                        />
                                    </div>
                                    <div>
                                        <x-ui.date-picker 
                                            name="promo_end" 
                                            label="Tanggal berakhir promo" 
                                            model="formData.promo_end" 
                                            placeholder="Pilih tgl akhir" 
                                        />
                                    </div>
                                </div>
                                <span class="text-xs text-text-secondary block">Jika tanggal dikosongkan namun harga promo diisi, diskon akan berlaku seterusnya sampai dinonaktifkan.</span>
                            </div>
                        </div>

                        <!-- 3. TREATMENT SETTINGS & MEDICAL TAB -->
                        <div x-show="activeTab === 'settings'" x-cloak class="space-y-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block font-semibold text-text-primary mb-1">Durasi tindakan (menit) <span class="text-danger">*</span></label>
                                    <input 
                                        type="number" 
                                        name="duration_minutes" 
                                        x-model="formData.duration_minutes" 
                                        @input="formErrors.duration_minutes = false; if(formWarningMessage.includes('Durasi')) formWarningMessage = ''"
                                        placeholder="60" 
                                        class="w-full h-9 px-3 rounded-md border bg-surface text-text-primary text-xs focus:outline-none transition-colors" 
                                        :class="formErrors.duration_minutes ? 'border-danger ring-1 ring-danger/30 bg-danger-subtle/10' : 'border-border-control focus:border-brand-primary'"
                                    />
                                    <p x-show="formErrors.duration_minutes" x-cloak class="mt-1 text-xs text-danger font-medium flex items-center gap-1">
                                        <x-ui.icon name="alert-circle" size="xs" class="shrink-0" />
                                        <span>Durasi tindakan minimal 5 menit.</span>
                                    </p>
                                </div>
                                <div>
                                    <label class="block font-semibold text-text-primary mb-1">Reward poin member</label>
                                    <div class="w-full h-9 px-3 rounded-md border border-border-default bg-surface-muted flex items-center text-text-secondary text-xs">
                                        <span>Dihitung otomatis sesuai harga &amp; Aturan Poin</span>
                                    </div>
                                    <span class="text-xs text-text-secondary mt-0.5 block">Poin otomatis masuk ke akun loyalitas pasien setelah transaksi lunas.</span>
                                </div>
                            </div>

                            <div class="pt-1">
                                <label class="flex items-start gap-2.5 cursor-pointer select-none">
                                    <input 
                                        type="checkbox" 
                                        name="is_featured" 
                                        value="1" 
                                        x-model="formData.is_featured" 
                                        @change="if (formData.is_featured && !treatmentsMap[editId]?.is_featured && dbFeaturedCount >= maxFeatured) { 
                                            formData.is_featured = false; 
                                            window.dispatchEvent(new CustomEvent('app-alert', { 
                                                detail: { 
                                                    title: 'Batas Maksimal Unggulan Tercapai', 
                                                    message: 'Maksimal hanya ' + maxFeatured + ' treatment yang dapat ditampilkan di Beranda. Silakan nonaktifkan salah satu treatment unggulan lain terlebih dahulu.', 
                                                    variant: 'warning', 
                                                    confirmText: 'Mengerti' 
                                                } 
                                            })); 
                                        }"
                                        class="w-4 h-4 mt-0.5 rounded border-border-control text-brand-primary focus:ring-brand-primary" 
                                    />
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="font-semibold text-text-primary block leading-tight">Featured (tampil di beranda)</span>
                                            <span 
                                                class="text-xs font-mono px-1.5 py-0.2 rounded font-semibold" 
                                                :class="dbFeaturedCount >= maxFeatured ? 'bg-warning-subtle text-warning' : 'bg-surface-muted text-text-secondary'" 
                                                x-text="dbFeaturedCount + '/' + maxFeatured + ' slot'"
                                            ></span>
                                        </div>
                                        <span class="text-xs text-text-secondary block mt-0.5">Tampil pada carousel treatment unggulan beranda</span>
                                    </div>
                                </label>
                                @error('is_featured')
                                    <p class="text-xs text-danger mt-1 font-semibold">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="border-t border-border-default pt-3 space-y-3">
                                <span class="font-semibold text-text-primary block text-xs">Informasi medis &amp; panduan pasien:</span>
                                <div>
                                    <label class="block text-text-secondary text-xs mb-1">Waktu pemulihan (Downtime)</label>
                                    <input 
                                        type="text" 
                                        name="downtime" 
                                        x-model="formData.downtime" 
                                        placeholder="Contoh: Tidak ada (Bisa langsung beraktivitas) / 1-2 hari kemerahan ringan" 
                                        class="w-full h-8 px-3 rounded-md border border-border-control bg-surface text-text-primary text-xs focus:border-brand-primary focus:outline-none" 
                                    />
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-text-secondary text-xs mb-1">Cocok untuk tipe kulit</label>
                                        <input 
                                            type="text" 
                                            name="suitable_for" 
                                            x-model="formData.suitable_for" 
                                            placeholder="Contoh: Kulit kusam, berminyak, bekas jerawat" 
                                            class="w-full h-8 px-3 rounded-md border border-border-control bg-surface text-text-primary text-xs focus:border-brand-primary focus:outline-none" 
                                        />
                                    </div>
                                    <div>
                                        <label class="block text-text-secondary text-xs mb-1">Anjuran frekuensi sesi</label>
                                        <input 
                                            type="text" 
                                            name="frequency" 
                                            x-model="formData.frequency" 
                                            placeholder="Contoh: Dianjurkan setiap 3–4 minggu sekali" 
                                            class="w-full h-8 px-3 rounded-md border border-border-control bg-surface text-text-primary text-xs focus:border-brand-primary focus:outline-none" 
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 4. MEDIA TAB -->
                        <div x-show="activeTab === 'media'" x-cloak class="space-y-4"
                             x-data="{
                                isDragging: false,
                                showCropModal: false,
                                rawImageSrc: null,
                                cropperInstance: null,
                                cropError: '',
                                initCropper() {
                                    this.$nextTick(() => {
                                        const img = document.getElementById('cropperImage');
                                        if (!img) return;
                                        if (this.cropperInstance) { this.cropperInstance.destroy(); this.cropperInstance = null; }
                                        this.cropperInstance = new Cropper(img, {
                                            aspectRatio: 1,
                                            viewMode: 2,
                                            autoCropArea: 0.9,
                                            movable: true,
                                            zoomable: true,
                                            rotatable: true,
                                            scalable: true,
                                            responsive: true,
                                            background: false,
                                        });
                                    });
                                },
                                async applyCrop() {
                                    if (!this.cropperInstance) return;
                                    this.cropError = '';
                                    const canvas = this.cropperInstance.getCroppedCanvas({ width: 800, height: 800, imageSmoothingQuality: 'high' });
                                    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.92));
                                    if (!blob) {
                                        this.cropError = 'Gambar hasil crop tidak dapat diproses. Silakan coba lagi.';
                                        return;
                                    }

                                    const croppedFile = new File([blob], 'treatment-cropped.jpg', { type: 'image/jpeg' });
                                    const dataTransfer = new DataTransfer();
                                    dataTransfer.items.add(croppedFile);
                                    this.$refs.fileInputCrop.files = dataTransfer.files;
                                    imagePreviewUrl = URL.createObjectURL(croppedFile);

                                    if (this.cropperInstance) { this.cropperInstance.destroy(); this.cropperInstance = null; }
                                    this.showCropModal = false;
                                },
                                handleDrop(event) {
                                    this.isDragging = false;
                                    const file = event.dataTransfer?.files?.[0];
                                    if (!file) return;
                                    this.processFile(file);
                                },
                                openFileForCrop(event) {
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
                                        this.cropError = 'File terlalu besar (maks. 20 MB). Pilih file yang lebih kecil.';
                                        return;
                                    }
                                    const reader = new FileReader();
                                    reader.onload = (e) => {
                                        this.rawImageSrc = e.target.result;
                                        this.showCropModal = true;
                                        this.initCropper();
                                    };
                                    reader.readAsDataURL(file);
                                }
                             }"
                        >
                            <!-- Cropper.js CDN loaded lazily -->
                            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.css">
                            <script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.js"></script>

                            <div class="rounded-md border border-border bg-surface-muted p-3 text-xs text-muted flex items-center justify-between">
                                <span class="font-semibold text-text-primary">Panduan Foto Treatment:</span>
                                <span>Rasio 1:1 (800 × 800 px) • Maks. 20 MB (auto kompres &lt;3 MB) • JPG, PNG, WebP</span>
                            </div>

                            <!-- Interactive Drag & Drop zone -->
                            <div>
                                <label class="block font-semibold text-text-primary mb-1 text-xs">Unggah File Foto Perawatan</label>
                                <div
                                    @dragover.prevent="isDragging = true"
                                    @dragleave.prevent="isDragging = false"
                                    @drop.prevent="handleDrop($event)"
                                    :class="isDragging ? 'border-brand-primary bg-brand-primary/5 ring-2 ring-brand-primary/20' : 'border-border bg-surface-muted hover:border-foreground/40'"
                                    class="border-2 border-dashed rounded-lg p-6 text-center transition-all duration-200 relative cursor-pointer group"
                                    @click="$refs.fileInputCrop.click()"
                                >
                                    <input
                                        type="file"
                                        name="image_file"
                                        x-ref="fileInputCrop"
                                        @change="openFileForCrop($event)"
                                        accept="image/jpeg,image/png,image/jpg,image/webp"
                                        class="hidden"
                                    />

                                    <template x-if="imagePreviewUrl">
                                        <div class="space-y-3" @click.stop>
                                            <div class="relative mx-auto w-36 aspect-square rounded-lg overflow-hidden border-2 border-border shadow-none">
                                                <img :src="imagePreviewUrl" alt="Preview Gambar" class="w-full h-full object-cover" decoding="async">
                                            </div>
                                            <div class="flex items-center justify-center gap-2">
                                                <span class="text-xs font-semibold text-text-primary">Foto aktif (1:1)</span>
                                                <button type="button" @click.stop="$refs.fileInputCrop.click()" class="text-xs font-semibold text-brand-primary hover:underline cursor-pointer flex items-center gap-1">
                                                    <x-ui.icon name="crop" size="xs" />
                                                    <span>Ganti / Crop Ulang</span>
                                                </button>
                                            </div>
                                        </div>
                                    </template>

                                    <template x-if="!imagePreviewUrl">
                                        <div>
                                            <div class="w-12 h-12 rounded-lg bg-surface text-brand-primary flex items-center justify-center mx-auto mb-2.5 border border-border shadow-none transition-transform">
                                                <x-ui.icon name="upload" size="md" />
                                            </div>
                                            <p class="text-sm font-semibold text-text-primary">Tarik &amp; lepas foto treatment ke sini, atau <span class="text-brand-primary underline">pilih file</span></p>
                                            <p class="text-xs text-muted mt-1">Format 1:1 Persegi (800 × 800 px). Pop-up crop langsung muncul untuk penyesuaian posisi.</p>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <!-- CROP MODAL OVERLAY (WITH REAL 1:1 VISUAL GUIDE) -->
                            <div
                                x-show="showCropModal"
                                x-cloak
                                class="fixed inset-0 z-[9999] flex items-center justify-center p-4 bg-brand-primary/75"
                                @keydown.escape.window="if(showCropModal) { if(cropperInstance) { cropperInstance.destroy(); cropperInstance = null; } showCropModal = false; }"
                            >
                                <div
                                    class="relative z-10 bg-surface-raised rounded-lg border border-border-default shadow-overlay w-full max-w-2xl overflow-hidden flex flex-col text-text-primary"
                                    style="max-height: 90vh;"
                                >
                                    <div class="flex items-center justify-between px-5 py-3.5 border-b border-border-default flex-shrink-0 bg-surface-raised">
                                        <div>
                                            <h3 class="font-bold text-text-primary text-sm">Sesuaikan Foto Treatment</h3>
                                            <p class="text-xs text-text-secondary">Geser &amp; zoom untuk menyesuaikan area foto (Rasio 1:1 Persegi)</p>
                                        </div>
                                        <button 
                                            type="button" 
                                            @click="if(cropperInstance) { cropperInstance.destroy(); cropperInstance = null; } showCropModal = false;" 
                                            class="h-8 w-8 flex items-center justify-center rounded-md text-text-secondary hover:text-text-primary hover:bg-surface-muted transition-colors cursor-pointer"
                                            title="Tutup dialog"
                                        >
                                            <x-ui.icon name="x" size="sm" />
                                        </button>
                                    </div>

                                    {{-- Real Scale Guide Info Bar --}}
                                    <div class="flex items-center justify-between bg-surface-muted/60 px-5 py-2 border-b border-border-default text-xs text-text-secondary">
                                        <div class="flex items-center gap-1.5 font-medium text-text-primary">
                                            <x-ui.icon name="crop" size="xs" class="text-brand-primary" />
                                            <span>Ukuran Skala Riil: <strong class="text-brand-primary font-mono">1:1 Persegi (800 × 800 px)</strong></span>
                                        </div>
                                        <span class="text-xs text-text-muted">Posisikan area perawatan di titik tengah</span>
                                    </div>

                                    <div x-show="cropError" x-cloak class="px-5 py-2 bg-danger-subtle text-danger border-b border-danger/30 text-xs font-medium" role="alert" x-text="cropError"></div>

                                    <div class="overflow-hidden bg-brand-primary flex-1 min-h-0 flex items-center justify-center" style="max-height: 420px;">
                                        <img id="cropperImage" :src="rawImageSrc" alt="Foto asli" class="block max-w-full" decoding="async">
                                    </div>

                                    <div class="px-5 py-3 border-t border-border-default flex items-center justify-between gap-3 flex-wrap flex-shrink-0 bg-surface-raised">
                                        <div class="flex items-center gap-1.5">
                                            <button type="button" @click="cropperInstance && cropperInstance.rotate(-90)" title="Putar Kiri 90 Derajat" class="px-2.5 py-1.5 rounded-lg border border-border-default bg-surface text-xs font-semibold cursor-pointer text-text-primary hover:bg-surface-muted transition shadow-none">Putar Kiri</button>
                                            <button type="button" @click="cropperInstance && cropperInstance.rotate(90)" title="Putar Kanan 90 Derajat" class="px-2.5 py-1.5 rounded-lg border border-border-default bg-surface text-xs font-semibold cursor-pointer text-text-primary hover:bg-surface-muted transition shadow-none">Putar Kanan</button>
                                            <button type="button" @click="cropperInstance && cropperInstance.reset()" class="px-2.5 py-1.5 rounded-lg border border-border-default bg-surface text-xs font-medium cursor-pointer text-text-primary hover:bg-surface-muted transition shadow-none">Reset</button>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <x-ui.button type="button" @click="if(cropperInstance) { cropperInstance.destroy(); cropperInstance = null; } showCropModal = false;" variant="secondary" size="sm">
                                                Batal
                                            </x-ui.button>
                                            <x-ui.button type="button" @click="applyCrop()" variant="primary" size="sm">
                                                Terapkan &amp; Pilih
                                            </x-ui.button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Bottom Action Controls -->
                    <div x-show="formWarningMessage" x-cloak role="alert" class="px-4 py-2.5 border-t border-warning/30 bg-warning-subtle text-warning text-xs flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <x-ui.icon name="alert-triangle" size="xs" class="shrink-0" />
                            <span class="font-semibold leading-snug" x-text="formWarningMessage"></span>
                        </div>
                        <button type="button" @click="formWarningMessage = ''" class="text-warning hover:opacity-75 px-1 cursor-pointer shrink-0 text-sm leading-none" aria-label="Tutup pesan">&times;</button>
                    </div>

                    <div class="p-4 border-t border-border-default bg-surface-muted/40 flex items-center justify-between gap-2">
                        <x-ui.button type="button" @click="showFormModal = false" variant="secondary" size="sm">
                            Batal
                        </x-ui.button>

                        <div class="flex items-center gap-2">
                            {{-- Step Next Helpers --}}
                            <template x-if="activeTab === 'basic'">
                                <x-ui.button type="button" @click="activeTab = 'pricing'" variant="secondary" size="sm">
                                    <span>Lanjut: Harga &amp; Promo &rarr;</span>
                                </x-ui.button>
                            </template>
                            <template x-if="activeTab === 'pricing'">
                                <x-ui.button type="button" @click="activeTab = 'settings'" variant="secondary" size="sm">
                                    <span>Lanjut: Medis &amp; Poin &rarr;</span>
                                </x-ui.button>
                            </template>
                            <template x-if="activeTab === 'settings'">
                                <x-ui.button type="button" @click="activeTab = 'media'" variant="secondary" size="sm">
                                    <span>Lanjut: Foto &rarr;</span>
                                </x-ui.button>
                            </template>

                            <x-ui.button type="submit" variant="primary" size="sm">
                                <span x-text="formMode === 'create' ? 'Simpan treatment' : 'Perbarui treatment'"></span>
                            </x-ui.button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL KELOLA SELURUH KATEGORI (CATEGORY MANAGER) -->
        <template x-teleport="body">
            <div
                x-show="categoryManagerModal.open"
                x-cloak
                @keydown.escape.window="categoryManagerModal.open = false"
                class="fixed inset-0 z-[100] overflow-y-auto flex items-center justify-center p-4 bg-brand-primary/60"
            >
                <div 
                    @click.stop
                    class="relative bg-surface-raised rounded-lg border border-border-default shadow-overlay max-w-xl w-full overflow-hidden flex flex-col max-h-[90dvh] sm:max-h-[85vh] z-10 text-text-primary"
                >
                    <!-- Manager Header -->
                    <div class="px-5 py-4 border-b border-border-default bg-surface-raised flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-text-primary">Kelola Kategori Treatment</h3>
                            <p class="text-xs text-text-secondary mt-0.5">Tambah, ubah nama, atau hapus kategori perawatan klinik.</p>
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
                                placeholder="Tulis nama kategori baru..." 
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
                                        <span class="text-xs text-text-muted" x-text="(cat.treatments_count || 0) + ' treatment terhubung'"></span>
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
                                            @click.stop="confirmDeleteCategory(cat.id)"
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
                            <p class="text-xs">Belum ada kategori treatment. Tambahkan kategori baru di atas.</p>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="p-3.5 sm:px-5 sm:py-3.5 border-t border-border-default bg-surface-raised flex items-center justify-between text-xs gap-3">
                        <div class="flex items-center gap-1.5 text-xs text-text-muted">
                            <x-ui.icon name="info" size="xs" class="shrink-0 text-brand-secondary" />
                            <span>Menghapus kategori tidak akan menghapus data treatment.</span>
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
        </template>

        <!-- CUSTOM CONFIRMATION MODAL (Arsipkan / Hapus) -->
        <template x-teleport="body">
            <div
                x-show="confirmModal.open"
                x-cloak
                @keydown.escape.window="confirmModal.open = false"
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
                            ::variant="confirmModal.type === 'danger' ? 'danger' : 'warning'"
                            size="sm"
                        >
                            <span x-text="confirmModal.confirmText"></span>
                        </x-ui.button>
                    </div>
                </div>
            </div>
        </template>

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
