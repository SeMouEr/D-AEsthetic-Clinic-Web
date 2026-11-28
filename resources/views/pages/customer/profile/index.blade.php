@extends('layouts.customer')

@section('page')
    @php
        $authUser = auth()->user();
    @endphp

    <div 
        x-data="{
            profileModalOpen: {{ ($errors->has('name') || $errors->has('email') || $errors->has('phone') || $errors->has('gender') || $errors->has('birthdate') || $errors->has('occupation') || $errors->has('address') || $errors->has('skin_type') || $errors->has('skin_condition') || $errors->has('complaint') || $errors->has('allergy') || $errors->has('avatar')) ? 'true' : 'false' }},
            profileTab: 'personal',
            passwordModalOpen: {{ ($errors->has('current_password') || $errors->has('password')) ? 'true' : 'false' }},
            avatarPreview: '{{ $authUser?->avatar_url ? (str_starts_with($authUser->avatar_url, 'http') ? $authUser->avatar_url : asset('storage/' . $authUser->avatar_url)) : '' }}',
            removeAvatar: false,
            avatarError: '',
            handleAvatarChange(event) {
                const file = event.target.files[0];
                if (!file) return;
                this.avatarError = '';
                if (file.size > 20 * 1024 * 1024) {
                    this.avatarError = 'Ukuran file maksimal 20 MB.';
                    event.target.value = '';
                    return;
                }
                this.removeAvatar = false;
                this.avatarPreview = URL.createObjectURL(file);
            }
        }"
        class="max-w-3xl mx-auto space-y-5 sm:space-y-6"
    >
        {{-- Flash Messages --}}
        @if(session('success'))
            <div class="rounded-lg border border-success/30 bg-success-subtle px-4 py-3 text-xs sm:text-sm font-medium text-success flex items-center gap-2.5">
                <x-ui.icon name="check" size="xs" class="shrink-0" />
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-lg border border-danger/30 bg-danger-subtle p-4 text-xs sm:text-sm text-danger">
                <p class="font-bold mb-1">Periksa kembali data yang diisi:</p>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- ======================================================== --}}
        {{-- 1. HERO CARD: DIGITAL VIP MEMBERSHIP PASS                --}}
        {{-- ======================================================== --}}
        <div class="relative overflow-hidden rounded-lg border border-brand-primary bg-brand-primary text-white p-5 sm:p-7 shadow-none">
            {{-- Watermark Monogram Brand --}}
            <div class="absolute -right-8 -bottom-10 pointer-events-none select-none opacity-[0.06] font-sans font-bold text-9xl text-white">
                D'A
            </div>

            {{-- Top Pass Header (Brand Eyebrow & Tier Pill) --}}
            <div class="relative z-10 flex items-center justify-between gap-3 border-b border-white/15 pb-3.5">
                <div class="flex items-center gap-2">
                    <span class="inline-block w-2 h-2 rounded-full bg-accent shadow-none"></span>
                    <span class="text-xs sm:text-xs font-mono font-bold tracking-[0.2em] text-white/80 uppercase">
                        D'Aesthetic Patient Pass
                    </span>
                </div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-sm text-xs sm:text-xs font-bold bg-accent text-brand-primary uppercase tracking-wider">
                    {{ $authUser?->tier_name ?? 'Bronze' }} Member
                </span>
            </div>

            {{-- Middle Card: Member Identity --}}
            <div class="relative z-10 pt-4 flex items-center justify-between gap-3 sm:gap-4">
                <div class="flex items-center gap-3.5 sm:gap-5 min-w-0">
                    {{-- Avatar --}}
                    <div class="relative shrink-0">
                        <template x-if="avatarPreview">
                            <img 
                                :src="avatarPreview" 
                                alt="{{ $authUser?->name }}" 
                                class="h-16 w-16 sm:h-20 sm:w-20 shrink-0 rounded-lg border-2 border-white/25 object-cover bg-surface-muted shadow-none" decoding="async"
                            />
                        </template>
                        <template x-if="!avatarPreview">
                            <div class="flex h-16 w-16 sm:h-20 sm:w-20 shrink-0 items-center justify-center rounded-lg border-2 border-white/25 bg-brand-primary-hover font-sans text-2xl sm:text-3xl font-bold text-accent shadow-none">
                                <span>{{ strtoupper(substr($authUser?->name ?? 'P', 0, 1)) }}</span>
                            </div>
                        </template>
                    </div>

                    {{-- Name, Email & Member ID --}}
                    <div class="min-w-0 space-y-1">
                        <h1 class="text-lg sm:text-2xl font-sans font-bold text-white tracking-tight leading-snug truncate">
                            {{ $authUser?->name }}
                        </h1>
                        <p class="text-xs sm:text-sm text-white/80 font-normal truncate">
                            {{ $authUser?->email }}
                        </p>
                        
                        {{-- Copyable Member ID & Phone Chips --}}
                        <div x-data="{ copied: false }" class="flex flex-wrap items-center gap-2 pt-1">
                            <button 
                                type="button"
                                @click="navigator.clipboard.writeText('{{ $authUser?->member_id ?? 'DAE-M-' . $authUser?->id }}'); copied = true; setTimeout(() => copied = false, 2000)"
                                class="inline-flex items-center gap-1.5 rounded-md border border-white/20 bg-white/10 px-2 py-0.5 sm:px-2.5 sm:py-1 font-mono text-white text-xs sm:text-xs hover:bg-white/20 active:bg-white/25 transition-colors cursor-pointer group"
                                title="Klik untuk menyalin Member ID"
                            >
                                <span class="text-white/60 font-sans text-xs sm:text-xs">ID</span>
                                <span class="tabular-nums font-semibold">{{ $authUser?->member_id ?? 'DAE-M-' . $authUser?->id }}</span>
                                <template x-if="!copied">
                                    <x-ui.icon name="copy" size="xs" class="text-white/60 group-hover:text-white transition-colors" />
                                </template>
                                <template x-if="copied">
                                    <span class="text-accent text-xs font-bold flex items-center gap-0.5 animate-pulse">
                                        <x-ui.icon name="check" size="xs" />
                                        Tersalin
                                    </span>
                                </template>
                            </button>

                            @if($authUser?->phone)
                                <span class="inline-flex items-center gap-1 rounded-md border border-white/15 bg-white/5 px-2 py-0.5 sm:px-2.5 sm:py-1 font-mono text-white/85 text-xs sm:text-xs tabular-nums">
                                    <x-ui.icon name="phone" size="xs" class="text-white/50" />
                                    <span>{{ $authUser->phone }}</span>
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Quick Shortcut: Icon Pensil Mini Edit Profil (Solusi B) --}}
                <div class="shrink-0">
                    <button 
                        type="button" 
                        @click="profileTab = 'personal'; profileModalOpen = true"
                        class="flex h-11 w-11 items-center justify-center rounded-lg border border-white/20 bg-white/10 hover:bg-white/20 active:bg-white/25 text-white transition-all cursor-pointer shadow-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent group"
                        title="Ubah Data Profil"
                        aria-label="Ubah Data Profil"
                    >
                        <x-ui.icon name="edit" size="sm" class="text-white/90 group-hover:text-accent transition-colors" />
                    </button>
                </div>
            </div>
        </div>

        {{-- ======================================================== --}}
        {{-- 2. BEAUTY WALLET & LOYALTY STRIP (2-COLUMN GRID)         --}}
        {{-- ======================================================== --}}
        <div class="grid grid-cols-2 gap-3 sm:gap-4">
            {{-- Card Saldo Poin Reward --}}
            <a 
                href="{{ route('customer.points') }}"
                class="group relative flex flex-col justify-between rounded-lg border border-border-default bg-surface-raised p-4 sm:p-5 hover:border-brand-primary/40 hover:bg-surface-muted/40 transition-all cursor-pointer overflow-hidden shadow-none"
            >
                <div class="flex items-center justify-between">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-primary/5 text-brand-primary border border-brand-primary/10 group-hover:bg-brand-primary group-hover:text-white transition-colors">
                        <x-ui.icon name="sparkles" size="sm" />
                    </span>
                    <div class="flex items-center gap-0.5 text-xs font-semibold text-brand-primary group-hover:translate-x-0.5 transition-transform">
                        <span class="text-xs hidden sm:inline">Riwayat</span>
                        <x-ui.icon name="chevron-right" size="xs" class="text-text-muted group-hover:text-brand-primary" />
                    </div>
                </div>
                <div class="mt-3">
                    <p class="text-xs sm:text-xs font-bold uppercase tracking-wider text-text-muted">Saldo Poin Reward</p>
                    <p class="mt-0.5 text-xl sm:text-2xl font-bold font-mono text-brand-primary tabular-nums">
                        {{ number_format($authUser?->available_points ?? 0, 0, ',', '.') }}
                        <span class="text-xs font-sans font-medium text-text-secondary">pts</span>
                    </p>
                </div>
                <div class="mt-2.5 pt-2 border-t border-border-subtle/80 text-xs sm:text-xs text-text-secondary font-medium">
                    <span class="text-text-muted">Nilai:</span>
                    <span class="font-semibold text-text-primary font-mono tabular-nums">Rp {{ number_format(($authUser?->available_points ?? 0) * \App\Models\Setting::getPointExchangeRate(), 0, ',', '.') }}</span>
                </div>
            </a>

            {{-- Card Tier & Multiplier Perk --}}
            <a 
                href="{{ route('customer.membership') }}"
                class="group relative flex flex-col justify-between rounded-lg border border-border-default bg-surface-raised p-4 sm:p-5 hover:border-brand-primary/40 hover:bg-surface-muted/40 transition-all cursor-pointer overflow-hidden shadow-none"
            >
                <div class="flex items-center justify-between">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-accent/20 text-brand-primary border border-accent/40 group-hover:bg-accent group-hover:text-brand-primary transition-colors">
                        <x-ui.icon name="award" size="sm" />
                    </span>
                    <div class="flex items-center gap-0.5 text-xs font-semibold text-brand-primary group-hover:translate-x-0.5 transition-transform">
                        <span class="text-xs hidden sm:inline">Benefit</span>
                        <x-ui.icon name="chevron-right" size="xs" class="text-text-muted group-hover:text-brand-primary" />
                    </div>
                </div>
                <div class="mt-3">
                    <p class="text-xs sm:text-xs font-bold uppercase tracking-wider text-text-muted">Tier Loyalitas</p>
                    <p class="mt-0.5 text-xl sm:text-2xl font-bold font-sans text-brand-primary">
                        {{ $authUser?->tier_name ?? 'Bronze' }}
                    </p>
                </div>
                <div class="mt-2.5 pt-2 border-t border-border-subtle/80 text-xs sm:text-xs text-text-secondary font-medium truncate">
                    <span class="font-semibold text-text-primary font-mono tabular-nums">{{ \App\Models\Setting::getTierMultiplier($authUser?->tier_name ?? 'Bronze') }}x</span>
                    <span>Multiplier Poin</span>
                </div>
            </a>
        </div>

        {{-- ======================================================== --}}
        {{-- 3. MEDICAL & SKIN VAULT (REKAM KONDISI KULIT & MEDIS)     --}}
        {{-- ======================================================== --}}
        <div class="space-y-3">
            <div class="flex items-center justify-between px-1">
                <h2 class="text-xs sm:text-sm font-bold uppercase tracking-wider text-text-primary/75">
                    Profil Medis &amp; Rekam Kulit
                </h2>
                <span class="text-xs font-medium text-text-muted hidden sm:inline">Terjaga kerahasiaan data klinis</span>
            </div>

            <div class="rounded-lg border border-border-default bg-surface-raised overflow-hidden shadow-none">
                {{-- Header Bar --}}
                <div class="p-4 sm:p-5 border-b border-border-subtle flex items-center justify-between gap-3 bg-surface-muted/30">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-surface-muted text-brand-primary border border-border-default">
                            <x-ui.icon name="file-text" size="md" />
                        </span>
                        <div class="min-w-0">
                            <h3 class="text-sm sm:text-base font-bold text-text-primary leading-tight">Rekam Kondisi &amp; Karakteristik Kulit</h3>
                            <p class="text-xs text-text-muted mt-0.5">Panduan personalisasi tindakan dokter &amp; beautician</p>
                        </div>
                    </div>
                    <button 
                        type="button" 
                        @click="profileTab = 'medical'; profileModalOpen = true"
                        class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-border-default bg-surface text-xs sm:text-sm font-semibold text-brand-primary hover:bg-surface-muted hover:border-brand-primary/30 transition-colors cursor-pointer"
                    >
                        <x-ui.icon name="edit" size="xs" />
                        <span>Perbarui</span>
                    </button>
                </div>

                {{-- Content Grid --}}
                <div class="p-4 sm:p-5 space-y-3.5">
                    <div class="grid grid-cols-2 gap-3 sm:gap-4">
                        <div class="p-3 rounded-lg bg-surface-muted/60 border border-border-subtle">
                            <p class="text-xs sm:text-xs font-bold uppercase tracking-wider text-text-muted">Tipe Kulit</p>
                            <p class="mt-1 text-sm sm:text-base font-bold text-text-primary">
                                {{ $authUser?->skin_type ?: 'Belum diisi' }}
                            </p>
                        </div>
                        <div class="p-3 rounded-lg bg-surface-muted/60 border border-border-subtle">
                            <p class="text-xs sm:text-xs font-bold uppercase tracking-wider text-text-muted">Kondisi Utama</p>
                            <p class="mt-1 text-sm sm:text-base font-bold text-text-primary truncate" title="{{ $authUser?->skin_condition }}">
                                {{ $authUser?->skin_condition ?: 'Belum diisi' }}
                            </p>
                        </div>
                    </div>

                    {{-- Keluhan Kulit --}}
                    <div class="p-3 sm:p-3.5 rounded-lg border border-border-subtle bg-surface">
                        <p class="text-xs sm:text-xs font-bold uppercase tracking-wider text-text-muted flex items-center gap-1.5">
                            <x-ui.icon name="info" size="xs" class="text-brand-secondary" />
                            <span>Keluhan Kulit Saat Ini</span>
                        </p>
                        @if($authUser?->complaint)
                            <p class="mt-1.5 text-xs sm:text-sm text-text-primary leading-relaxed">
                                {{ $authUser->complaint }}
                            </p>
                        @else
                            <p class="mt-1.5 text-xs text-text-muted italic">
                                Belum ada keluhan khusus yang dicatat.
                            </p>
                        @endif
                    </div>

                    {{-- Riwayat Alergi (Penting untuk keselamatan medis pasien) --}}
                    @if($authUser?->allergy)
                        <div class="p-3 sm:p-3.5 rounded-lg border border-border-subtle bg-surface">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs sm:text-xs font-bold uppercase tracking-wider text-text-muted flex items-center gap-1.5">
                                    <x-ui.icon name="alert-circle" size="xs" class="text-danger/70" />
                                    <span>Riwayat Alergi (Obat / Kosmetik)</span>
                                </p>
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-danger-subtle text-danger border border-danger/20">
                                    Perlu Perhatian
                                </span>
                            </div>
                            <p class="mt-1.5 text-xs sm:text-sm text-text-primary leading-relaxed font-medium">
                                {{ $authUser->allergy }}
                            </p>
                        </div>
                    @else
                        <div class="p-3 sm:p-3.5 rounded-lg border border-border-subtle bg-surface">
                            <p class="text-xs sm:text-xs font-bold uppercase tracking-wider text-text-muted flex items-center gap-1.5">
                                <x-ui.icon name="shield-check" size="xs" class="text-success" />
                                <span>Riwayat Alergi</span>
                            </p>
                            <p class="mt-1.5 text-xs text-text-muted italic">
                                Tidak ada riwayat alergi yang dicatat.
                            </p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- ======================================================== --}}
        {{-- 4. PENGATURAN & KEAMANAN AKUN PASIEN                      --}}
        {{-- ======================================================== --}}
        <div class="space-y-3">
            <h2 class="text-xs sm:text-sm font-bold uppercase tracking-wider text-text-primary/75 px-1">
                Pengaturan &amp; Keamanan Akun
            </h2>
            
            <div class="divide-y divide-border-default rounded-lg border border-border-default bg-surface-raised overflow-hidden shadow-none">
                {{-- Baris Data Pribadi & Kontak --}}
                <button 
                    type="button" 
                    @click="profileTab = 'personal'; profileModalOpen = true"
                    class="w-full flex items-center justify-between p-4 sm:p-5 text-left transition-colors hover:bg-surface-muted/60 group cursor-pointer min-h-[64px]"
                >
                    <div class="flex items-start gap-3.5 sm:gap-4 min-w-0 pr-2">
                        <span class="flex h-11 w-11 sm:h-12 sm:w-12 shrink-0 items-center justify-center rounded-lg bg-surface-muted text-brand-primary border border-border-default group-hover:border-brand-primary/30 transition-colors">
                            <x-ui.icon name="user" size="md" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm sm:text-base font-bold text-text-primary group-hover:text-brand-primary transition-colors">Data Pribadi &amp; Kontak</p>
                            <p class="mt-0.5 text-xs sm:text-sm text-text-secondary leading-normal">
                                {{ $authUser?->phone ?? 'Nomor WhatsApp belum diatur' }} &bull; {{ $authUser?->occupation ?? 'Pekerjaan belum diatur' }}
                            </p>
                            @if($authUser?->address)
                                <div class="mt-1 flex items-start gap-1 text-xs text-text-secondary/90 leading-relaxed">
                                    <x-ui.icon name="map-pin" size="xs" class="shrink-0 mt-0.5 text-brand-secondary" />
                                    <span class="italic">{{ $authUser->address }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-1 shrink-0 text-xs sm:text-sm font-semibold text-brand-primary">
                        <span class="hidden sm:inline">Ubah</span>
                        <x-ui.icon name="chevron-right" size="sm" class="text-text-muted group-hover:text-brand-primary group-hover:translate-x-0.5 transition-all" />
                    </div>
                </button>

                {{-- Baris Keamanan & Sandi --}}
                <a 
                    href="{{ route('account.security') }}"
                    class="w-full flex items-center justify-between p-4 sm:p-5 text-left transition-colors hover:bg-surface-muted/60 group cursor-pointer min-h-[64px]"
                >
                    <div class="flex items-start gap-3.5 sm:gap-4 min-w-0 pr-2">
                        <span class="flex h-11 w-11 sm:h-12 sm:w-12 shrink-0 items-center justify-center rounded-lg bg-surface-muted text-brand-primary border border-border-default group-hover:border-brand-primary/30 transition-colors">
                            <x-ui.icon name="lock" size="md" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-sm sm:text-base font-bold text-text-primary group-hover:text-brand-primary transition-colors">Keamanan &amp; Kata Sandi</p>
                            <p class="mt-0.5 text-xs sm:text-sm text-text-secondary leading-normal">Ubah kata sandi dan lindungi keamanan akses akun portal Anda</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-1 shrink-0 text-xs sm:text-sm font-semibold text-brand-primary">
                        <span class="hidden sm:inline">Buka</span>
                        <x-ui.icon name="chevron-right" size="sm" class="text-text-muted group-hover:text-brand-primary group-hover:translate-x-0.5 transition-all" />
                    </div>
                </a>
            </div>
        </div>

        {{-- ======================================================== --}}
        {{-- 5. TOMBOL LOGOUT                                          --}}
        {{-- ======================================================== --}}
        <div class="pt-2 flex justify-center">
            <form method="POST" action="{{ route('logout') }}" class="w-full sm:w-auto">
                @csrf
                <button
                    type="submit"
                    class="w-full sm:w-auto min-h-[46px] inline-flex items-center justify-center gap-2 rounded-lg border border-danger/30 bg-danger-subtle px-6 py-2.5 text-sm font-semibold text-danger transition-colors hover:bg-danger/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger cursor-pointer"
                >
                    <x-ui.icon name="log-out" size="xs" />
                    <span>Keluar dari Akun</span>
                </button>
            </form>
        </div>

        {{-- ======================================================== --}}
        {{-- MODAL POPUP: EDIT PROFIL & DATA PASIEN                     --}}
        {{-- ======================================================== --}}
        <div 
            x-show="profileModalOpen" 
            x-cloak 
            @keydown.escape.window="profileModalOpen = false"
            class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto p-4 bg-brand-primary/80"
            role="dialog"
            aria-modal="true"
            aria-labelledby="profile-edit-modal-title"
            x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
        >
            <div 
                @click.outside="profileModalOpen = false"
                class="bg-surface-raised rounded-lg max-w-2xl w-full max-h-[90dvh] flex flex-col overflow-hidden shadow-overlay border border-border-default"
                x-transition:enter="ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-2 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="ease-in duration-150"
                x-transition:leave-start="opacity-100 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-2 sm:scale-95"
            >
                {{-- Modal Header --}}
                <div class="px-6 py-4.5 border-b border-border-default flex items-center justify-between bg-surface-raised shrink-0">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-brand-primary/10 text-brand-primary border border-brand-primary/20">
                            <x-ui.icon name="edit" size="sm" />
                        </span>
                        <div>
                            <h3 id="profile-edit-modal-title" class="text-base sm:text-lg font-bold text-text-primary font-sans">Ubah Data Profil Pasien</h3>
                            <p class="text-xs sm:text-sm text-text-secondary font-sans mt-0.5">Perbarui informasi kontak dan riwayat medis kulit Anda</p>
                        </div>
                    </div>
                    <button 
                        type="button" 
                        @click="profileModalOpen = false"
                        class="text-text-muted hover:text-text-primary p-2 rounded-lg transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary min-h-[44px] min-w-[44px] flex items-center justify-center"
                        aria-label="Tutup"
                    >
                        <x-ui.icon name="x" size="sm" />
                    </button>
                </div>

                {{-- Modal Tab Navigation (D8 Underline Tabs) --}}
                <div class="flex border-b border-border-default px-6 bg-surface-raised shrink-0">
                    <button 
                        type="button" 
                        @click="profileTab = 'personal'"
                        class="min-h-[46px] py-3 px-5 text-sm font-semibold border-b-2 transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary"
                        :class="profileTab === 'personal' ? 'border-brand-primary text-text-primary font-bold' : 'border-transparent text-text-secondary hover:text-text-primary'"
                    >
                        Data Pribadi
                    </button>
                    <button 
                        type="button" 
                        @click="profileTab = 'medical'"
                        class="min-h-[46px] py-3 px-5 text-sm font-semibold border-b-2 transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary"
                        :class="profileTab === 'medical' ? 'border-brand-primary text-text-primary font-bold' : 'border-transparent text-text-secondary hover:text-text-primary'"
                    >
                        Kondisi Kulit &amp; Medis
                    </button>
                </div>

                {{-- Modal Body Form --}}
                <form id="edit-profile-form" method="POST" action="{{ route('customer.profile.update') }}" enctype="multipart/form-data" class="flex-1 overflow-y-auto p-6 space-y-5">
                    @csrf
                    @method('PUT')

                    <input type="hidden" name="remove_avatar" :value="removeAvatar ? '1' : '0'">

                    {{-- TAB 1: DATA PRIBADI --}}
                    <div x-show="profileTab === 'personal'" class="space-y-4.5">
                        {{-- Avatar Upload Section --}}
                        <div class="flex items-center gap-4.5 p-4 rounded-lg bg-surface-muted border border-border-subtle">
                            <div class="relative shrink-0">
                                <template x-if="avatarPreview">
                                    <img :src="avatarPreview" alt="Foto Profil" class="w-18 h-18 sm:w-20 sm:h-20 rounded-lg object-cover border-2 border-border-default bg-surface shadow-none" decoding="async" />
                                </template>
                                <template x-if="!avatarPreview">
                                    <div class="w-18 h-18 sm:w-20 sm:h-20 rounded-lg bg-surface border-2 border-border-default flex items-center justify-center font-bold text-2xl text-brand-primary font-sans shadow-none">
                                        {{ strtoupper(substr($authUser?->name ?? 'P', 0, 1)) }}
                                    </div>
                                </template>
                            </div>
                            <div class="space-y-1.5 flex-1 min-w-0">
                                <label for="avatar_upload_input" class="text-sm font-bold text-text-primary block cursor-pointer">
                                    Unggah Foto Profil Baru
                                </label>
                                <div class="flex flex-wrap items-center gap-2">
                                    <input 
                                        id="avatar_upload_input"
                                        type="file" 
                                        name="avatar" 
                                        accept="image/jpeg,image/png,image/jpg,image/webp"
                                        @change="handleAvatarChange($event)"
                                        class="text-xs sm:text-sm text-text-secondary file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-brand-primary file:text-text-inverse hover:file:bg-brand-primary/90 cursor-pointer max-w-full"
                                    />
                                    <button
                                        type="button"
                                        x-show="avatarPreview"
                                        x-cloak
                                        @click="removeAvatar = true; avatarPreview = ''; avatarError = ''; const inp = document.getElementById('avatar_upload_input'); if (inp) inp.value = '';"
                                        class="inline-flex min-h-[40px] items-center gap-1.5 rounded-md border border-danger/30 bg-danger-subtle px-3 py-1.5 text-xs font-semibold text-danger hover:bg-danger/10 transition-colors cursor-pointer"
                                        title="Hapus Foto Profil"
                                    >
                                        <x-ui.icon name="trash" size="xs" />
                                        <span>Hapus Foto</span>
                                    </button>
                                </div>
                                <p class="text-xs text-text-muted">JPG, PNG, atau WebP maks 20 MB.</p>
                                <p x-show="avatarError" x-text="avatarError" class="text-xs text-danger font-medium mt-1" role="alert"></p>
                            </div>
                        </div>

                        {{-- Input Fields --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="text-xs sm:text-sm font-semibold text-text-primary block mb-1.5">Nama Lengkap <span class="text-danger">*</span></label>
                                <x-ui.input type="text" name="name" value="{{ old('name', $authUser?->name) }}" required />
                            </div>
                            <div>
                                <label class="text-xs sm:text-sm font-semibold text-text-primary block mb-1.5">Jenis Kelamin</label>
                                <select name="gender" class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg border border-border-default text-base sm:text-sm bg-surface text-text-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-secondary">
                                    <option value="">Pilih Jenis Kelamin</option>
                                    <option value="female" {{ old('gender', $authUser?->gender) === 'female' ? 'selected' : '' }}>Perempuan</option>
                                    <option value="male" {{ old('gender', $authUser?->gender) === 'male' ? 'selected' : '' }}>Laki-laki</option>
                                    <option value="other" {{ old('gender', $authUser?->gender) === 'other' ? 'selected' : '' }}>Lainnya</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs sm:text-sm font-semibold text-text-primary block mb-1.5">Alamat Email <span class="text-danger">*</span></label>
                                <x-ui.input type="email" name="email" value="{{ old('email', $authUser?->email) }}" required />
                            </div>
                            <div>
                                <label class="text-xs sm:text-sm font-semibold text-text-primary block mb-1.5">Nomor WhatsApp <span class="text-danger">*</span></label>
                                <x-ui.input type="text" name="phone" value="{{ old('phone', $authUser?->phone) }}" required placeholder="08xxxxxxxxxx" />
                            </div>
                            <div>
                                <x-ui.date-picker 
                                    name="birthdate" 
                                    label="Tanggal Lahir"
                                    mode="birthdate" 
                                    value="{{ old('birthdate', $authUser?->birthdate ? $authUser->birthdate->format('Y-m-d') : '') }}" 
                                    placeholder="Pilih tanggal lahir..."
                                />
                            </div>
                            <div>
                                <label class="text-xs sm:text-sm font-semibold text-text-primary block mb-1.5">Pekerjaan / Aktivitas</label>
                                <x-ui.input type="text" name="occupation" value="{{ old('occupation', $authUser?->occupation) }}" placeholder="Contoh: Entrepreneur, Karyawan" />
                            </div>
                            <div class="sm:col-span-2">
                                <label class="text-xs sm:text-sm font-semibold text-text-primary block mb-1.5">Alamat Domisili</label>
                                <x-ui.textarea name="address" rows="2" :value="old('address', $authUser?->address)" placeholder="Alamat lengkap tempat tinggal" />
                            </div>
                        </div>
                    </div>

                    {{-- TAB 2: KONDISI KULIT & MEDIS (BLR-09) --}}
                    <div x-show="profileTab === 'medical'" class="space-y-4.5">
                        <div class="p-4 rounded-lg bg-surface-muted border border-border-default text-xs sm:text-sm text-text-secondary font-sans leading-relaxed">
                            Data kondisi kulit membantu tim medis D'AEsthetic Clinic memberikan rekomendasi tindakan yang tepat dan aman sesuai karakteristik kulit Anda.
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="text-xs sm:text-sm font-semibold text-text-primary block mb-1.5">Tipe Kulit</label>
                                <select name="skin_type" class="w-full min-h-[44px] px-3.5 py-2.5 rounded-lg border border-border-default text-base sm:text-sm bg-surface text-text-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-secondary">
                                    <option value="">Pilih Tipe Kulit</option>
                                    <option value="Normal" {{ old('skin_type', $authUser?->skin_type) === 'Normal' ? 'selected' : '' }}>Normal</option>
                                    <option value="Kering" {{ old('skin_type', $authUser?->skin_type) === 'Kering' ? 'selected' : '' }}>Kering (Dry)</option>
                                    <option value="Berminyak" {{ old('skin_type', $authUser?->skin_type) === 'Berminyak' ? 'selected' : '' }}>Berminyak (Oily)</option>
                                    <option value="Kombinasi" {{ old('skin_type', $authUser?->skin_type) === 'Kombinasi' ? 'selected' : '' }}>Kombinasi (Combination)</option>
                                    <option value="Sensitif" {{ old('skin_type', $authUser?->skin_type) === 'Sensitif' ? 'selected' : '' }}>Sensitif (Sensitive)</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs sm:text-sm font-semibold text-text-primary block mb-1.5">Kondisi Utama Kulit</label>
                                <x-ui.input type="text" name="skin_condition" value="{{ old('skin_condition', $authUser?->skin_condition) }}" placeholder="Contoh: Berjerawat, Flek Hitam, Dehidrasi" />
                            </div>
                            <div class="sm:col-span-2">
                                <label class="text-xs sm:text-sm font-semibold text-text-primary block mb-1.5">Keluhan Kulit Saat Ini</label>
                                <x-ui.textarea name="complaint" rows="2" placeholder="Tuliskan keluhan atau tujuan perawatan kulit Anda..." :value="old('complaint', $authUser?->complaint)" />
                            </div>
                            <div class="sm:col-span-2">
                                <label class="text-xs sm:text-sm font-semibold text-text-primary block mb-1.5">Riwayat Alergi (Obat / Kosmetik)</label>
                                <x-ui.textarea name="allergy" rows="2" placeholder="Contoh: Alergi alkohol, anestesi topikal, antibiotik tertentu..." :value="old('allergy', $authUser?->allergy)" />
                            </div>
                        </div>
                    </div>
                </form>

                {{-- Modal Footer --}}
                <div class="px-6 py-4 border-t border-border-default bg-surface-muted flex items-center justify-between shrink-0">
                    <button 
                        type="button" 
                        @click="profileModalOpen = false"
                        class="min-h-[44px] px-5 py-2.5 rounded-lg text-sm font-semibold text-text-secondary bg-surface border border-border-default hover:bg-surface-muted transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary"
                    >
                        Batal
                    </button>
                    <x-ui.button 
                        variant="primary" 
                        size="md"
                        type="submit" 
                        form="edit-profile-form"
                        iconLeft="check"
                        class="min-h-[44px] font-bold text-sm px-5"
                    >
                        Simpan Perubahan
                    </x-ui.button>
                </div>
            </div>
        </div>
    </div>
@endsection
