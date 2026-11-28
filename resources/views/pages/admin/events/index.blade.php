@extends('layouts.admin')

@section('content')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.js"></script>

<script>
function createDatePicker(name, required = false, placeholder = 'Pilih tanggal & waktu', initialValue = '') {
    const picker = {
        name: name,
        required: required,
        placeholder: placeholder,
        open: false,
        hasError: false,
        errorMessage: '',
        value: '', // Format: 'YYYY-MM-DD HH:mm'
        selectedDate: '', // 'YYYY-MM-DD'
        selectedHour: '10',
        selectedMinute: '00',
        viewYear: new Date().getFullYear(),
        viewMonth: new Date().getMonth(),
        viewMode: 'days', // 'days' | 'months' | 'years'

        get monthsList() {
            return [
                'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
            ];
        },

        get shortMonthsList() {
            return [
                'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
                'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
            ];
        },

        get yearsList() {
            const currentYear = new Date().getFullYear();
            const years = [];
            for (let y = currentYear - 1; y <= currentYear + 5; y++) {
                years.push(y);
            }
            return years;
        },

        get formattedDisplay() {
            if (!this.selectedDate) return '';
            const parts = this.selectedDate.split('-');
            if (parts.length === 3) {
                const y = parts[0];
                const m = this.shortMonthsList[parseInt(parts[1], 10) - 1] || parts[1];
                const d = parseInt(parts[2], 10);
                return `${d} ${m} ${y}, ${this.selectedHour}:${this.selectedMinute} WIB`;
            }
            return `${this.selectedDate} ${this.selectedHour}:${this.selectedMinute}`;
        },

        get days() {
            const year = this.viewYear;
            const month = this.viewMonth;
            const firstDayIndex = new Date(year, month, 1).getDay(); // 0 = Min, 1 = Sen, etc.
            const totalDays = new Date(year, month + 1, 0).getDate();

            const days = [];
            for (let i = 0; i < firstDayIndex; i++) {
                days.push(null);
            }
            for (let d = 1; d <= totalDays; d++) {
                const iso = `${year}-${String(month + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
                const isSelected = this.selectedDate === iso;
                const today = new Date();
                const isToday = today.getFullYear() === year && today.getMonth() === month && today.getDate() === d;
                days.push({
                    day: d,
                    iso: iso,
                    isSelected: isSelected,
                    isToday: isToday
                });
            }
            return days;
        },

        setValue(val) {
            if (!val) {
                this.clear();
                return;
            }
            const s = String(val).trim().replace(' ', 'T');
            const parts = s.split('T');
            if (parts[0]) {
                this.selectedDate = parts[0];
                const dParts = parts[0].split('-');
                if (dParts.length === 3) {
                    this.viewYear = parseInt(dParts[0], 10);
                    this.viewMonth = parseInt(dParts[1], 10) - 1;
                }
            }
            if (parts[1]) {
                const tParts = parts[1].split(':');
                this.selectedHour = String(tParts[0] || '10').padStart(2, '0');
                this.selectedMinute = String(tParts[1] || '00').padStart(2, '0');
            } else {
                this.selectedHour = '10';
                this.selectedMinute = '00';
            }
            this.updateValue();
        },

        updateValue() {
            if (!this.selectedDate) {
                this.value = '';
                return;
            }
            this.value = `${this.selectedDate} ${this.selectedHour}:${this.selectedMinute}`;
            if (this.value) {
                this.hasError = false;
                this.errorMessage = '';
            }
        },

        selectDay(item) {
            if (!item) return;
            this.selectedDate = item.iso;
            this.updateValue();
        },

        selectMonth(mIdx) {
            this.viewMonth = mIdx;
            this.viewMode = 'days';
        },

        selectYear(y) {
            this.viewYear = y;
            this.viewMode = 'days';
        },

        prevMonth() {
            if (this.viewMonth === 0) {
                this.viewMonth = 11;
                this.viewYear--;
            } else {
                this.viewMonth--;
            }
        },

        nextMonth() {
            if (this.viewMonth === 11) {
                this.viewMonth = 0;
                this.viewYear++;
            } else {
                this.viewMonth++;
            }
        },

        setTime(hour, minute) {
            this.selectedHour = String(hour).padStart(2, '0');
            this.selectedMinute = String(minute).padStart(2, '0');
            this.updateValue();
        },

        setToday() {
            const now = new Date();
            this.viewYear = now.getFullYear();
            this.viewMonth = now.getMonth();
            this.selectedDate = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
            this.selectedHour = String(now.getHours()).padStart(2, '0');
            this.selectedMinute = String(Math.floor(now.getMinutes() / 5) * 5).padStart(2, '0');
            this.updateValue();
        },

        clear() {
            this.selectedDate = '';
            this.value = '';
            this.selectedHour = '10';
            this.selectedMinute = '00';
            this.open = false;
            this.hasError = false;
            this.errorMessage = '';
        }
    };

    if (initialValue) {
        picker.setValue(initialValue);
    }

    return picker;
}
</script>

<div x-data="{
    showCreateModal: {{ $errors->any() && !old('_method') ? 'true' : 'false' }},
    showEditModal: {{ $errors->any() && old('_method') === 'PUT' ? 'true' : 'false' }},
    cropModalOpen: false,
    cropTarget: 'create',
    cropperInstance: null,
    cropperReady: false,
    rawImageSrc: '',
    createImagePreview: '',
    editImagePreview: '',
    cropError: '',
    cropSuccessNotice: '',
    formError: '',
    isDragging: { create: false, edit: false },
    
    // Custom Date Pickers
    createStartPicker: createDatePicker('event_start', true, 'Pilih tanggal mulai *', @js(old('event_start', ''))),
    createEndPicker: createDatePicker('event_end', false, 'Pilih tanggal selesai', @js(old('event_end', ''))),
    editStartPicker: createDatePicker('event_start', true, 'Pilih tanggal mulai *', @js(old('_method') === 'PUT' ? old('event_start', '') : '')),
    editEndPicker: createDatePicker('event_end', false, 'Pilih tanggal selesai', @js(old('_method') === 'PUT' ? old('event_end', '') : '')),

    editEvent: {
        id: @js(old('_method') === 'PUT' ? old('id', null) : null),
        title: @js(old('_method') === 'PUT' ? old('title', '') : ''),
        description: @js(old('_method') === 'PUT' ? old('description', '') : ''),
        rules: @js(old('_method') === 'PUT' ? old('rules', '') : ''),
        is_active: @js(old('_method') === 'PUT' ? (bool) old('is_active', true) : true),
        is_featured: @js(old('_method') === 'PUT' ? (bool) old('is_featured', false) : false),
        image_url: ''
    },
    resetEventImage(target) {
        this[`${target}ImagePreview`] = '';
        this.rawImageSrc = '';
        this.cropError = '';
        this.cropSuccessNotice = '';
        const input = document.querySelector(`[data-event-image-input='${target}']`);
        if (input) input.value = '';
    },
    handleFileDrop(event, target) {
        this.isDragging[target] = false;
        const file = event.dataTransfer?.files?.[0];
        if (!file) return;
        this.processEventFile(file, target);
    },
    handleFileInput(event, target) {
        const file = event.target.files?.[0];
        if (!file) return;
        this.processEventFile(file, target);
    },
    async processEventFile(file, target) {
        if (!file) return;
        this.cropError = '';
        this.cropSuccessNotice = '';
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
            this.cropError = 'Pilih file gambar JPG, PNG, atau WebP.';
            return;
        }
        if (file.size > 20 * 1024 * 1024) {
            this.cropError = 'Ukuran file maksimal 20 MB.';
            return;
        }
        this.cropTarget = target;
        this[`${target}ImagePreview`] = URL.createObjectURL(file);

        try {
            this.rawImageSrc = await new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.onload = () => resolve(reader.result);
                reader.onerror = () => reject(new Error('File gambar tidak dapat dibaca.'));
                reader.readAsDataURL(file);
            });
            this.openCropperModal(target);
        } catch (error) {
            this.closeEventCropper();
            this.cropError = error.message || 'Gambar gagal dimuat untuk proses crop.';
        }
    },
    openCropperModal(target) {
        this.cropTarget = target;
        this.cropError = '';
        this.cropperReady = false;
        this.cropModalOpen = true;

        this.$nextTick(async () => {
            await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));
            const image = document.getElementById('eventCropperImage');
            if (!image || typeof Cropper === 'undefined') {
                this.cropError = 'Fitur crop gambar belum tersedia. Muat ulang halaman dan coba lagi.';
                return;
            }
            try {
                await image.decode();
            } catch (_) {}

            if (this.cropperInstance) this.cropperInstance.destroy();
            this.cropperInstance = new Cropper(image, {
                aspectRatio: 16 / 9,
                viewMode: 2,
                autoCropArea: 0.9,
                responsive: true,
                background: false,
                ready: () => {
                    this.cropperReady = true;
                },
            });
        });
    },
    async applyEventCrop() {
        if (!this.cropperInstance || !this.cropperReady) return;
        this.cropError = '';

        try {
            const canvas = this.cropperInstance.getCroppedCanvas({
                width: 1600,
                height: 900,
                imageSmoothingQuality: 'high',
            });
            if (!canvas) throw new Error('Canvas hasil crop tidak tersedia.');

            const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/webp', 0.92));
            if (!blob) throw new Error('Gambar hasil crop tidak dapat diproses.');

            const file = new File([blob], `event-${Date.now()}.webp`, { type: 'image/webp' });
            
            // Prioritaskan input form sesuai target aktif (edit atau create)
            const input = this.cropTarget === 'edit'
                ? (this.$refs.editEventImage || document.querySelector(`[data-event-image-input='edit']`))
                : (this.$refs.createEventImage || document.querySelector(`[data-event-image-input='create']`));

            if (!input) throw new Error('Input gambar tidak ditemukan. Silakan muat ulang halaman.');

            const transfer = new DataTransfer();
            transfer.items.add(file);
            input.files = transfer.files;

            this[`${this.cropTarget}ImagePreview`] = URL.createObjectURL(file);
            if (this.cropTarget === 'create') {
                this.createImageUrl = '';
            } else {
                this.editEvent.image_url = '';
            }
            this.cropSuccessNotice = 'Hasil crop (16:9) berhasil dipasang ke form. Jangan lupa klik tombol perbarui/simpan di bawah untuk menyimpan perubahan.';
            this.closeEventCropper();
        } catch (error) {
            this.cropError = error.message || 'Gambar hasil crop tidak dapat digunakan.';
        }
    },
    closeEventCropper() {
        if (this.cropperInstance) this.cropperInstance.destroy();
        this.cropperInstance = null;
        this.cropperReady = false;
        this.cropModalOpen = false;
    },
    openCreate() {
        this.formError = '';
        this.resetEventImage('create');
        this.cropTarget = 'create';
        this.createStartPicker.clear();
        this.createEndPicker.clear();
        this.showCreateModal = true;
    },
    openEdit(event, image = '') {
        this.formError = '';
        this.resetEventImage('edit');
        this.cropTarget = 'edit';
        this.editEvent = {
            id: event.id,
            title: event.title,
            description: event.description || '',
            rules: event.rules || '',
            is_active: Boolean(event.is_active),
            is_featured: Boolean(event.is_featured),
            image_url: event.image_url || ''
        };
        this.editStartPicker.clear();
        this.editEndPicker.clear();
        this.editStartPicker.setValue(event.event_start);
        this.editEndPicker.setValue(event.event_end);
        this.editImagePreview = image || event.image_url || '';
        this.rawImageSrc = image || event.image_url || '';
        this.showEditModal = true;
    },
    submitCreate(e) {
        let valid = true;
        this.formError = '';
        this.createStartPicker.hasError = false;
        this.createStartPicker.errorMessage = '';
        this.createEndPicker.hasError = false;
        this.createEndPicker.errorMessage = '';

        if (!this.createStartPicker.value) {
            this.createStartPicker.hasError = true;
            this.createStartPicker.errorMessage = 'Tanggal mulai berlaku wajib dipilih.';
            this.createStartPicker.open = true;
            this.formError = 'Tanggal mulai berlaku wajib dipilih sebelum menyimpan promo.';
            valid = false;
        } else if (this.createEndPicker.value) {
            const start = new Date(this.createStartPicker.value.replace(' ', 'T'));
            const end = new Date(this.createEndPicker.value.replace(' ', 'T'));
            if (end < start) {
                this.createEndPicker.hasError = true;
                this.createEndPicker.errorMessage = 'Tanggal berakhir tidak boleh mendahului tanggal mulai.';
                this.createEndPicker.open = true;
                this.formError = 'Tanggal berakhir tidak boleh mendahului tanggal mulai.';
                valid = false;
            }
        }

        if (!valid) {
            e.preventDefault();
            e.stopPropagation();
        }
    },
    submitEdit(e) {
        let valid = true;
        this.formError = '';
        this.editStartPicker.hasError = false;
        this.editStartPicker.errorMessage = '';
        this.editEndPicker.hasError = false;
        this.editEndPicker.errorMessage = '';

        if (!this.editStartPicker.value) {
            this.editStartPicker.hasError = true;
            this.editStartPicker.errorMessage = 'Tanggal mulai berlaku wajib dipilih.';
            this.editStartPicker.open = true;
            this.formError = 'Tanggal mulai berlaku wajib dipilih sebelum memperbarui promo.';
            valid = false;
        } else if (this.editEndPicker.value) {
            const start = new Date(this.editStartPicker.value.replace(' ', 'T'));
            const end = new Date(this.editEndPicker.value.replace(' ', 'T'));
            if (end < start) {
                this.editEndPicker.hasError = true;
                this.editEndPicker.errorMessage = 'Tanggal berakhir tidak boleh mendahului tanggal mulai.';
                this.editEndPicker.open = true;
                this.formError = 'Tanggal berakhir tidak boleh mendahului tanggal mulai.';
                valid = false;
            }
        }

        if (!valid) {
            e.preventDefault();
            e.stopPropagation();
        }
    }
}" class="space-y-6">

    {{-- Page Header --}}
    <x-admin.page-header 
        title="Promo & Pengumuman" 
        subtitle="Kelola campaign penawaran, agenda kegiatan, dan pengumuman resmi klinik."
    >
        <x-slot name="actions">
            <x-ui.button 
                type="button" 
                @click.stop="openCreate()" 
                variant="primary" 
                size="sm"
                iconLeft="plus"
            >
                <span>Buat promo baru</span>
            </x-ui.button>
        </x-slot>
    </x-admin.page-header>

    {{-- KPI Strip (C2 Spec: 4 Kolom Terpadu Garis Rambut) --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 bg-surface-raised border border-border-default rounded-lg overflow-hidden divide-y sm:divide-y-0 sm:divide-x divide-border-default">
        <div class="p-4 sm:p-5">
            <span class="text-xs font-semibold text-muted uppercase tracking-wider block">Total promo</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-text-primary">{{ $stats['total'] }}</span>
                <span class="text-xs text-muted">campaign</span>
            </div>
            <span class="text-xs text-muted mt-1 block">Seluruh data penawaran</span>
        </div>
        <div class="p-4 sm:p-5">
            <span class="text-xs font-semibold text-muted uppercase tracking-wider block">Aktif tayang</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-text-primary">{{ $stats['active'] }}</span>
                <span class="text-xs text-muted">tayang</span>
            </div>
            <span class="text-xs text-muted mt-1 block">Tampil di portal &amp; publik</span>
        </div>
        <div class="p-4 sm:p-5">
            <span class="text-xs font-semibold text-muted uppercase tracking-wider block">Akan datang</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-text-primary">{{ $stats['upcoming'] }}</span>
                <span class="text-xs text-muted">terjadwal</span>
            </div>
            <span class="text-xs text-muted mt-1 block">Periode promo mendatang</span>
        </div>
        <div class="p-4 sm:p-5">
            <span class="text-xs font-semibold text-muted uppercase tracking-wider block">Berakhir</span>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-xl sm:text-2xl font-bold font-mono tabular-nums text-text-primary">{{ $stats['finished'] }}</span>
                <span class="text-xs text-muted">selesai</span>
            </div>
            <span class="text-xs text-muted mt-1 block">Melewati batas periode</span>
        </div>
    </div>

    @if(session('success'))
        <x-ui.alert variant="success" dismissible="true">
            {{ session('success') }}
        </x-ui.alert>
    @endif
    @if(session('error'))
        <x-ui.alert variant="danger" dismissible="true">
            {{ session('error') }}
        </x-ui.alert>
    @endif
    @if($errors->any())
        <x-ui.alert variant="danger" dismissible="true">
            <div class="font-bold mb-1">Gagal menyimpan promo:</div>
            <ul class="list-disc list-inside space-y-0.5 text-xs">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    {{-- Filters & Search --}}
    <div class="bg-surface-raised border border-border-default rounded-lg p-3.5 sm:p-4 flex flex-col md:flex-row md:items-center justify-between gap-3 sm:gap-4">
        <form class="flex-1 flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 sm:gap-3" method="GET">
            <div class="relative w-full sm:w-80">
                <x-ui.icon name="search" size="xs" class="pointer-events-none absolute left-3 top-3.5 text-muted" />
                <input 
                    type="search" 
                    name="search" 
                    value="{{ $search }}" 
                    placeholder="Cari promo..." 
                    class="w-full min-h-[40px] rounded-md border border-border bg-surface-raised py-2 pl-9 pr-4 text-base sm:text-xs text-text-primary placeholder:text-muted focus:border-foreground focus:outline-none"
                >
            </div>
            <div class="flex w-full gap-1.5 overflow-x-auto sm:w-auto pb-1 sm:pb-0">
                @foreach (['all' => 'Semua', 'active' => 'Aktif', 'upcoming' => 'Akan datang', 'finished' => 'Berakhir', 'archived' => 'Arsip'] as $value => $label)
                    <a 
                        href="{{ route('admin.events.index', ['status' => $value, 'search' => $search]) }}" 
                        class="whitespace-nowrap rounded-md px-3 py-1.5 min-h-[36px] flex items-center justify-center text-xs font-semibold transition-colors touch-manipulation {{ $status === $value ? 'bg-foreground text-text-inverse' : 'bg-surface-muted text-text-primary hover:bg-surface border border-border' }}"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </form>
    </div>

    <x-admin.data-table title="Daftar promo & penawaran" :total="count($events)" standalone seamless defaultSort="newest" tableClass="block md:table w-full">
        <x-slot name="headerActions">
            <span class="text-xs text-muted">Promo aktif tampil di Jelajah dan Beranda pasien.</span>
        </x-slot>
        <thead class="hidden md:table-header-group">
            <tr class="border-b border-border bg-surface-muted text-xs font-semibold text-muted">
                <th class="px-4 py-3">Promo</th>
                <th class="px-4 py-3">Periode</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Publikasi</th>
                <th class="px-4 py-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border-subtle font-medium block md:table-row-group">
            @forelse($events as $event)
                <tr class="block md:table-row p-3.5 sm:p-4 md:p-0 hover:bg-surface-muted/50 transition-colors border-b border-border md:border-b-0 space-y-1.5 md:space-y-0">
                    <td class="block md:table-cell py-1 md:py-3.5 px-0 md:px-4">
                        <div class="flex items-center gap-3">
                            <div class="h-12 w-20 shrink-0 overflow-hidden rounded-lg border border-border bg-surface-muted">
                                <img src="{{ $event->image ?: asset('images/placeholder/promo.jpg') }}" onerror="this.onerror=null;this.src='{{ asset('images/placeholder/promo.jpg') }}'" alt="{{ $event->title }}" class="h-full w-full object-cover" loading="lazy" decoding="async">
                            </div>
                            <div class="min-w-0">
                                <span class="block font-bold leading-snug text-text-primary text-sm md:text-xs">{{ $event->title }}</span>
                                <div class="mt-1 flex flex-wrap gap-1">
                                    @if($event->is_featured)
                                        <span class="rounded-sm bg-warning-subtle border border-warning/30 px-2 py-0.5 text-xs font-bold text-warning">Beranda</span>
                                    @endif
                                    @if($event->is_archived)
                                        <span class="rounded-sm bg-surface-muted border border-border px-2 py-0.5 text-xs font-bold text-muted">Arsip</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </td>
                    <td class="inline-block md:table-cell py-0.5 md:py-3.5 px-0 md:px-4 whitespace-nowrap text-xs mr-3 md:mr-0">
                        <span class="font-semibold text-text-primary">{{ $event->event_start->translatedFormat('d M Y') }}</span>
                        @if($event->event_end)
                            <span class="text-muted"> s.d. </span>
                            <span class="font-semibold text-text-primary">{{ $event->event_end->translatedFormat('d M Y') }}</span>
                        @else
                            <span class="block text-xs text-brand-primary font-medium">Periode terbatas</span>
                        @endif
                    </td>
                    <td class="inline-block md:table-cell py-0.5 md:py-3.5 px-0 md:px-4 text-xs mr-3 md:mr-0">
                        @if($event->is_archived)
                            <span class="inline-flex rounded-sm bg-surface-muted border border-border px-2.5 py-0.5 text-xs font-semibold text-muted">Diarsipkan</span>
                        @elseif(! $event->is_active)
                            <span class="inline-flex rounded-sm bg-danger-subtle border border-danger/30 px-2.5 py-0.5 text-xs font-semibold text-danger">Nonaktif</span>
                        @elseif($event->isFinished())
                            <span class="inline-flex rounded-sm bg-surface-muted border border-border px-2.5 py-0.5 text-xs font-semibold text-muted">Berakhir</span>
                        @elseif($event->isUpcoming())
                            <span class="inline-flex rounded-sm bg-surface-muted border border-border-subtle px-2.5 py-0.5 text-xs font-semibold text-text-primary">Akan datang</span>
                        @else
                            <span class="inline-flex items-center gap-1.5 rounded-sm bg-success-subtle border border-success/30 px-2.5 py-0.5 text-xs font-bold text-success">
                                <span class="h-1.5 w-1.5 rounded-full bg-success"></span>Promo aktif
                            </span>
                        @endif
                    </td>
                    <td class="inline-block md:table-cell py-0.5 md:py-3.5 px-0 md:px-4 text-xs mr-3 md:mr-0">
                        @if($event->is_archived)
                            <span class="inline-flex rounded-sm bg-surface-muted border border-border px-2.5 py-0.5 text-xs font-semibold text-muted">Arsip</span>
                        @else
                            <form method="POST" action="{{ route('admin.events.toggle', $event) }}">
                                @csrf 
                                @method('PATCH')
                                <button type="submit" class="min-h-[36px] md:min-h-0 md:h-7 rounded-md border px-2.5 py-0.5 text-xs font-semibold cursor-pointer transition-colors touch-manipulation {{ $event->is_active ? 'bg-success-subtle border-success/30 text-success hover:bg-success-subtle/80' : 'bg-surface-muted border-border text-muted hover:bg-surface-raised hover:text-text-primary' }}">
                                    {{ $event->is_active ? 'Online' : 'Draft' }}
                                </button>
                            </form>
                        @endif
                    </td>
                    <td class="block md:table-cell py-1.5 md:py-3.5 px-0 md:px-4 text-left md:text-right whitespace-nowrap pt-2 md:pt-3.5 border-t border-border/40 md:border-t-0">
                        <div class="flex items-center md:justify-end gap-1.5 text-xs flex-wrap md:flex-nowrap">
                            <x-ui.table-action type="edit" @click.stop="openEdit({{ json_encode($event) }}, {{ json_encode($event->image) }})" />
                            <x-ui.table-action
                                type="view"
                                href="{{ route('events.show', $event) }}"
                                target="_blank"
                                rel="noopener"
                                title="Lihat pratinjau promo"
                            />
                            <form method="POST" action="{{ route('admin.events.toggle-featured', $event) }}">
                                @csrf 
                                @method('PATCH')
                                <button type="submit" title="{{ $event->is_featured ? 'Hapus dari beranda' : 'Tampilkan di beranda' }}" class="inline-flex min-h-[40px] min-w-[40px] md:min-h-0 md:min-w-0 h-10 w-10 md:h-7 md:w-7 items-center justify-center rounded-md border text-xs font-semibold shadow-none transition-all duration-150 ease-out cursor-pointer touch-manipulation {{ $event->is_featured ? 'border-warning/30 bg-warning-subtle text-warning hover:bg-warning-subtle/80' : 'border-border bg-surface-raised text-muted hover:border-warning/50 hover:bg-warning-subtle/80 hover:text-warning' }}">
                                    <x-ui.icon name="star" size="xs" :solid="$event->is_featured" />
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.events.toggle-archive', $event) }}">
                                @csrf 
                                @method('PATCH')
                                <x-ui.table-action :type="$event->is_archived ? 'restore' : 'archive'" typeAttr="submit" />
                            </form>
                            <form method="POST" action="{{ route('admin.events.destroy', $event) }}" onsubmit="return confirm('Hapus promo ini?')">
                                @csrf 
                                @method('DELETE')
                                <x-ui.table-action type="delete" typeAttr="submit" />
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr class="block md:table-row">
                    <td colspan="6" class="block md:table-cell">
                        <x-ui.empty-state 
                            icon="sparkles" 
                            title="Belum ada promo" 
                            description="Buat campaign promo pertama untuk ditampilkan ke pasien." 
                            actionText="Buat promo baru" 
                            actionClick="openCreate()" 
                        />
                    </td>
                </tr>
            @endforelse
        </tbody>
    </x-admin.data-table>

    {{-- MODAL BUAT EVENT BARU --}}
    <div 
        x-show="showCreateModal" 
        x-cloak 
        @click.self="showCreateModal = false"
        class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-brand-primary/40 p-0 sm:p-4 " 
        @keydown.escape.window="if (!cropModalOpen) showCreateModal = false"
    >
        <div 
            class="max-h-[90dvh] w-full max-w-lg overflow-y-auto rounded-t-lg sm:rounded-lg bg-surface-raised p-4 sm:p-6 shadow-overlay border border-border-default pb-16 sm:pb-6 text-text-primary"
        >
            <div class="mb-4 flex items-center justify-between border-b border-border-default pb-3">
                <div>
                    <h3 class="font-bold text-text-primary text-sm">Buat promo baru</h3>
                    <p class="text-xs text-text-secondary mt-0.5">Tambahkan campaign penawaran promo dan diskon baru.</p>
                </div>
                <button type="button" @click="showCreateModal = false" class="p-1.5 rounded-lg text-text-secondary hover:bg-surface-muted transition-colors cursor-pointer" aria-label="Tutup modal">
                    <x-ui.icon name="x" size="xs" />
                </button>
            </div>

            <form action="{{ route('admin.events.store') }}" method="POST" enctype="multipart/form-data" @submit="submitCreate($event)" class="space-y-4 text-xs">
                @csrf

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Nama promo *</label>
                    <input 
                        type="text" 
                        name="title" 
                        value="{{ old('title') }}"
                        required 
                        placeholder="Contoh: Glowing Ramadan Special Offer" 
                        class="w-full min-h-[40px] rounded-lg border border-border-control bg-surface p-2.5 text-base sm:text-xs text-text-primary placeholder:text-text-muted focus:outline-none focus:border-brand-primary" 
                    />
                </div>

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Deskripsi promo</label>
                    <textarea 
                        name="description" 
                        rows="3" 
                        placeholder="Tuliskan ringkasan promo atau penawaran yang diberikan..." 
                        class="w-full rounded-lg border border-border-control bg-surface p-2.5 text-base sm:text-xs text-text-primary placeholder:text-text-muted focus:outline-none focus:border-brand-primary leading-relaxed"
                    >{{ old('description') }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Syarat & ketentuan promo</label>
                    <textarea
                        name="rules"
                        rows="4"
                        placeholder="Tulis satu syarat/ketentuan per baris, contoh:&#10;Berlaku untuk pasien baru dan lama.&#10;Wajib melakukan reservasi H-1 sebelum kedatangan.&#10;Tidak dapat digabungkan dengan promo lain."
                        class="w-full rounded-lg border border-border-control bg-surface p-2.5 text-base sm:text-xs leading-relaxed text-text-primary placeholder:text-text-muted focus:border-brand-primary focus:outline-none"
                    >{{ old('rules') }}</textarea>
                    <p class="mt-1 text-xs text-text-secondary">Satu baris akan ditampilkan sebagai satu poin syarat & ketentuan di halaman promo.</p>
                </div>

                {{-- Custom Styled Date & Time Pickers --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @include('pages.admin.events.partials.datetime-picker', [
                        'picker' => 'createStartPicker',
                        'label' => 'Mulai berlaku',
                        'required' => true,
                        'placeholder' => 'Pilih tanggal mulai *'
                    ])
                    @include('pages.admin.events.partials.datetime-picker', [
                        'picker' => 'createEndPicker',
                        'label' => 'Berakhir (opsional)',
                        'required' => false,
                        'placeholder' => 'Pilih tanggal selesai',
                        'align' => 'right'
                    ])
                </div>

                {{-- VISUAL EVENT INPUT (PROMO STYLE WITH CROPPER) --}}
                <div class="rounded-lg border border-border bg-surface-muted/60 p-3.5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <label class="block text-xs font-bold text-text-primary">Visual banner promo</label>
                            <p class="mt-0.5 text-xs text-muted">Gunakan banner landscape agar tampil optimal di Jelajah dan Beranda.</p>
                        </div>
                        <span class="rounded-sm bg-surface-muted px-2.5 py-1 text-xs font-bold text-brand-primary shrink-0">16:9 · 1600 × 900 px</span>
                    </div>

                    <!-- Panduan Spesifikasi Upload -->
                    <div class="mt-2.5 flex flex-wrap items-center gap-1.5 text-xs text-text-primary">
                        <span class="inline-flex items-center gap-1 font-medium bg-surface px-2 py-0.5 rounded-md border border-border shadow-none">
                            <span class="w-1.5 h-1.5 rounded-full bg-success"></span>
                            Rasio: <strong class="text-text-primary">16:9 Landscape</strong> (1600 × 900 px)
                        </span>
                        <span class="inline-flex items-center gap-1 font-medium bg-surface px-2 py-0.5 rounded-md border border-border shadow-none">
                            <span class="w-1.5 h-1.5 rounded-full bg-brand-secondary"></span>
                            Maks. <strong class="text-text-primary">20 MB</strong>
                        </span>
                        <span class="inline-flex items-center gap-1 font-medium bg-surface px-2 py-0.5 rounded-md border border-border shadow-none">
                            <span class="w-1.5 h-1.5 rounded-full bg-brand-accent"></span>
                            <strong class="text-text-primary">JPG, PNG, WebP</strong>
                        </span>
                        <span class="inline-flex items-center gap-1.5 font-medium bg-warning-subtle text-warning px-2 py-0.5 rounded-md border border-warning/30">
                            <x-ui.icon name="crop" size="xs" class="text-warning" />
                            <span>Otomatis crop 16:9</span>
                        </span>
                    </div>

                    <div class="mt-3 grid items-center gap-4 sm:grid-cols-3">
                        <div class="sm:col-span-2">
                            {{-- Hidden File Input --}}
                            <input 
                                x-ref="createEventImage" 
                                data-event-image-input="create" 
                                type="file" 
                                name="image" 
                                accept="image/jpeg,image/png,image/webp" 
                                @change="handleFileInput($event, 'create')" 
                                class="sr-only"
                            >

                            {{-- Interactive Drag & Drop Zone --}}
                            <div 
                                @dragover.prevent="isDragging.create = true"
                                @dragleave.prevent="isDragging.create = false"
                                @drop.prevent="handleFileDrop($event, 'create')"
                                @click="$refs.createEventImage.click()"
                                :class="isDragging.create ? 'border-brand-primary bg-brand-primary/5 ring-2 ring-brand-primary/20' : 'border-border hover:border-brand-primary/60 bg-surface hover:bg-surface-muted/50'"
                                class="relative flex flex-col items-center justify-center rounded-lg border-2 border-dashed p-4 text-center cursor-pointer transition-all duration-200 group"
                            >
                                <div class="h-10 w-10 rounded-full bg-brand-primary/10 text-brand-primary flex items-center justify-center mb-2 transition-transform">
                                    <x-ui.icon name="upload-cloud" size="sm" />
                                </div>
                                <p class="text-xs font-semibold text-text-primary">
                                    <span class="text-brand-primary underline decoration-brand-primary/40 underline-offset-2">Klik untuk pilih banner</span> atau tarik gambar ke sini
                                </p>
                                <p class="text-xs text-text-secondary mt-1">
                                    JPG, PNG, WebP (Maks. 20MB). Pop-up crop 16:9 langsung terbuka otomatis.
                                </p>
                            </div>
                        </div>

                        {{-- Live Preview Box & Recrop --}}
                        <div class="flex flex-col items-center justify-center">
                            <span class="mb-1.5 block text-xs font-semibold text-text-secondary">Pratinjau (16:9)</span>
                            <div class="relative aspect-video w-full overflow-hidden rounded-lg border-2 border-dashed border-border bg-surface shadow-none flex items-center justify-center">
                                <template x-if="createImagePreview">
                                    <img :src="createImagePreview" alt="Pratinjau banner promo" class="h-full w-full object-cover" decoding="async">
                                </template>
                                <template x-if="!createImagePreview">
                                    <div class="flex flex-col items-center justify-center text-center p-2 text-text-muted">
                                        <x-ui.icon name="image" size="xs" class="mb-1" />
                                        <span class="text-xs">Belum ada banner</span>
                                    </div>
                                </template>
                            </div>
                            <button 
                                type="button" 
                                x-show="rawImageSrc" 
                                @click="openCropperModal('create')" 
                                class="mt-1.5 text-xs font-semibold text-brand-primary hover:text-brand-primary-hover underline cursor-pointer min-h-[36px] flex items-center justify-center touch-manipulation gap-1"
                            >
                                <x-ui.icon name="crop" size="xs" />
                                <span>Crop Ulang (16:9)</span>
                            </button>
                        </div>
                    </div>

                    <div x-show="cropSuccessNotice && cropTarget === 'create'" x-cloak class="mt-3 p-2.5 rounded-lg bg-success-subtle border border-success/30 text-success text-xs flex items-center gap-2">
                        <x-ui.icon name="check" size="xs" class="text-success shrink-0" />
                        <span x-text="cropSuccessNotice"></span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-4 pt-1">
                    <label class="flex items-center gap-2 cursor-pointer font-medium text-text-primary min-h-[40px] touch-manipulation">
                        <input type="checkbox" name="is_active" value="1" checked class="rounded border-border text-text-primary focus:ring-focus w-4 h-4">
                        <span>Aktif (dapat dilihat pasien)</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer font-medium text-text-primary min-h-[40px] touch-manipulation">
                        <input type="checkbox" name="is_featured" value="1" class="rounded border-border text-text-primary focus:ring-focus w-4 h-4">
                        <span>Tampilkan di slider beranda</span>
                    </label>
                </div>

                @if($errors->any() && !old('_method'))
                    <div role="alert" class="p-3 rounded-lg bg-danger-subtle border border-danger/30 text-danger text-xs">
                        <p class="font-bold mb-1">Gagal menyimpan promo:</p>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div x-show="formError" x-cloak role="alert" class="p-3 rounded-lg bg-danger-subtle border border-danger/30 text-danger text-xs font-medium flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <x-ui.icon name="alert-circle" size="xs" class="shrink-0" />
                        <span x-text="formError"></span>
                    </div>
                    <button type="button" @click="formError = ''" class="text-danger/70 hover:text-danger text-base leading-none cursor-pointer px-1" aria-label="Tutup pesan">&times;</button>
                </div>

                <div class="flex flex-col-reverse sm:flex-row justify-end gap-2.5 pt-4 border-t border-border">
                    <button 
                        type="button" 
                        @click="showCreateModal = false" 
                        class="w-full sm:w-auto min-h-[44px] sm:min-h-0 px-4 py-2 rounded-lg text-xs font-semibold text-text-primary hover:bg-surface-muted transition-colors cursor-pointer touch-manipulation flex items-center justify-center"
                    >
                        Batal
                    </button>
                    <button 
                        type="submit" 
                        class="w-full sm:w-auto min-h-[44px] sm:min-h-0 px-4 py-2 rounded-lg text-xs font-semibold bg-brand-primary text-white hover:bg-brand-primary transition-colors shadow-none cursor-pointer touch-manipulation flex items-center justify-center"
                    >
                        Simpan promo
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL EDIT EVENT --}}
    <div 
        x-show="showEditModal" 
        x-cloak 
        @click.self="showEditModal = false"
        class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-brand-primary/40 p-0 sm:p-4 " 
        @keydown.escape.window="if (!cropModalOpen) showEditModal = false"
    >
        <div 
            class="max-h-[90dvh] w-full max-w-lg overflow-y-auto rounded-t-lg sm:rounded-lg bg-surface-raised p-4 sm:p-6 shadow-overlay border border-border-default pb-16 sm:pb-6 text-text-primary"
        >
            <div class="mb-4 flex items-center justify-between border-b border-border-default pb-3">
                <div>
                    <h3 class="font-bold text-text-primary text-sm">Edit promo</h3>
                    <p class="text-xs text-text-secondary mt-0.5">Perbarui informasi, periode penawaran, dan materi promo.</p>
                </div>
                <button type="button" @click="showEditModal = false" class="p-1.5 rounded-lg text-text-secondary hover:bg-surface-muted transition-colors cursor-pointer" aria-label="Tutup modal">
                    <x-ui.icon name="x" size="xs" />
                </button>
            </div>

            <form 
                :action="'{{ url('/admin/events') }}/' + editEvent.id" 
                method="POST" 
                enctype="multipart/form-data" 
                @submit="submitEdit($event)"
                class="space-y-4 text-xs"
            >
                @csrf
                @method('PUT')
                <input type="hidden" name="id" :value="editEvent.id">

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Nama promo *</label>
                    <input 
                        type="text" 
                        name="title" 
                        x-model="editEvent.title" 
                        required 
                        placeholder="Contoh: Glowing Ramadan Special Offer" 
                        class="w-full min-h-[40px] rounded-lg border border-border-control bg-surface p-2.5 text-base sm:text-xs text-text-primary placeholder:text-text-muted focus:outline-none focus:border-brand-primary" 
                    />
                </div>

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Deskripsi promo</label>
                    <textarea 
                        name="description" 
                        rows="3" 
                        x-model="editEvent.description" 
                        placeholder="Tuliskan ringkasan promo atau penawaran yang diberikan..." 
                        class="w-full rounded-lg border border-border-control bg-surface p-2.5 text-base sm:text-xs text-text-primary placeholder:text-text-muted focus:outline-none focus:border-brand-primary leading-relaxed"
                    ></textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-text-primary mb-1">Syarat & ketentuan promo</label>
                    <textarea
                        name="rules"
                        rows="4"
                        x-model="editEvent.rules"
                        placeholder="Tulis satu syarat/ketentuan per baris, contoh:&#10;Berlaku untuk pasien baru dan lama.&#10;Wajib melakukan reservasi H-1 sebelum kedatangan.&#10;Tidak dapat digabungkan dengan promo lain."
                        class="w-full rounded-lg border border-border-control bg-surface p-2.5 text-base sm:text-xs leading-relaxed text-text-primary placeholder:text-text-muted focus:border-brand-primary focus:outline-none"
                    ></textarea>
                    <p class="mt-1 text-xs text-text-secondary">Satu baris akan ditampilkan sebagai satu poin syarat & ketentuan di halaman promo.</p>
                </div>

                {{-- Custom Styled Date & Time Pickers for Edit --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @include('pages.admin.events.partials.datetime-picker', [
                        'picker' => 'editStartPicker',
                        'label' => 'Mulai berlaku',
                        'required' => true,
                        'placeholder' => 'Pilih tanggal mulai *'
                    ])
                    @include('pages.admin.events.partials.datetime-picker', [
                        'picker' => 'editEndPicker',
                        'label' => 'Berakhir (opsional)',
                        'required' => false,
                        'placeholder' => 'Pilih tanggal selesai',
                        'align' => 'right'
                    ])
                </div>

                {{-- VISUAL PROMO INPUT (PROMO STYLE WITH CROPPER) --}}
                <div class="rounded-lg border border-border bg-surface-muted/60 p-3.5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <label class="block text-xs font-bold text-text-primary">Visual banner promo</label>
                            <p class="mt-0.5 text-xs text-muted">Crop ulang untuk mengganti banner promo.</p>
                        </div>
                        <span class="rounded-sm bg-surface-muted px-2.5 py-1 text-xs font-bold text-brand-primary shrink-0">16:9 · 1600 × 900 px</span>
                    </div>

                    <!-- Panduan Spesifikasi Upload -->
                    <div class="mt-2.5 flex flex-wrap items-center gap-1.5 text-xs text-text-primary">
                        <span class="inline-flex items-center gap-1 font-medium bg-surface px-2 py-0.5 rounded-md border border-border shadow-none">
                            <span class="w-1.5 h-1.5 rounded-full bg-success"></span>
                            Rasio: <strong class="text-text-primary">16:9 Landscape</strong> (1600 × 900 px)
                        </span>
                        <span class="inline-flex items-center gap-1 font-medium bg-surface px-2 py-0.5 rounded-md border border-border shadow-none">
                            <span class="w-1.5 h-1.5 rounded-full bg-brand-secondary"></span>
                            Maks. <strong class="text-text-primary">20 MB</strong>
                        </span>
                        <span class="inline-flex items-center gap-1 font-medium bg-surface px-2 py-0.5 rounded-md border border-border shadow-none">
                            <span class="w-1.5 h-1.5 rounded-full bg-brand-accent"></span>
                            <strong class="text-text-primary">JPG, PNG, WebP</strong>
                        </span>
                        <span class="inline-flex items-center gap-1.5 font-medium bg-warning-subtle text-warning px-2 py-0.5 rounded-md border border-warning/30">
                            <x-ui.icon name="crop" size="xs" class="text-warning" />
                            <span>Otomatis crop 16:9</span>
                        </span>
                    </div>

                    <div class="mt-3 grid items-center gap-4 sm:grid-cols-3">
                        <div class="sm:col-span-2">
                            {{-- Hidden File Input --}}
                            <input 
                                x-ref="editEventImage" 
                                data-event-image-input="edit" 
                                type="file" 
                                name="image" 
                                accept="image/jpeg,image/png,image/webp" 
                                @change="handleFileInput($event, 'edit')" 
                                class="sr-only"
                            >

                            {{-- Interactive Drag & Drop Zone --}}
                            <div 
                                @dragover.prevent="isDragging.edit = true"
                                @dragleave.prevent="isDragging.edit = false"
                                @drop.prevent="handleFileDrop($event, 'edit')"
                                @click="$refs.editEventImage.click()"
                                :class="isDragging.edit ? 'border-brand-primary bg-brand-primary/5 ring-2 ring-brand-primary/20' : 'border-border hover:border-brand-primary/60 bg-surface hover:bg-surface-muted/50'"
                                class="relative flex flex-col items-center justify-center rounded-lg border-2 border-dashed p-4 text-center cursor-pointer transition-all duration-200 group"
                            >
                                <div class="h-10 w-10 rounded-full bg-brand-primary/10 text-brand-primary flex items-center justify-center mb-2 transition-transform">
                                    <x-ui.icon name="upload-cloud" size="sm" />
                                </div>
                                <p class="text-xs font-semibold text-text-primary">
                                    <span class="text-brand-primary underline decoration-brand-primary/40 underline-offset-2">Klik untuk ganti banner</span> atau tarik gambar baru ke sini
                                </p>
                                <p class="text-xs text-text-secondary mt-1">
                                    JPG, PNG, WebP (Maks. 20MB). Pop-up crop 16:9 langsung terbuka otomatis.
                                </p>
                            </div>
                        </div>

                        {{-- Live Preview Box & Recrop --}}
                        <div class="flex flex-col items-center justify-center">
                            <span class="mb-1.5 block text-xs font-semibold text-text-secondary">Pratinjau (16:9)</span>
                            <div class="relative aspect-video w-full overflow-hidden rounded-lg border-2 border-dashed border-border bg-surface shadow-none flex items-center justify-center">
                                <template x-if="editImagePreview">
                                    <img :src="editImagePreview" alt="Pratinjau banner promo" class="h-full w-full object-cover" decoding="async">
                                </template>
                                <template x-if="!editImagePreview">
                                    <div class="flex flex-col items-center justify-center text-center p-2 text-text-muted">
                                        <x-ui.icon name="image" size="xs" class="mb-1" />
                                        <span class="text-xs">Belum ada banner</span>
                                    </div>
                                </template>
                            </div>
                            <button 
                                type="button" 
                                x-show="rawImageSrc" 
                                @click="openCropperModal('edit')" 
                                class="mt-1.5 text-xs font-semibold text-brand-primary hover:text-brand-primary-hover underline cursor-pointer min-h-[36px] flex items-center justify-center touch-manipulation gap-1"
                            >
                                <x-ui.icon name="crop" size="xs" />
                                <span>Crop Ulang (16:9)</span>
                            </button>
                        </div>
                    </div>

                    <div x-show="cropSuccessNotice && cropTarget === 'edit'" x-cloak class="mt-3 p-2.5 rounded-lg bg-success-subtle border border-success/30 text-success text-xs flex items-center gap-2">
                        <x-ui.icon name="check" size="xs" class="text-success shrink-0" />
                        <span x-text="cropSuccessNotice"></span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-4 pt-1">
                    <label class="flex items-center gap-2 cursor-pointer font-medium text-text-primary min-h-[40px] touch-manipulation">
                        <input type="checkbox" name="is_active" value="1" x-model="editEvent.is_active" class="rounded border-border text-text-primary focus:ring-focus w-4 h-4">
                        <span>Aktif (dapat dilihat pasien)</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer font-medium text-text-primary min-h-[40px] touch-manipulation">
                        <input type="checkbox" name="is_featured" value="1" x-model="editEvent.is_featured" class="rounded border-border text-text-primary focus:ring-focus w-4 h-4">
                        <span>Tampilkan di slider beranda</span>
                    </label>
                </div>

                @if($errors->any() && old('_method') === 'PUT')
                    <div role="alert" class="p-3 rounded-lg bg-danger-subtle border border-danger/30 text-danger text-xs">
                        <p class="font-bold mb-1">Gagal memperbarui promo:</p>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div x-show="formError" x-cloak role="alert" class="p-3 rounded-lg bg-danger-subtle border border-danger/30 text-danger text-xs font-medium flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <x-ui.icon name="alert-circle" size="xs" class="shrink-0" />
                        <span x-text="formError"></span>
                    </div>
                    <button type="button" @click="formError = ''" class="text-danger/70 hover:text-danger text-base leading-none cursor-pointer px-1" aria-label="Tutup pesan">&times;</button>
                </div>

                <div class="flex flex-col-reverse sm:flex-row justify-end gap-2.5 pt-4 border-t border-border">
                    <button 
                        type="button" 
                        @click="showEditModal = false" 
                        class="w-full sm:w-auto min-h-[44px] sm:min-h-0 px-4 py-2 rounded-lg text-xs font-semibold text-text-primary hover:bg-surface-muted transition-colors cursor-pointer touch-manipulation flex items-center justify-center"
                    >
                        Batal
                    </button>
                    <button 
                        type="submit" 
                        class="w-full sm:w-auto min-h-[44px] sm:min-h-0 px-4 py-2 rounded-lg text-xs font-semibold bg-brand-primary text-white hover:bg-brand-primary transition-colors shadow-none cursor-pointer touch-manipulation flex items-center justify-center"
                    >
                        Perbarui promo
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- MODAL CROP GAMBAR EVENT (WITH REAL 16:9 VISUAL GUIDE & CONTROLS) --}}
    <div 
        x-show="cropModalOpen" 
        x-cloak 
        @click.self="closeEventCropper()"
        x-transition 
        class="fixed inset-0 z-[140] flex items-center justify-center bg-brand-primary/75 p-4" 
    >
        <div 
            class="w-full max-w-2xl overflow-hidden rounded-lg border border-border-default bg-surface-raised shadow-overlay space-y-0 text-text-primary" 
        >
            <div class="flex items-start justify-between gap-4 border-b border-border-default px-5 py-4">
                <div>
                    <h3 class="font-sans text-lg font-bold text-text-primary">Atur Crop Banner Promo (16:9)</h3>
                    <p class="mt-0.5 text-xs text-text-secondary">Sesuaikan posisi gambar dengan rasio 16:9 landscape agar tampil proporsional di seluruh perangkat.</p>
                </div>
                <button 
                    type="button" 
                    @click="closeEventCropper()" 
                    class="p-1.5 rounded-lg text-text-secondary hover:bg-surface-muted transition cursor-pointer" 
                    aria-label="Tutup"
                >
                    <x-ui.icon name="x" size="xs" />
                </button>
            </div>

            {{-- Real Scale Guide Info Bar --}}
            <div class="flex items-center justify-between bg-surface-muted/60 px-5 py-2.5 border-b border-border-subtle text-xs text-text-secondary">
                <div class="flex items-center gap-1.5 font-medium text-text-primary">
                    <x-ui.icon name="crop" size="xs" class="text-brand-primary" />
                    <span>Skala Riil: <strong class="text-brand-primary font-mono">16:9 Widescreen (1600 × 900 px)</strong></span>
                </div>
                <span class="text-xs text-text-muted">Safe zone tengah bebas potongan</span>
            </div>

            <div x-show="cropError" x-cloak class="px-5 py-2.5 bg-danger-subtle text-danger border-b border-danger/30 text-xs font-medium" role="alert" x-text="cropError"></div>
            
            <div class="bg-brand-primary p-4 sm:p-5">
                <div class="mx-auto max-h-[50vh] max-w-full overflow-hidden rounded-lg bg-brand-primary">
                    <img id="eventCropperImage" :src="rawImageSrc" alt="Crop banner promo" class="block max-w-full" crossorigin="anonymous" decoding="async">
                </div>
            </div>

            {{-- Cropper Tool Actions --}}
            <div class="flex flex-col gap-3 border-t border-border-default bg-surface px-5 py-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-2">
                    <button 
                        type="button" 
                        @click="cropperInstance && cropperInstance.rotate(-90)" 
                        title="Putar Kiri 90°"
                        class="px-2.5 py-1.5 rounded-md border border-border-default bg-surface-raised text-xs font-semibold text-text-primary hover:bg-surface-muted transition cursor-pointer shadow-none"
                    >
                        Putar Kiri
                    </button>
                    <button 
                        type="button" 
                        @click="cropperInstance && cropperInstance.rotate(90)" 
                        title="Putar Kanan 90°"
                        class="px-2.5 py-1.5 rounded-md border border-border-default bg-surface-raised text-xs font-semibold text-text-primary hover:bg-surface-muted transition cursor-pointer shadow-none"
                    >
                        Putar Kanan
                    </button>
                    <button 
                        type="button" 
                        @click="cropperInstance && cropperInstance.reset()" 
                        class="px-2.5 py-1.5 rounded-md border border-border-default bg-surface-raised text-xs font-medium text-text-secondary hover:bg-surface-muted transition cursor-pointer shadow-none"
                    >
                        Reset
                    </button>
                </div>

                <div class="flex justify-end gap-2">
                    <button 
                        type="button" 
                        @click.stop="closeEventCropper()" 
                        class="rounded-lg border border-border-default bg-surface-raised px-4 py-2 text-xs font-semibold text-text-secondary transition hover:bg-surface-muted cursor-pointer"
                    >
                        Batal
                    </button>
                    <button 
                        type="button" 
                        @click.stop="applyEventCrop()" 
                        :disabled="!cropperReady" 
                        class="rounded-lg bg-brand-primary px-4 py-2 text-xs font-bold text-white shadow-none transition hover:bg-brand-primary-hover disabled:cursor-wait disabled:opacity-50 cursor-pointer"
                    >
                        Gunakan hasil crop (16:9)
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
