@extends('layouts.admin')

@section('content')
    @if(session('success'))
        <div class="mb-4 p-3 bg-success-subtle border border-success/30 text-success rounded-lg text-xs font-medium">
            {{ session('success') }}
        </div>
    @endif
    @if(session('temp_password'))
        <div class="mb-4 p-4 bg-warning-subtle border border-warning/30 text-warning rounded-lg text-xs space-y-1">
            <strong>Password Sementara Dibuat:</strong>
            <div class="font-mono text-sm font-bold select-all bg-surface-raised px-3 py-1 rounded border border-warning/30 inline-block">{{ session('temp_password') }}</div>
            @php
                $clinicName = $clinicContact['name'] ?? \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic");
                $resetPhone = \App\Support\WhatsAppHelper::formatPhone($user->phone ?? '');
                $resetMessage = "Halo {$user->name}, password akun {$clinicName} Anda telah direset oleh admin. Password sementara Anda adalah: ".session('temp_password')."\n\nSilakan login dan buat password baru Anda.";
            @endphp
            @if($resetPhone !== '')
                <x-ui.button variant="whatsapp" size="xs" :href="\App\Support\WhatsAppHelper::makeUrl($resetPhone, $resetMessage)" target="_blank" icon="whatsapp">
                    Kirim via WhatsApp
                </x-ui.button>
            @endif
            <p class="text-xs text-warning">Berikan password sementara ini kepada pasien. Pasien diwajibkan mengubah kata sandi baru saat pertama kali login.</p>
        </div>
    @endif
    @if(session('error'))
        <div class="mb-4 p-3 bg-danger-subtle border border-danger/30 text-danger rounded-lg text-xs font-medium">
            {{ session('error') }}
        </div>
    @endif

    <div 
        x-data="{
            activeTab: 'history', // 'history' | 'points' | 'referrals'
            availablePoints: {{ $member->availablePoints }},
            currentTier: '{{ $member->tier }}',
            showAdjustModal: false,
            adjustType: 'add',
            adjustAmount: 100,
            adjustReason: '',
            adjustAffectLifetime: false,
            showMedicalProfileModal: false,
            showExtendTierModal: false,
            extendMonths: {{ (int) \App\Models\Setting::getTierRetentionMonths() }},
            extendReason: ''
        }"
        class="max-w-6xl mx-auto space-y-6"
    >
        <!-- Combined customer and membership profile navigation -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <a href="{{ $backRoute }}" class="inline-flex items-center text-xs font-semibold text-text-secondary hover:text-text-primary gap-1.5 mb-2 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                    </svg>
                    <span>{{ $backLabel }}</span>
                </a>
                <div class="flex items-center gap-3">
                    <h1 class="text-2xl font-sans font-bold text-text-primary">{{ $member->name }}</h1>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-sm text-xs font-semibold border {{ $member->tierBadge ?? 'bg-warning-subtle text-warning border-warning/30' }}">
                        Tier {{ $member->tier ?? 'Bronze' }}
                    </span>
                </div>
                <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-text-secondary">
                    <span class="font-semibold text-text-secondary">Kontak Pasien:</span>
                    <span>{{ $member->phone ?: 'Nomor telepon belum diisi' }}</span>
                    <span class="hidden sm:inline" aria-hidden="true">•</span>
                    <span>{{ $member->email ?: 'Email belum diisi' }}</span>
                    <x-admin.status-badge :status="$member->status" />
                </div>
            </div>

            <!-- Header Quick Actions -->
            <div class="flex flex-wrap items-center gap-2">
                @if(auth()->user()?->isOwner())
                    <form method="POST" action="{{ route('admin.customers.toggle-status', $member->id) }}" data-confirm="{{ $member->status === 'Active' ? 'Nonaktifkan akun member ini? Riwayat treatment dan poin tetap tersimpan.' : 'Aktifkan kembali akun member ini?' }}" data-confirm-variant="{{ $member->status === 'Active' ? 'warning' : 'success' }}" data-confirm-title="{{ $member->status === 'Active' ? 'Nonaktifkan Member?' : 'Aktifkan Member?' }}" data-confirm-btn="{{ $member->status === 'Active' ? 'Nonaktifkan' : 'Aktifkan' }}" data-confirm-icon="{{ $member->status === 'Active' ? 'alert-triangle' : 'shield-check' }}">
                        @csrf
                        @method('PATCH')
                        <x-ui.button :variant="$member->status === 'Active' ? 'danger-soft' : 'success-soft'" size="sm" type="submit">
                            {{ $member->status === 'Active' ? 'Nonaktifkan Member' : 'Aktifkan Member' }}
                        </x-ui.button>
                    </form>
                @endif
                @if (!empty($member->phone))
                    <x-ui.button 
                        variant="whatsapp" 
                        size="sm" 
                        :href="\App\Support\WhatsAppHelper::makeUrl($member->phone, 'Halo ' . $member->name . ', terima kasih telah menjadi member setia D\'AEsthetic Clinic!')" 
                        target="_blank"
                        icon="whatsapp"
                    >
                        WhatsApp
                    </x-ui.button>
                @else
                    <x-ui.button 
                        variant="secondary" 
                        size="sm" 
                        disabled
                        title="Nomor WhatsApp tidak tersedia"
                    >
                        No WhatsApp
                    </x-ui.button>
                @endif
                <form method="POST" action="{{ route('admin.customers.reset-password', $member->id) }}" class="inline" data-confirm="Buat kata sandi sementara untuk member ini? Password lama akan di-reset." data-confirm-variant="warning" data-confirm-title="Reset Password Member?" data-confirm-btn="Reset Password" data-confirm-icon="lock">
                    @csrf
                    <x-ui.button 
                        variant="secondary" 
                        size="sm" 
                        type="submit"
                    >
                        Reset Password
                    </x-ui.button>
                </form>
            </div>
        </div>

        <!-- 1. Grid: Digital Member Card & Summary Info -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Luxury Digital Member Card (Sesuai Spesifikasi Fase 13) -->
            <div class="relative overflow-hidden rounded-lg p-6 shadow-none text-white flex flex-col justify-between aspect-[1.6/1] bg-surface-inverse border border-border-default">
                <!-- Watermark Background Logo -->
                <div class="absolute -right-8 -bottom-8 opacity-10 pointer-events-none">
                    <svg class="w-56 h-56 text-white" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 2L15.09 8.26L22 9.27L17 14.14L18.18 21.02L12 17.77L5.82 21.02L7 14.14L2 9.27L8.91 8.26L12 2Z"></path>
                    </svg>
                </div>

                <div class="relative z-10 flex items-center justify-between">
                    <div>
                        <span class="text-xs tracking-widest uppercase font-sans text-brand-primary">D'AEsthetic Loyalty</span>
                        <h3 class="text-sm font-sans font-bold tracking-tight text-white">Privilege Member</h3>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-sm text-xs font-bold tracking-wider uppercase bg-warning-subtle text-warning border border-warning/30" x-text="currentTier">
                        {{ $member->tier }}
                    </span>
                </div>

                <div class="relative z-10 my-4">
                    <p class="text-xs text-text-secondary tracking-wider">Member ID</p>
                    <p class="text-lg font-mono font-bold tracking-widest text-text-inverse">{{ $member->memberId }}</p>
                </div>

                <div class="relative z-10 flex items-end justify-between border-t border-white/15 pt-3">
                    <div>
                        <p class="text-xs uppercase tracking-wider text-text-secondary">Cardholder</p>
                        <p class="text-xs font-bold text-white tracking-wide">{{ $member->name }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-xs uppercase tracking-wider text-text-secondary">Poin & Masa Aktif</p>
                        <p class="text-xs font-bold text-warning font-mono" x-text="availablePoints.toLocaleString() + ' Poin'">{{ number_format($member->availablePoints) }} Poin</p>
                        <span class="text-xs text-text-secondary block font-mono">Exp: {{ $user->points_expire_at?->format('d/m/Y') ?? '-' }}</span>
                    </div>
                </div>
            </div>

            <!-- Member Key Metrics & Operational Actions -->
            <div class="lg:col-span-2 bg-surface-raised rounded-lg border border-border-default p-6 shadow-none flex flex-col justify-between space-y-6">
                <div>
                    <div class="flex items-center justify-between pb-3 border-b border-border-default">
                        <h3 class="text-sm font-sans font-bold text-text-primary">Rincian Akun & Saldo Loyalty</h3>
                        <span class="text-xs text-text-secondary">Bergabung sejak: <strong class="text-text-primary">{{ $member->joinedAt ?? '12 Januari 2025' }}</strong></span>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 pt-4 text-xs">
                        <div class="p-3 bg-surface-muted rounded-lg border border-border-default">
                            <span class="text-text-secondary block text-xs">Available Points:</span>
                            <strong class="text-base font-sans font-bold text-text-primary font-mono" x-text="availablePoints.toLocaleString()">{{ number_format($member->availablePoints ?? 0) }}</strong>
                            <span class="text-xs text-text-secondary block mt-0.5">Dapat ditukarkan</span>
                        </div>

                        <div class="p-3 bg-surface-muted rounded-lg border border-border-default">
                            <span class="text-text-secondary block text-xs">Lifetime Points:</span>
                            <strong class="text-base font-sans font-bold text-text-primary font-mono">{{ number_format($member->lifetimePoints ?? 0) }}</strong>
                            <span class="text-xs text-text-secondary block mt-0.5">Seumur hidup</span>
                        </div>

                        <div class="p-3 bg-surface-muted rounded-lg border border-border-default">
                            <span class="text-text-secondary block text-xs">Masa Aktif Poin:</span>
                            <strong class="text-xs font-semibold text-success font-mono block">{{ $user->points_expire_at?->translatedFormat('d M Y') ?? 'Belum ada masa aktif' }}</strong>
                            <span class="text-xs text-success block mt-0.5 font-medium">Auto-extend aktif</span>
                        </div>

                        <div class="p-3 bg-surface-muted rounded-lg border border-border-default">
                            <span class="text-text-secondary block text-xs">Kode Referral:</span>
                            <strong class="text-sm font-mono font-bold text-text-primary">{{ $member->referralCode ?: '-' }}</strong>
                            <span class="text-xs text-text-secondary block mt-0.5">{{ $member->referralCount }} teman terdaftar</span>
                            <span class="text-xs text-text-secondary block">{{ $member->referralSource }}</span>
                        </div>

                        <div class="p-3 bg-surface-muted rounded-lg border border-border-default">
                            <span class="text-text-secondary block text-xs">Kunjungan Terakhir:</span>
                            <strong class="text-xs font-semibold text-text-primary">{{ $member->lastTreatment }}</strong>
                            <span class="text-xs text-text-secondary block mt-0.5">{{ $member->lastTreatmentDate ?? 'Belum ada treatment selesai' }}</span>
                        </div>
                    </div>

                    @if(!empty($tierRetention['applicable']))
                        <div class="mt-4 p-3.5 rounded-lg bg-surface-muted border border-border-default space-y-2 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-bold text-text-primary">Retensi &amp; Masa Berlaku Tier {{ $member->tier }}</span>
                                <span class="font-mono font-semibold text-text-secondary">
                                    Berlaku s/d {{ $tierRetention['expires_formatted'] ?? '-' }}
                                    ({{ $tierRetention['is_qualified'] ? 'Target Tercapai' : 'Sisa Rp ' . number_format($tierRetention['remaining_spend'], 0, ',', '.') }})
                                </span>
                            </div>
                            <div class="w-full bg-surface-raised rounded-full h-2.5 overflow-hidden p-0.5 border border-border-default">
                                <div class="{{ $tierRetention['is_qualified'] ? 'bg-success' : 'bg-brand-secondary' }} h-1.5 rounded-full" style="width: {{ $tierRetention['percentage'] }}%"></div>
                            </div>
                            <div class="flex items-center justify-between text-xs text-text-secondary font-mono">
                                <span>Belanja Periode Ini: <strong class="text-text-primary">Rp {{ number_format($tierRetention['current_spend'], 0, ',', '.') }}</strong></span>
                                <span>Target: <strong class="text-text-primary">Rp {{ number_format($tierRetention['min_spend'], 0, ',', '.') }}</strong> ({{ $tierRetention['percentage'] }}%)</span>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Action Controls: Adjust Point & Change Tier & Extend Expiry -->
                <div class="p-4 bg-surface-muted/70 rounded-lg border border-border-default flex flex-wrap items-center justify-between gap-3 text-xs">
                    <div class="space-y-0.5">
                        <span class="font-bold text-text-primary">Tindakan Admin Keanggotaan:</span>
                        <p class="text-xs text-text-secondary">Masa aktif poin otomatis diperpanjang setiap pasien treatment, atau perpanjang manual jika diperlukan.</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if(auth()->user()?->isOwner() && !empty($tierRetention['enabled']) && strtolower((string) $member->tier) !== 'bronze')
                            <button
                                type="button"
                                @click="showExtendTierModal = true"
                                class="px-3.5 py-2 rounded-sm text-xs font-semibold bg-surface-raised border border-border-default text-text-primary hover:bg-surface-muted shadow-none transition-colors cursor-pointer inline-flex items-center gap-1.5"
                            >
                                <x-ui.icon name="calendar" size="xs" />
                                <span>Perpanjang Tier Manual</span>
                            </button>
                        @endif
                        <button 
                            type="button" 
                            @click="showAdjustModal = true"
                            class="px-3.5 py-2 rounded-sm text-xs font-semibold bg-brand-primary text-text-inverse hover:bg-brand-primary-hover shadow-none transition-colors cursor-pointer inline-flex items-center gap-1.5"
                        >
                            <x-ui.icon name="award" size="xs" />
                            <span>Penyesuaian Poin Manual</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Profil Medis & Riwayat Kulit Pasien (Customer Self-Reported & Clinical) -->
        <div class="bg-surface-raised rounded-lg border border-border-default p-6 shadow-none space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 border-b border-border-default gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-surface-muted text-brand-primary border border-border-default flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-sans font-bold text-text-primary">Profil Medis & Riwayat Kulit Pasien</h3>
                            <span class="px-2 py-0.5 rounded-sm text-xs font-bold bg-surface-muted text-text-secondary uppercase">Rekam Kulit Pasien</span>
                        </div>
                        <p class="text-xs text-text-secondary">Data kondisi kulit yang diisi mandiri oleh pasien saat pendaftaran dan catatan evaluasi dokter.</p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <button 
                        type="button" 
                        @click="showMedicalProfileModal = true"
                        class="px-3.5 py-2 rounded-lg text-xs font-semibold bg-surface-raised border border-border-default text-text-primary hover:bg-surface-muted shadow-none transition-colors inline-flex items-center gap-1.5 cursor-pointer"
                    >
                        <svg class="w-3.5 h-3.5 text-text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path>
                        </svg>
                        <span>Edit Profil Medis Pasien</span>
                    </button>
                </div>
            </div>

            <!-- Medical Details Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                <!-- Tipe Kulit -->
                <div class="p-3.5 bg-surface-muted/70 rounded-lg border border-border-default">
                    <span class="text-text-secondary block text-xs font-medium">Tipe Kulit:</span>
                    <div class="mt-1 flex items-center gap-2">
                        @if($user->skin_type)
                            <span class="px-2.5 py-0.5 rounded-sm text-xs font-semibold bg-surface-muted text-brand-primary border border-border-default">
                                {{ $user->skin_type }}
                            </span>
                        @else
                            <span class="text-text-secondary italic">Belum diisi</span>
                        @endif
                    </div>
                </div>

                <!-- Kondisi Utama Kulit -->
                <div class="p-3.5 bg-surface-muted/70 rounded-lg border border-border-default">
                    <span class="text-text-secondary block text-xs font-medium">Kondisi Utama Kulit:</span>
                    <strong class="text-text-primary block mt-1 font-semibold">{{ $user->skin_condition ?: 'Belum ada catatan' }}</strong>
                </div>

                <!-- Keluhan Kulit Saat Ini -->
                <div class="p-3.5 bg-surface-muted/70 rounded-lg border border-border-default">
                    <span class="text-text-secondary block text-xs font-medium">Keluhan Utama Pasien:</span>
                    <p class="text-text-primary mt-1 line-clamp-2">{{ $user->complaint ?: 'Tidak ada keluhan yang dicatat' }}</p>
                </div>

                <!-- Riwayat Alergi -->
                <div class="p-3.5 rounded-lg border {{ $user->allergy ? 'bg-danger-subtle border-danger/30' : 'bg-surface-muted/70 border-border-default' }}">
                    <span class="block text-xs font-medium {{ $user->allergy ? 'text-danger' : 'text-text-secondary' }}">Riwayat Alergi:</span>
                    <div class="mt-1 flex items-center gap-1.5">
                        @if($user->allergy)
                            <svg class="w-4 h-4 text-danger shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                            </svg>
                            <span class="font-bold text-danger text-xs">{{ $user->allergy }}</span>
                        @else
                            <span class="text-success font-medium">Tidak ada alergi obat / kosmetik</span>
                        @endif
                    </div>
                </div>
            </div>

            @if($user->medical_history || $user->current_medication || $user->clinical_notes || $user->internal_notes)
                <div class="pt-2 border-t border-border-default grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    @if($user->medical_history)
                        <div class="p-3 bg-surface-muted/50 rounded-lg">
                            <span class="text-xs font-semibold text-text-secondary block">Riwayat Medis / Penyakit:</span>
                            <span class="text-text-primary mt-0.5 block">{{ $user->medical_history }}</span>
                        </div>
                    @endif
                    @if($user->current_medication)
                        <div class="p-3 bg-surface-muted/50 rounded-lg">
                            <span class="text-xs font-semibold text-text-secondary block">Obat yang Sedang Digunakan:</span>
                            <span class="text-text-primary mt-0.5 block">{{ $user->current_medication }}</span>
                        </div>
                    @endif
                    @if($user->clinical_notes)
                        <div class="p-3 bg-warning-subtle border border-warning/30 rounded-lg">
                            <span class="text-xs font-semibold text-warning block">Catatan Dokter (Internal):</span>
                            <span class="text-warning mt-0.5 block">{{ $user->clinical_notes }}</span>
                        </div>
                    @endif
                    @if($user->internal_notes)
                        <div class="p-3 bg-warning-subtle border border-warning/30 rounded-lg">
                            <span class="text-xs font-semibold text-warning block">Catatan Internal Klinik:</span>
                            <span class="text-warning mt-0.5 block">{{ $user->internal_notes }}</span>
                        </div>
                    @endif
                </div>
            @endif
        </div>

        <!-- 3. Tabs Modular Detail: Rekam Medis & Before-After, Treatment History, Point History, Referral -->
        <div class="bg-surface-raised rounded-lg border border-border-default shadow-none overflow-hidden">
            <!-- Tab Headers -->
            <div class="flex items-center border-b border-border-default bg-surface-muted/60 px-6 gap-2 text-xs font-semibold overflow-x-auto">

                <button 
                    type="button" 
                    @click="activeTab = 'history'" 
                    :class="activeTab === 'history' ? 'border-border-default text-text-primary bg-surface-raised shadow-none' : 'border-transparent text-text-secondary hover:text-text-primary'"
                    class="py-3 px-4 border-b-2 rounded-t-lg transition-colors flex items-center gap-1.5 shrink-0"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span>Treatment History ({{ count($treatmentHistory) }})</span>
                </button>

                <button 
                    type="button" 
                    @click="activeTab = 'points'" 
                    :class="activeTab === 'points' ? 'border-border-default text-text-primary bg-surface-raised shadow-none' : 'border-transparent text-text-secondary hover:text-text-primary'"
                    class="py-3 px-4 border-b-2 rounded-t-lg transition-colors flex items-center gap-1.5 shrink-0"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span>Point History</span>
                </button>


                <button 
                    type="button" 
                    @click="activeTab = 'referrals'" 
                    :class="activeTab === 'referrals' ? 'border-border-default text-text-primary bg-surface-raised shadow-none' : 'border-transparent text-text-secondary hover:text-text-primary'"
                    class="py-3 px-4 border-b-2 rounded-t-lg transition-colors flex items-center gap-1.5 shrink-0"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                    <span>Referral Program ({{ count($memberReferrals) }})</span>
                </button>
            </div>



            <!-- TAB 1: TREATMENT HISTORY -->
            <div x-show="activeTab === 'history'" class="p-6">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="text-xs font-semibold text-text-secondary uppercase tracking-wider border-b border-border-default">
                                <th class="py-2.5 px-3">Tanggal</th>
                                <th class="py-2.5 px-3">Layanan Treatment</th>
                                <th class="py-2.5 px-3">Tenaga Medis</th>
                                <th class="py-2.5 px-3">Biaya</th>
                                <th class="py-2.5 px-3">Poin Diperoleh</th>
                                <th class="py-2.5 px-3 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle">
                            @foreach($treatmentHistory as $th)
                                <tr class="hover:bg-surface-muted/50">
                                    <td class="py-3 px-3 font-medium text-text-primary">{{ $th->date }}</td>
                                    <td class="py-3 px-3 font-semibold text-text-primary">{{ $th->treatment }}</td>
                                    <td class="py-3 px-3 text-text-secondary">{{ $th->doctor }}</td>
                                    <td class="py-3 px-3 font-mono font-semibold text-text-primary">{{ $th->cost }}</td>
                                    <td class="py-3 px-3 font-bold text-success font-mono">+{{ $th->pointsEarned }} Poin</td>
                                    <td class="py-3 px-3 text-right">
                                        <span class="px-2 py-0.5 rounded-sm text-xs font-bold bg-success-subtle text-success">Completed</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 2: POINT HISTORY -->
            <div x-show="activeTab === 'points'" class="p-6">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="text-xs font-semibold text-text-secondary uppercase tracking-wider border-b border-border-default">
                                <th class="py-2.5 px-3">Waktu & Tanggal</th>
                                <th class="py-2.5 px-3">Aktivitas / Alasan</th>
                                <th class="py-2.5 px-3">Tipe Mutasi</th>
                                <th class="py-2.5 px-3">Petugas / Sumber</th>
                                <th class="py-2.5 px-3 text-right">Perubahan Poin</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle">
                            @foreach($adminPointsLedger as $pl)
                                <tr class="hover:bg-surface-muted/50">
                                    <td class="py-3 px-3 font-medium text-text-primary">{{ $pl->date }}</td>
                                    <td class="py-3 px-3 font-semibold text-text-primary">{{ $pl->reason }}</td>
                                    <td class="py-3 px-3 text-text-secondary">{{ $pl->type }}</td>
                                    <td class="py-3 px-3 text-text-secondary text-xs">{{ $pl->createdBy }} ({{ $pl->source }})</td>
                                    <td class="py-3 px-3 text-right font-mono font-bold {{ $pl->amount > 0 ? 'text-success' : 'text-danger' }}">
                                        {{ $pl->amount > 0 ? '+' . $pl->amount : $pl->amount }} Poin
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>


            <!-- TAB 4: REFERRAL -->
            <div x-show="activeTab === 'referrals'" class="p-6 space-y-4">
                <div class="p-4 bg-surface-muted rounded-lg border border-border-default flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                    <div>
                        <span class="font-bold text-text-primary block">Kode Referral Unik Member</span>
                        <p class="text-text-secondary text-xs">{{ $referralBonusSummary }}</p>
                    </div>
                    <span class="font-mono font-bold text-sm px-3 py-1.5 bg-surface-raised rounded-lg border border-border-default text-text-primary tracking-wider">
                        {{ $member->referralCode ?? 'DAE-VIP' }}
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="text-xs font-semibold text-text-secondary uppercase tracking-wider border-b border-border-default">
                                <th class="py-2.5 px-3">Teman yang Diundang</th>
                                <th class="py-2.5 px-3">Nomor Telepon</th>
                                <th class="py-2.5 px-3">Tanggal Bergabung</th>
                                <th class="py-2.5 px-3">Bonus Diterima</th>
                                <th class="py-2.5 px-3 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-subtle">
                            @foreach($memberReferrals as $ref)
                                <tr class="hover:bg-surface-muted/50">
                                    <td class="py-3 px-3 font-semibold text-text-primary">{{ $ref->name }}</td>
                                    <td class="py-3 px-3 text-text-secondary">{{ $ref->phone }}</td>
                                    <td class="py-3 px-3 text-text-secondary">{{ $ref->joinedDate }}</td>
                                    <td class="py-3 px-3 font-bold font-mono {{ $ref->bonusPoints > 0 ? 'text-success' : 'text-text-muted' }}">{{ $ref->bonusLabel }}</td>
                                    <td class="py-3 px-3 text-right">
                                        <span class="px-2 py-0.5 rounded-sm text-xs font-bold bg-success-subtle text-success">{{ $ref->status }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- MODAL 1: ADJUST POINT -->
        <div 
            x-show="showAdjustModal" 
            x-cloak
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-brand-primary/50"
        >
            <div @click.away="showAdjustModal = false" class="bg-surface-raised rounded-t-lg sm:rounded-lg border border-border-default shadow-overlay max-w-md w-full p-5 sm:p-6 space-y-4 max-h-[90dvh] overflow-y-auto">
                <div>
                    <h3 class="text-base font-sans font-bold text-text-primary">Koreksi / Adjust Poin Member</h3>
                    <p class="text-xs text-text-secondary mt-0.5">Tambah atau kurangi saldo loyalty point member secara manual dengan pencatatan audit log.</p>
                </div>
                
                <form method="POST" action="{{ route('admin.points.adjust') }}" class="space-y-3.5 text-xs">
                    @csrf
                    <input type="hidden" name="user_id" value="{{ $member->id }}">
                    <div>
                        <label class="block font-semibold text-text-primary mb-1">Aksi Penyesuaian</label>
                        <select name="type" x-model="adjustType" class="w-full min-h-[40px] px-3 py-2 rounded-lg border border-border-default bg-surface text-text-primary text-base sm:text-xs focus:border-brand-primary focus:outline-none">
                            <option value="add">Tambah Poin (+ Credit)</option>
                            <option value="subtract">Kurangi Poin (- Debit)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-text-primary mb-1">Jumlah Poin</label>
                        <input type="number" name="amount" x-model.number="adjustAmount" min="1" required class="w-full min-h-[40px] px-3 py-2 rounded-lg border border-border-default bg-surface text-text-primary text-base sm:text-xs font-mono focus:border-brand-primary focus:outline-none" />
                    </div>
                    <div>
                        <label class="block font-semibold text-text-primary mb-1">Alasan Penyesuaian (Wajib Diisi)</label>
                        <textarea name="reason" rows="2" x-model="adjustReason" required placeholder="Contoh: Bonus kompensasi keterlambatan jadwal tindakan..." class="w-full px-3 py-2 rounded-lg border border-border-default bg-surface text-text-primary text-base sm:text-xs focus:border-brand-primary focus:outline-none resize-none"></textarea>
                    </div>

                    <div class="flex items-start gap-2.5 pt-1">
                        <input type="checkbox" name="affect_lifetime" value="1" id="member_affect_lifetime" x-model="adjustAffectLifetime" class="mt-0.5 rounded border-border-default text-brand-primary focus:ring-brand-primary w-4 h-4 cursor-pointer">
                        <label for="member_affect_lifetime" class="text-text-secondary text-xs leading-relaxed cursor-pointer">
                            Sertakan juga dalam akumulasi poin seumur hidup (memengaruhi kenaikan level member / Lifetime Points)
                        </label>
                    </div>

                    <!-- Live Impact Preview -->
                    <div class="p-3 bg-surface-muted rounded-md border border-border-default text-xs space-y-1">
                        <span class="font-semibold text-text-primary block">Ringkasan perubahan saldo:</span>
                        <div class="flex justify-between text-text-secondary">
                            <span>Saldo saat ini:</span>
                            <span class="font-mono tabular-nums" x-text="(parseInt(availablePoints) || 0).toLocaleString() + ' Poin'"></span>
                        </div>
                        <div class="flex justify-between font-semibold" :class="adjustType === 'add' ? 'text-text-primary' : 'text-danger'">
                            <span>Penyesuaian:</span>
                            <span class="font-mono tabular-nums" x-text="(adjustType === 'add' ? '+' : '-') + (parseInt(adjustAmount) || 0).toLocaleString() + ' Poin'"></span>
                        </div>
                        <div class="flex justify-between font-bold text-text-primary pt-1 border-t border-border-default">
                            <span>Saldo baru:</span>
                            <span class="font-mono tabular-nums" x-text="(adjustType === 'add' ? ((parseInt(availablePoints) || 0) + (parseInt(adjustAmount) || 0)) : Math.max(0, (parseInt(availablePoints) || 0) - (parseInt(adjustAmount) || 0))).toLocaleString() + ' Poin'"></span>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-border-default flex flex-col-reverse sm:flex-row items-center justify-end gap-2">
                        <button type="button" @click="showAdjustModal = false" class="w-full sm:w-auto min-h-[40px] px-3.5 py-2 rounded-lg text-xs font-semibold text-text-secondary hover:bg-surface-muted cursor-pointer">Batal</button>
                        <button 
                            type="submit" 
                            class="w-full sm:w-auto min-h-[40px] px-4 py-2 rounded-lg text-xs font-semibold bg-brand-primary text-white hover:bg-brand-primary/90 cursor-pointer"
                        >
                            Simpan Perubahan Poin
                        </button>
                    </div>
                </form>
            </div>
        </div>







        <!-- MODAL 6: EDIT PROFIL MEDIS PASIEN -->
        <div 
            x-show="showMedicalProfileModal" 
            class="fixed inset-0 z-50 overflow-y-auto bg-brand-primary/50 flex items-center justify-center p-4"
            style="display: none;"
        >
            <div @click.away="showMedicalProfileModal = false" class="bg-surface-raised rounded-lg border border-border-default shadow-none max-w-xl w-full p-6 space-y-4 my-8">
                <div class="flex items-center justify-between pb-3 border-b border-border-default">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-surface-muted text-brand-primary flex items-center justify-center">
                            <svg class="w-4 h-4 text-brand-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path>
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-sans font-bold text-text-primary">Edit Profil Medis & Riwayat Kulit Pasien</h3>
                            <p class="text-xs text-text-secondary">Pasien: {{ $member->name }}</p>
                        </div>
                    </div>
                    <button type="button" @click="showMedicalProfileModal = false" class="text-text-secondary hover:text-text-secondary p-1">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('admin.customers.notes', $user->id) }}" class="space-y-4 text-xs">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-semibold text-text-primary mb-1">Tipe Kulit</label>
                            <select name="skin_type" class="w-full px-3 py-2 rounded-lg border border-border-default text-xs">
                                <option value="">-- Pilih Tipe Kulit --</option>
                                <option value="Normal" {{ $user->skin_type === 'Normal' ? 'selected' : '' }}>Normal</option>
                                <option value="Kering" {{ $user->skin_type === 'Kering' ? 'selected' : '' }}>Kering (Dry)</option>
                                <option value="Berminyak" {{ $user->skin_type === 'Berminyak' ? 'selected' : '' }}>Berminyak (Oily)</option>
                                <option value="Kombinasi" {{ $user->skin_type === 'Kombinasi' ? 'selected' : '' }}>Kombinasi (Combination)</option>
                                <option value="Sensitif" {{ $user->skin_type === 'Sensitif' ? 'selected' : '' }}>Sensitif (Sensitive)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-text-primary mb-1">Kondisi Utama Kulit</label>
                            <input type="text" name="skin_condition" value="{{ old('skin_condition', $user->skin_condition) }}" placeholder="Contoh: Acne Prone, Flek Hitam, Kusam" class="w-full px-3 py-2 rounded-lg border border-border-default text-xs" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-semibold text-text-primary mb-1">Keluhan Kulit Pasien</label>
                            <textarea name="complaint" rows="2" placeholder="Keluhan utama pasien..." class="w-full px-3 py-2 rounded-lg border border-border-default text-xs resize-none">{{ old('complaint', $user->complaint) }}</textarea>
                        </div>
                        <div>
                            <label class="block font-semibold text-text-primary mb-1">Riwayat Alergi (Obat / Kosmetik)</label>
                            <textarea name="allergy" rows="2" placeholder="Contoh: Alergi alkohol, paraben..." class="w-full px-3 py-2 rounded-lg border border-border-default text-xs resize-none">{{ old('allergy', $user->allergy) }}</textarea>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-semibold text-text-primary mb-1">Riwayat Medis / Penyakit</label>
                            <textarea name="medical_history" rows="2" placeholder="Riwayat penyakit masa lalu/kronis..." class="w-full px-3 py-2 rounded-lg border border-border-default text-xs resize-none">{{ old('medical_history', $user->medical_history) }}</textarea>
                        </div>
                        <div>
                            <label class="block font-semibold text-text-primary mb-1">Obat yang Sedang Digunakan</label>
                            <textarea name="current_medication" rows="2" placeholder="Obat oral/topikal saat ini..." class="w-full px-3 py-2 rounded-lg border border-border-default text-xs resize-none">{{ old('current_medication', $user->current_medication) }}</textarea>
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-text-primary mb-1">Catatan Klinis Dokter (Internal)</label>
                        <textarea name="clinical_notes" rows="2" placeholder="Catatan evaluasi klinis khusus dokter..." class="w-full px-3 py-2 rounded-lg border border-border-default text-xs resize-none">{{ old('clinical_notes', $user->clinical_notes) }}</textarea>
                    </div>

                    <div>
                        <label class="block font-semibold text-text-primary mb-1">Catatan Internal Klinik</label>
                        <textarea name="internal_notes" rows="2" placeholder="Catatan internal preferensi pasien, billing, dan lainnya..." class="w-full px-3 py-2 rounded-lg border border-border-default text-xs resize-none">{{ old('internal_notes', $user->internal_notes) }}</textarea>
                    </div>

                    <div class="pt-3 border-t border-border-default flex items-center justify-end gap-2">
                        <button type="button" @click="showMedicalProfileModal = false" class="px-4 py-2 rounded-lg text-xs font-semibold text-text-secondary hover:bg-surface-muted cursor-pointer">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-lg text-xs font-semibold bg-brand-primary hover:bg-brand-primary text-white shadow-none cursor-pointer">
                            Simpan Perubahan Profil
                        </button>
                    </div>
                </form>
            </div>
        </div>

        @if(auth()->user()?->isOwner() && !empty($tierRetention['enabled']) && strtolower((string) $member->tier) !== 'bronze')
            <!-- Modal Perpanjang Masa Berlaku Tier Manual (Owner Only) -->
            <div
                x-show="showExtendTierModal"
                x-cloak
                class="fixed inset-0 z-50 overflow-y-auto bg-brand-primary/60 flex items-center justify-center p-4"
            >
                <div @click.away="showExtendTierModal = false" class="bg-surface-raised rounded-lg border border-border-default shadow-none max-w-md w-full p-6 space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-border-default">
                        <div>
                            <h3 class="text-base font-sans font-bold text-text-primary">Perpanjang Masa Berlaku Tier</h3>
                            <p class="text-xs text-text-secondary">{{ $member->name }} ({{ $member->tier }} Member)</p>
                        </div>
                        <button type="button" @click="showExtendTierModal = false" class="text-text-secondary hover:text-text-primary p-1 cursor-pointer">
                            <x-ui.icon name="x" size="xs" />
                        </button>
                    </div>

                    <form method="POST" action="{{ route('admin.customers.extend-tier', $user->id) }}" class="space-y-4 text-xs">
                        @csrf
                        <div class="p-3 rounded-lg bg-surface-muted border border-border-default text-xs text-text-secondary">
                            Masa berlaku saat ini: <strong class="text-text-primary font-mono">{{ $tierRetention['expires_formatted'] ?? 'Belum dijadwalkan' }}</strong>. Tambahan bulan dihitung dari tanggal kedaluwarsa berjalan (atau hari ini jika sudah lewat).
                        </div>

                        <div>
                            <label class="block font-semibold text-text-primary mb-1">Tambahan Durasi Perpanjangan (Bulan) <span class="text-danger">*</span></label>
                            <input
                                type="number"
                                name="months"
                                x-model.number="extendMonths"
                                min="1"
                                max="36"
                                required
                                class="w-full px-3 py-2 rounded-lg border border-border-default bg-surface text-text-primary font-mono font-bold text-xs"
                            />
                        </div>

                        <div>
                            <label class="block font-semibold text-text-primary mb-1">Alasan Kebijakan Owner <span class="text-danger">*</span></label>
                            <textarea
                                name="reason"
                                x-model="extendReason"
                                rows="2"
                                required
                                minlength="3"
                                maxlength="255"
                                placeholder="Contoh: Pasien VIP sedang cuti melahirkan / pemulihan"
                                class="w-full px-3 py-2 rounded-lg border border-border-default bg-surface text-text-primary text-xs resize-none"
                            ></textarea>
                        </div>

                        <div class="pt-3 border-t border-border-default flex items-center justify-end gap-2">
                            <button type="button" @click="showExtendTierModal = false" class="px-4 py-2 rounded-lg text-xs font-semibold text-text-secondary hover:bg-surface-muted cursor-pointer">Batal</button>
                            <button type="submit" class="px-5 py-2 rounded-lg text-xs font-semibold bg-brand-primary hover:bg-brand-primary-hover text-text-inverse cursor-pointer">
                                Simpan Perpanjangan Tier
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
@endsection
