@extends('layouts.kpi', ['title' => 'Kelola Akun Karyawan — Modul KPI'])

@section('content')
<div 
    class="space-y-6" 
    x-data="{ 
        modalOpen: false, 
        positionsModalOpen: false,
        isEditing: false,
        modalTitle: 'Tambah Karyawan Baru',
        formAction: '{{ route('kpi.kelola.karyawan.store') }}',
        formatRupiah(val) {
            if (!val && val !== 0) return '';
            const num = parseInt(val.toString().replace(/[^0-9]/g, ''), 10);
            if (isNaN(num)) return '';
            return num.toLocaleString('id-ID');
        },
        parseNumber(val) {
            if (!val && val !== 0) return 0;
            return parseInt(val.toString().replace(/[^0-9]/g, ''), 10) || 0;
        },
        formData: {
            id: null,
            name: '',
            email: '',
            phone: '',
            unit_id: '',
            position: '',
            qualification: '',
            is_unit_head: false,
            reward_position_id: '',
            confirm_qualification_change: false,
            original_qualification: ''
        },
        unitsData: {{ json_encode($units->keyBy('id')) }},
        activePositionIdMapByCode: {{ json_encode($rewardPositions->pluck('id', 'code')) }},
        isBeauticianSelected() {
            if (!this.formData.unit_id) return false;
            const unit = this.unitsData[this.formData.unit_id];
            return unit && unit.code === 'U2';
        },
        hasQualificationChanged() {
            if (!this.isEditing || !this.isBeauticianSelected()) return false;
            return this.formData.original_qualification && (this.formData.original_qualification !== this.formData.qualification);
        },
        openAddModal() {
            this.isEditing = false;
            this.modalTitle = 'Tambah Karyawan KPI Baru';
            this.formAction = '{{ route('kpi.kelola.karyawan.store') }}';
            this.formData.id = null;
            this.formData.name = '';
            this.formData.email = '';
            this.formData.phone = '';
            this.formData.unit_id = '{{ $units->first()?->id ?? '' }}';
            this.formData.position = '';
            this.formData.qualification = '';
            this.formData.is_unit_head = false;
            this.formData.reward_position_id = '';
            this.formData.confirm_qualification_change = false;
            this.formData.original_qualification = '';
            this.modalOpen = true;
        },
        openEditModal(emp) {
            this.isEditing = true;
            this.modalTitle = 'Ubah Data Karyawan: ' + emp.name;
            this.formAction = '/kpi/kelola/karyawan/' + emp.id;
            this.formData.id = emp.id;
            this.formData.name = emp.name;
            this.formData.email = emp.email;
            this.formData.phone = emp.phone || '';
            
            const profile = emp.kpi_profile || {};
            const assignedRp = profile.reward_position || null;
            const mappedRpId = (assignedRp && assignedRp.code && this.activePositionIdMapByCode[assignedRp.code])
                ? this.activePositionIdMapByCode[assignedRp.code]
                : (profile.reward_position_id || '');
            this.formData.unit_id = profile.unit_id || '';
            this.formData.position = profile.position || '';
            this.formData.qualification = profile.qualification || '';
            this.formData.original_qualification = profile.qualification || '';
            this.formData.is_unit_head = !!profile.is_unit_head;
            this.formData.reward_position_id = mappedRpId;
            this.formData.confirm_qualification_change = false;
            this.modalOpen = true;
        }
    }"
>
    <x-kpi.owner-workflow-tabs group="pengaturan" />

    <!-- Header Page & Add Button -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-border-default/60">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-semibold tracking-wide bg-brand-primary/10 text-brand-primary border border-brand-primary/20">
                    PENGELOLAAN STAF
                </span>
                <span class="text-xs text-text-muted">/</span>
                <span class="text-xs font-medium text-text-secondary">Akun Karyawan KPI</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-sans font-bold text-text-primary tracking-tight">
                Manajemen Akun Karyawan KPI
            </h1>
            <p class="text-xs sm:text-sm text-text-secondary mt-0.5">
                Kelola akun staf pengisi KPI, penempatan unit kerja, penetapan kepala unit, dan kualifikasi Terapis Beautician.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @if($activePeriod && $rewardPositions->isNotEmpty())
                <button
                    type="button"
                    @click="positionsModalOpen = true"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-md border border-border-default bg-surface-raised hover:bg-surface-muted text-text-primary text-xs sm:text-sm font-semibold transition-colors min-h-[44px] cursor-pointer"
                >
                    <span>Plafon &amp; Poin Jabatan</span>
                </button>
            @endif
            <button 
                type="button" 
                @click="openAddModal()"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-md bg-brand-primary hover:bg-brand-primary/90 text-white text-xs sm:text-sm font-semibold transition-colors shrink-0 min-h-[44px] cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                </svg>
                <span>Tambah Karyawan Baru</span>
            </button>
        </div>
    </div>

    <!-- Banner Kata Sandi Sementara (Ditampilkan Sekali Saja) -->
    @if(session('temp_password'))
        <div 
            x-data="{ copied: false }"
            class="rounded-md border border-warning/40 bg-warning-subtle p-4 sm:p-5 text-text-primary transition-all"
        >
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 rounded-md bg-warning/20 text-warning flex items-center justify-center shrink-0 mt-0.5">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-text-primary">
                            Kata Sandi Sementara Berhasil Dibuat
                        </h3>
                        <p class="text-xs text-text-secondary mt-0.5">
                            Untuk karyawan: <strong>{{ session('temp_password_name') }}</strong> ({{ session('temp_password_email') }}).
                            Kata sandi ini <strong>hanya ditampilkan SEKALI</strong> ini saja. Segera salin dan berikan kepada karyawan yang bersangkutan.
                        </p>

                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <div class="px-3 py-1.5 rounded-md bg-surface-raised border border-warning/40 font-mono text-sm sm:text-base font-bold text-text-primary select-all tracking-wider">
                                {{ session('temp_password') }}
                            </div>
                            <button 
                                type="button" 
                                @click="navigator.clipboard.writeText('{{ session('temp_password') }}'); copied = true; setTimeout(() => copied = false, 2500)"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-md bg-warning hover:bg-warning/90 text-white transition-colors min-h-[36px]"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                </svg>
                                <span x-text="copied ? 'Tersalin!' : 'Salin Kata Sandi'"></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Filter & Search Bar -->
    <div class="bg-surface-raised rounded-lg border border-border-default p-4">
        <form method="GET" action="{{ route('kpi.kelola.karyawan') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
            <!-- Pencarian -->
            <div class="sm:col-span-5">
                <label for="search-input" class="block text-xs font-semibold text-text-secondary mb-1">Cari Karyawan</label>
                <div class="relative">
                    <input 
                        type="text" 
                        id="search-input"
                        name="search" 
                        value="{{ $currentSearch }}" 
                        placeholder="Cari nama, email, atau telepon..." 
                        class="w-full h-9 pl-9 pr-3 rounded-lg border border-border-default bg-surface-raised text-xs text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary"
                        class="w-full min-h-[40px] pl-9 pr-3 rounded-lg border border-border-default bg-surface-raised text-base sm:text-xs text-text-primary focus:border-brand-primary focus:ring-1 focus:ring-brand-primary"
                    >
                    <svg class="w-4 h-4 text-text-muted absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <svg class="w-4 h-4 text-text-muted absolute left-3 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>

            <!-- Filter Unit -->
            <div class="sm:col-span-3">
                <label for="filter-unit" class="block text-xs font-semibold text-text-secondary mb-1">Unit Kerja</label>
                <select 
                    id="filter-unit" 
                    name="unit_id" 
                    class="w-full h-9 text-xs rounded-lg border border-border-default bg-surface-raised px-2.5 text-text-primary focus:border-brand-primary"
                    class="w-full min-h-[40px] text-base sm:text-xs rounded-lg border border-border-default bg-surface-raised px-2.5 text-text-primary focus:border-brand-primary"
                >
                    <option value="">Semua Unit (U1 - U6)</option>
                    @foreach($units as $u)
                        <option value="{{ $u->id }}" {{ (string)$currentUnit === (string)$u->id ? 'selected' : '' }}>
                            {{ $u->code }} - {{ $u->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Status -->
            <div class="sm:col-span-2">
                <label for="filter-status" class="block text-xs font-semibold text-text-secondary mb-1">Status Akun</label>
                <select 
                    id="filter-status" 
                    name="status" 
                    class="w-full h-9 text-xs rounded-lg border border-border-default bg-surface-raised px-2.5 text-text-primary focus:border-brand-primary"
                    class="w-full min-h-[40px] text-base sm:text-xs rounded-lg border border-border-default bg-surface-raised px-2.5 text-text-primary focus:border-brand-primary"
                >
                    <option value="">Semua Status</option>
                    <option value="active" {{ $currentStatus === 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="inactive" {{ $currentStatus === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                </select>
            </div>

            <!-- Action Buttons -->
            <div class="sm:col-span-2 flex items-center gap-2">
                <button 
                    type="submit" 
                    class="w-full h-9 px-3 rounded-md bg-brand-primary hover:bg-brand-primary/90 text-white text-xs font-semibold transition-colors"
                    class="w-full min-h-[40px] px-3 rounded-md bg-brand-primary hover:bg-brand-primary/90 text-white text-xs font-semibold transition-colors"
                >
                    Filter
                </button>
                @if($currentSearch || $currentUnit || $currentStatus)
                    <a 
                        href="{{ route('kpi.kelola.karyawan') }}" 
                        class="h-9 px-3 flex items-center justify-center rounded-lg border border-border-default bg-surface-raised hover:bg-surface-muted text-xs font-medium text-text-secondary"
                        class="min-h-[40px] px-3 flex items-center justify-center rounded-lg border border-border-default bg-surface-raised hover:bg-surface-muted text-xs font-medium text-text-secondary"
                        title="Reset Filter"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Employee Table (Desktop & Mobile) -->
    <div class="bg-surface-raised rounded-lg border border-border-default overflow-hidden">
        <!-- Desktop Table View (>= 768px) -->
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-surface-muted text-text-secondary border-b border-border-default text-xs font-semibold">
                    <tr>
                        <th class="px-4 py-3">Nama karyawan & kontak</th>
                        <th class="px-4 py-3">Unit kerja</th>
                        <th class="px-4 py-3">Jabatan & kualifikasi</th>
                        <th class="px-4 py-3">Jabatan reward</th>
                        <th class="px-3 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right w-44">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-default/60">
                    @forelse($employees as $emp)
                        @php 
                            $profile = $emp->kpiProfile;
                            $isActive = ($emp->status === 'active');
                        @endphp
                        <tr class="hover:bg-surface-muted/30 transition-colors {{ ! $isActive ? 'opacity-50 bg-surface-raised/10' : '' }}">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-md bg-brand-primary/10 text-brand-primary font-bold flex items-center justify-center text-xs shrink-0 border border-brand-primary/20">
                                        {{ strtoupper(substr($emp->name, 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-bold text-text-primary text-xs truncate">{{ $emp->name }}</p>
                                        <p class="text-xs text-text-muted truncate">{{ $emp->email }}</p>
                                        @if($emp->phone)
                                            <p class="text-xs text-text-secondary font-mono">{{ $emp->phone }}</p>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if($profile && $profile->unit)
                                    <div class="flex items-center gap-1.5">
                                        <span class="px-1.5 py-0.5 rounded-sm bg-brand-primary/10 text-brand-primary font-mono font-bold text-xs">
                                            {{ $profile->unit->code }}
                                        </span>
                                        <span class="font-medium text-text-primary text-xs">{{ $profile->unit->name }}</span>
                                    </div>
                                    @if($profile->is_unit_head)
                                        <span class="inline-flex items-center gap-1 mt-1 px-1.5 py-0.5 rounded-sm text-xs font-semibold bg-warning-subtle text-warning border border-warning/30">
                                            <svg class="w-2.5 h-2.5" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                            </svg>
                                            <span>Kepala Unit</span>
                                        </span>
                                    @endif
                                @else
                                    <span class="text-text-muted">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-text-primary text-xs">{{ $profile->position ?? '—' }}</p>
                                @if($profile && $profile->qualification)
                                    <span class="inline-flex items-center whitespace-nowrap mt-0.5 px-2 py-0.5 rounded-sm text-xs font-semibold bg-surface-muted text-text-secondary border border-border-default">
                                        {{ $profile->qualification->label() }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-text-secondary">
                                @php
                                    $assignedRp = $profile?->rewardPosition;
                                    $effectiveRp = ($assignedRp && $assignedRp->code && isset($activePositionsByCode[$assignedRp->code]))
                                        ? $activePositionsByCode[$assignedRp->code]
                                        : $assignedRp;
                                @endphp
                                @if($effectiveRp)
                                    <p class="font-medium text-xs text-text-primary">{{ $effectiveRp->title }}</p>
                                    <p class="text-xs text-text-muted tabular-nums">
                                        Plafon{{ $activePeriod ? ' ' . $activePeriod->year : '' }}: Rp {{ number_format($effectiveRp->allowance_cap_idr, 0, ',', '.') }}
                                    </p>
                                @else
                                    <span class="text-text-muted text-xs">—</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-center whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-sm text-xs font-semibold {{ $isActive ? 'bg-success-subtle text-success border border-success/30' : 'bg-surface-muted text-text-muted border border-border-default' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $isActive ? 'bg-success' : 'bg-text-muted' }}"></span>
                                    {{ $isActive ? 'Aktif' : 'Nonaktif' }}
                                </span>
                                @if($emp->must_change_password)
                                    <span class="block text-xs text-warning font-semibold mt-0.5">Wajib Sandi Baru</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <!-- Edit Button -->
                                    <button 
                                        type="button" 
                                        @click="openEditModal({{ json_encode($emp) }})"
                                        class="p-1.5 text-text-muted hover:text-brand-primary rounded-md hover:bg-surface-muted transition-colors"
                                        title="Ubah Data Karyawan"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </button>

                                    <!-- Reset Password Button -->
                                    <form method="POST" action="{{ route('kpi.kelola.karyawan.reset-password', $emp) }}" class="inline" onsubmit="return confirm('Reset kata sandi karyawan {{ $emp->name }}? Kata sandi sementara baru akan dibuat.')">
                                        @csrf
                                        <button 
                                            type="submit" 
                                            class="p-1.5 text-text-muted hover:text-warning rounded-md hover:bg-surface-muted transition-colors"
                                            title="Reset Kata Sandi"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                                            </svg>
                                        </button>
                                    </form>

                                    <!-- Toggle Active / Inactive Status Button -->
                                    <form method="POST" action="{{ route('kpi.kelola.karyawan.toggle', $emp) }}" class="inline" onsubmit="return confirm('{{ $isActive ? 'Nonaktifkan' : 'Aktifkan kembali' }} akun karyawan {{ $emp->name }}?')">
                                        @csrf
                                        <button 
                                            type="submit" 
                                            class="px-2 py-1 text-xs font-medium rounded-md border {{ $isActive ? 'border-border-default text-text-secondary hover:text-danger hover:border-danger/40' : 'border-success/30 bg-success-subtle text-success' }} transition-colors"
                                            title="{{ $isActive ? 'Nonaktifkan Karyawan' : 'Aktifkan Kembali' }}"
                                        >
                                            {{ $isActive ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-text-muted text-xs">
                                Tidak ada akun karyawan KPI yang sesuai dengan kriteria pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Mobile Card View (< 768px) -->
        <div class="block md:hidden divide-y divide-border-default/60 p-2 space-y-3">
            @forelse($employees as $emp)
                @php 
                    $profile = $emp->kpiProfile;
                    $isActive = ($emp->status === 'active');
                @endphp
                <div class="p-3.5 rounded-lg border border-border-default bg-surface-raised space-y-2.5 {{ ! $isActive ? 'opacity-60' : '' }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-md bg-brand-primary/10 text-brand-primary font-bold flex items-center justify-center text-xs shrink-0 border border-brand-primary/20">
                                {{ strtoupper(substr($emp->name, 0, 1)) }}
                            </div>
                            <div class="min-w-0">
                                <h4 class="text-sm font-bold text-text-primary">{{ $emp->name }}</h4>
                                <p class="text-xs text-text-muted">{{ $emp->email }}</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-sm text-xs font-semibold {{ $isActive ? 'bg-success-subtle text-success border border-success/30' : 'bg-surface-muted text-text-muted border border-border-default' }}">
                            {{ $isActive ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2 text-xs pt-1">
                        <div>
                            <span class="text-text-muted block text-xs">Unit Kerja:</span>
                            <span class="font-semibold text-text-primary">
                                {{ $profile->unit?->code ?? '—' }} - {{ $profile->unit?->name ?? '—' }}
                            </span>
                        </div>
                        <div>
                            <span class="text-text-muted block text-xs">Jabatan:</span>
                            <span class="font-semibold text-text-primary">{{ $profile->position ?? '—' }}</span>
                            @if($profile && $profile->qualification)
                                <span class="inline-block mt-1 px-2 py-0.5 rounded-sm text-xs font-semibold bg-surface-muted text-text-secondary border border-border-default">
                                    {{ $profile->qualification->label() }}
                                </span>
                            @endif
                        </div>
                    </div>

                    @if($profile && $profile->is_unit_head)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-sm text-xs font-semibold bg-warning-subtle text-warning border border-warning/30">
                            <svg class="w-2.5 h-2.5" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                            </svg>
                            <span>Kepala Unit</span>
                        </span>
                    @endif

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-border-default/40">
                        <button 
                            type="button" 
                            @click="openEditModal({{ json_encode($emp) }})"
                            class="px-3 py-1.5 text-xs font-medium rounded-md border border-border-default hover:bg-surface-muted min-h-[36px]"
                        >
                            Ubah
                        </button>
                        <form method="POST" action="{{ route('kpi.kelola.karyawan.reset-password', $emp) }}" class="inline">
                            @csrf
                            <button type="submit" class="px-2.5 py-1.5 text-xs font-medium rounded-md border border-border-default text-warning hover:bg-surface-muted min-h-[36px]">
                                Reset Sandi
                            </button>
                        </form>
                        <form method="POST" action="{{ route('kpi.kelola.karyawan.toggle', $emp) }}" class="inline">
                            @csrf
                            <button type="submit" class="px-2.5 py-1.5 text-xs font-medium rounded-md border {{ $isActive ? 'text-danger border-border-default' : 'text-success border-success/30 bg-success-subtle' }} min-h-[36px]">
                                {{ $isActive ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-6 text-center text-text-muted text-xs">Belum ada akun karyawan terdaftar.</div>
            @endforelse
        </div>

        @if($employees->hasPages())
            <div class="p-4 border-t border-border-default/60">
                {{ $employees->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Form Tambah / Ubah Karyawan -->
    <div 
        x-show="modalOpen" 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-text-primary/50 overflow-y-auto"
        x-transition:enter="ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-cloak
    >
        <div 
            @click.away="modalOpen = false" 
            class="bg-surface-raised rounded-lg border border-border-default shadow-overlay w-full max-w-xl p-5 sm:p-6 space-y-4 my-8 text-text-primary"
        >
            <div class="flex items-center justify-between pb-3 border-b border-border-default">
                <h3 class="text-base font-bold text-text-primary" x-text="modalTitle"></h3>
                <button type="button" @click="modalOpen = false" class="text-text-secondary hover:text-text-primary p-1.5 rounded-lg hover:bg-surface-muted transition-colors cursor-pointer" title="Tutup">
                    <x-ui.icon name="x" size="xs" />
                </button>
            </div>

            <form :action="formAction" method="POST" class="space-y-4">
                @csrf
                <template x-if="isEditing">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <!-- Nama Lengkap -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-text-primary mb-1">
                            Nama Lengkap Karyawan <span class="text-danger">*</span>
                        </label>
                        <input 
                            type="text" 
                            name="name" 
                            x-model="formData.name" 
                            required 
                            placeholder="Contoh: Siti Rahmawati"
                            class="w-full h-9 rounded-lg border border-border-control bg-surface px-3 text-xs sm:text-sm font-medium text-text-primary focus:border-brand-primary"
                            class="w-full min-h-[40px] rounded-lg border border-border-control bg-surface px-3 text-base sm:text-sm font-medium text-text-primary focus:border-brand-primary"
                        >
                    </div>

                    <!-- Email Akun -->
                    <div>
                        <label class="block text-xs font-semibold text-text-primary mb-1">
                            Alamat Email (Login) <span class="text-danger">*</span>
                        </label>
                        <input 
                            type="email" 
                            name="email" 
                            x-model="formData.email" 
                            required 
                            placeholder="siti@daesthetic.com"
                            class="w-full h-9 rounded-lg border border-border-control bg-surface px-3 text-xs sm:text-sm text-text-primary focus:border-brand-primary"
                            class="w-full min-h-[40px] rounded-lg border border-border-control bg-surface px-3 text-base sm:text-sm text-text-primary focus:border-brand-primary"
                        >
                    </div>

                    <!-- Nomor Telepon -->
                    <div>
                        <label class="block text-xs font-semibold text-text-primary mb-1">
                            Nomor Telepon / WhatsApp
                        </label>
                        <input 
                            type="text" 
                            name="phone" 
                            x-model="formData.phone" 
                            placeholder="081234567890"
                            class="w-full h-9 rounded-lg border border-border-control bg-surface px-3 text-xs sm:text-sm text-text-primary focus:border-brand-primary"
                            class="w-full min-h-[40px] rounded-lg border border-border-control bg-surface px-3 text-base sm:text-sm text-text-primary focus:border-brand-primary"
                        >
                    </div>

                    <!-- Unit Kerja -->
                    <div>
                        <label class="block text-xs font-semibold text-text-primary mb-1">
                            Unit Penempatan <span class="text-danger">*</span>
                        </label>
                        <select 
                            name="unit_id" 
                            x-model="formData.unit_id" 
                            @change="if (!isBeauticianSelected()) formData.qualification = ''"
                            required 
                            class="w-full h-9 text-xs rounded-lg border border-border-control bg-surface px-2.5 text-text-primary focus:border-brand-primary"
                            class="w-full min-h-[40px] text-base sm:text-xs rounded-lg border border-border-control bg-surface px-2.5 text-text-primary focus:border-brand-primary"
                        >
                            <option value="">-- Pilih Unit Kerja --</option>
                            @foreach($units as $u)
                                <option value="{{ $u->id }}">{{ $u->code }} - {{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Jabatan -->
                    <div>
                        <label class="block text-xs font-semibold text-text-primary mb-1">
                            Nama Jabatan Operasional <span class="text-danger">*</span>
                        </label>
                        <input 
                            type="text" 
                            name="position" 
                            x-model="formData.position" 
                            required 
                            placeholder="Contoh: Beautician Senior / Staf Kasir"
                            class="w-full h-9 rounded-lg border border-border-control bg-surface px-3 text-xs sm:text-sm text-text-primary focus:border-brand-primary"
                            class="w-full min-h-[40px] rounded-lg border border-border-control bg-surface px-3 text-base sm:text-sm text-text-primary focus:border-brand-primary"
                        >
                    </div>

                    <!-- Kualifikasi (HANYA MUNCUL JIKA UNIT BEAUTICIAN U2 DIPILIH) -->
                    <div class="sm:col-span-2" x-show="isBeauticianSelected()">
                        <div class="p-3 rounded-md bg-surface-muted/60 border border-border-subtle space-y-2">
                            <label class="block text-xs font-bold text-brand-primary uppercase tracking-wide">
                                Kualifikasi Khusus Unit Beautician <span class="text-danger">*</span>
                            </label>
                            <p class="text-xs text-text-secondary leading-relaxed">
                                Membedakan lembar KPI individu dan hak pengerjaan tindakan infus medis:
                            </p>
                            <select 
                                name="qualification" 
                                x-model="formData.qualification"
                                :required="isBeauticianSelected()"
                                class="w-full h-9 text-xs rounded-lg border border-border-control bg-surface px-2.5 text-text-primary focus:border-brand-primary"
                                class="w-full min-h-[40px] text-base sm:text-xs rounded-lg border border-border-control bg-surface px-2.5 text-text-primary focus:border-brand-primary"
                            >
                                <option value="">-- Pilih Kualifikasi Beautician --</option>
                                <option value="non_medis">Non-Medis (Hanya Tindakan Treatment &amp; Facial)</option>
                                <option value="perawat">Perawat (Memiliki SIP, Berhak Tindakan Infus Medis)</option>
                                <option value="bidan">Bidan (Memiliki SIP, Berhak Tindakan Infus Medis)</option>
                                <option value="perawat_bidan">Perawat &amp; Bidan (Medis Umum — Berhak Tindakan Infus Medis)</option>
                            </select>

                            <!-- Peringatan Pengubahan Kualifikasi pada Periode Berjalan -->
                            <div x-show="hasQualificationChanged()" class="pt-2 border-t border-border-default/50 space-y-2">
                                <div class="p-2.5 rounded-md bg-warning-subtle border border-warning/30 text-warning text-xs">
                                    <p class="font-bold flex items-center gap-1.5">
                                        <x-ui.icon name="alert-triangle" size="xs" class="shrink-0" />
                                        <span>Perhatian Pengubahan Kualifikasi!</span>
                                    </p>
                                    <p class="text-xs mt-0.5">
                                        Mengubah kualifikasi Beautician akan mengubah pembagian target dan bobot lembar individu pada periode berjalan.
                                    </p>
                                </div>
                                <label class="flex items-start gap-2 cursor-pointer pt-1">
                                    <input 
                                        type="checkbox" 
                                        name="confirm_qualification_change" 
                                        value="1" 
                                        x-model="formData.confirm_qualification_change"
                                        class="mt-0.5 rounded border-border-control text-brand-primary focus:ring-brand-primary"
                                    >
                                    <span class="text-xs font-semibold text-text-primary">
                                        Saya mengonfirmasi perubahan kualifikasi ini dan menyetujui penyesuaian target individu.
                                    </span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Jabatan Reward (Plafon Tunjangan & Poin Bonus) -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-text-primary mb-1">
                            Jabatan Skema Reward &amp; Bonus Tim{{ $activePeriod ? ' (Periode ' . $activePeriod->year . ')' : '' }}
                        </label>
                        <select 
                            name="reward_position_id" 
                            x-model="formData.reward_position_id" 
                            class="w-full h-9 text-xs rounded-lg border border-border-control bg-surface px-2.5 text-text-primary focus:border-brand-primary"
                            class="w-full min-h-[40px] text-base sm:text-xs rounded-lg border border-border-control bg-surface px-2.5 text-text-primary focus:border-brand-primary"
                        >
                            <option value="">-- Tanpa Skema Reward Khusus --</option>
                            @foreach($rewardPositions as $rp)
                                <option value="{{ $rp->id }}">
                                    {{ $rp->title }} (Plafon Rp {{ number_format($rp->allowance_cap_idr, 0, ',', '.') }}, Poin {{ $rp->bonus_points }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Kepala Unit Status -->
                    <div class="sm:col-span-2 pt-1">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input 
                                type="checkbox" 
                                name="is_unit_head" 
                                value="1" 
                                x-model="formData.is_unit_head" 
                                class="rounded border-border-control text-brand-primary focus:ring-brand-primary"
                            >
                            <span class="text-xs font-semibold text-text-primary">
                                Tetapkan sebagai Kepala Unit aktif
                            </span>
                        </label>
                        <p class="text-xs text-text-secondary mt-0.5 ml-5">
                            Maksimal 1 Kepala Unit aktif per unit kerja. Kepala unit menandatangani lembar KPI unit sebelum diajukan ke owner.
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-border-default">
                    <button 
                        type="button" 
                        @click="modalOpen = false" 
                        class="px-4 py-2 text-xs font-medium rounded-lg border border-border-default bg-surface hover:bg-surface-muted text-text-secondary min-h-[40px] cursor-pointer"
                    >
                        Batal
                    </button>
                    <button 
                        type="submit" 
                        class="px-5 py-2 text-xs font-semibold rounded-lg bg-brand-primary hover:bg-brand-primary-hover text-white min-h-[40px] cursor-pointer"
                    >
                        Simpan Akun Karyawan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Plafon Tunjangan & Poin Bonus Jabatan (Akses Langsung dari Langkah 2) -->
    @if($activePeriod && $rewardPositions->isNotEmpty())
        <div
            x-show="positionsModalOpen"
            x-cloak
            class="fixed inset-0 z-50 overflow-y-auto bg-text-primary/50 flex items-center justify-center p-4"
        >
            <div
                @click.away="positionsModalOpen = false"
                class="bg-surface-raised rounded-lg border border-border-default shadow-overlay max-w-lg w-full p-5 sm:p-6 space-y-4 max-h-[90dvh] flex flex-col"
            >
                <div class="flex items-center justify-between border-b border-border-default pb-3 shrink-0">
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-text-primary">
                            Plafon Tunjangan &amp; Poin Jabatan ({{ $activePeriod->year }})
                        </h3>
                        <p class="text-xs text-text-secondary mt-0.5">
                            Atur plafon tunjangan maksimal per triwulan dan poin pembagi bonus untuk setiap jabatan staf.
                        </p>
                    </div>
                    <button type="button" @click="positionsModalOpen = false" class="p-1.5 rounded-md text-text-muted hover:text-text-primary hover:bg-surface-muted transition-colors cursor-pointer" aria-label="Tutup modal">
                        <x-ui.icon name="x" size="xs" />
                    </button>
                </div>

                <form action="{{ route('kpi.kelola.reward.positions') }}" method="POST" class="space-y-4 flex-1 min-h-0 flex flex-col">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="period_id" value="{{ $activePeriod->id }}">

                    <div class="overflow-y-auto space-y-3 pr-1 divide-y divide-border-default flex-1 min-h-0">
                        @foreach($rewardPositions as $idx => $pos)
                            <div class="pt-3 first:pt-0 space-y-2">
                                <input type="hidden" name="positions[{{ $idx }}][id]" value="{{ $pos->id }}">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-bold text-text-primary">{{ $pos->title }}</span>
                                    <span class="text-xs text-text-muted font-mono">{{ $pos->code }}</span>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <div x-data="{ capVal: '{{ number_format($pos->allowance_cap_idr, 0, ',', '.') }}' }">
                                        <label class="block text-xs text-text-secondary mb-1">Plafon Tunjangan (Rp)</label>
                                        <div class="relative">
                                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs text-text-muted font-mono font-bold">Rp</span>
                                            <input
                                                type="text"
                                                inputmode="numeric"
                                                name="positions[{{ $idx }}][allowance_cap_idr]"
                                                :value="capVal"
                                                @input="
                                                    const n = parseNumber($event.target.value);
                                                    capVal = n > 0 ? formatRupiah(n) : '0';
                                                    $event.target.value = capVal;
                                                "
                                                required
                                                class="w-full min-h-[40px] pl-9 pr-3 text-base sm:text-xs font-mono tabular-nums font-bold bg-surface border border-border-default rounded-md focus:outline-none focus:ring-1 focus:ring-brand-primary"
                                            />
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-xs text-text-secondary mb-1">Poin Bonus Jabatan</label>
                                        <input
                                            type="number"
                                            step="0.1"
                                            min="0"
                                            max="100"
                                            name="positions[{{ $idx }}][bonus_points]"
                                            value="{{ $pos->bonus_points }}"
                                            required
                                            class="w-full min-h-[40px] px-3 text-base sm:text-xs font-mono tabular-nums font-bold bg-surface border border-border-default rounded-md focus:outline-none focus:ring-1 focus:ring-brand-primary"
                                        />
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-border-default shrink-0">
                        <button type="button" @click="positionsModalOpen = false" class="px-4 py-2 text-xs font-semibold rounded-md bg-surface hover:bg-surface-muted text-text-secondary border border-border-default min-h-[40px] cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" class="px-4 py-2 text-xs font-bold rounded-md bg-brand-primary hover:bg-brand-primary-hover text-white min-h-[40px] cursor-pointer">
                            Simpan Plafon &amp; Poin
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
