@extends('layouts.admin')

@section('content')
    <div 
        x-data="{
            activeTab: 'general', // 'general' | 'security'
            avatarPreview: '{{ $user->avatar ?? '' }}',
            removeAvatar: false,
            avatarError: '',
            showCurrentPassword: false,
            showNewPassword: false,
            showConfirmPassword: false,
            handleAvatarChange(event) {
                const file = event.target.files[0];
                if (!file) return;
                this.avatarError = '';

                if (file.size > 20 * 1024 * 1024) {
                    this.avatarError = 'Ukuran foto profil melebihi batas file asli 20 MB.';
                    event.target.value = '';
                    return;
                }

                this.removeAvatar = false;
                const reader = new FileReader();
                reader.onload = (e) => {
                    this.avatarPreview = e.target.result;
                };
                reader.readAsDataURL(file);
            },
            resetAvatar() {
                this.avatarPreview = '';
                this.removeAvatar = true;
                this.avatarError = '';
                if (this.$refs.avatarInput) {
                    this.$refs.avatarInput.value = '';
                }
            }
        }"
        class="max-w-5xl mx-auto space-y-6"
    >
        <!-- Page Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-2 border-b border-border-default">
            <div>
                <h1 class="text-2xl font-sans font-bold text-text-primary tracking-tight">Pengaturan Profil Saya</h1>
                <p class="text-xs sm:text-sm text-text-secondary mt-0.5">Kelola informasi identitas akun, foto profil, dan kata sandi keamanan Anda.</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-semibold {{ $user->isOwner() ? 'bg-brand-primary text-text-inverse border border-brand-primary' : 'bg-surface-muted text-text-primary border border-border-default' }} shadow-none">
                    <span class="w-2 h-2 rounded-full {{ $user->isOwner() ? 'bg-brand-accent' : 'bg-brand-primary' }}"></span>
                    <span>{{ $user->isOwner() ? 'Akun Pemilik (Owner)' : 'Akun Staf Admin' }}</span>
                </span>
            </div>
        </div>

        <!-- Alerts -->
        @if(session('success'))
            <div class="rounded-lg border border-success/30 bg-success-subtle px-4 py-3 text-xs sm:text-sm font-medium text-success shadow-none flex items-center gap-2">
                <svg class="w-5 h-5 text-success shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-lg border border-danger/30 bg-danger-subtle p-4 text-xs text-danger shadow-none">
                <p class="font-bold mb-1">Terdapat kesalahan pada isian form:</p>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Profile Overview Card -->
        <div class="bg-surface-raised rounded-lg border border-border-default p-5 sm:p-6 shadow-none flex flex-col sm:flex-row items-center sm:items-start gap-5">
            <!-- Avatar Display -->
            <div class="relative shrink-0">
                <template x-if="avatarPreview">
                    <img 
                        :src="avatarPreview" 
                        alt="{{ $user->name }}" 
                        class="w-20 h-20 sm:w-24 sm:h-24 rounded-lg object-cover border-2 border-border-default shadow-none ring-4 ring-focus" decoding="async"
                    />
                </template>
                <template x-if="!avatarPreview">
                    <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-lg {{ $user->isOwner() ? 'bg-brand-primary text-text-inverse border-2 border-brand-primary' : 'bg-brand-primary text-text-inverse' }} flex items-center justify-center font-sans font-bold text-3xl shadow-none ring-4 ring-border-default/40">
                        <span>{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                    </div>
                </template>
                <div class="absolute -bottom-1 -right-1 w-6 h-6 rounded-full bg-success border-2 border-white shadow-none flex items-center justify-center" title="Status Akun Aktif">
                    <svg class="w-3.5 h-3.5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                    </svg>
                </div>
            </div>

            <!-- Basic Info Overview -->
            <div class="text-center sm:text-left flex-1 min-w-0">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-lg sm:text-xl font-bold font-sans text-text-primary truncate">{{ $user->name }}</h2>
                        <p class="text-xs text-text-secondary mt-0.5">{{ $user->email }} • {{ $user->phone ?? 'Belum ada nomor HP' }}</p>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-surface-muted text-text-primary border border-border-default self-center sm:self-auto">
                        {{ $user->occupation ?? ($user->isOwner() ? 'Clinic Executive' : 'Operational Staff') }}
                    </span>
                </div>

                <!-- Navigation Tabs -->
                <div class="flex items-center justify-center sm:justify-start gap-2 mt-5 border-t border-border-default pt-4">
                    <button 
                        type="button" 
                        @click="activeTab = 'general'" 
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer"
                        :class="activeTab === 'general' ? 'bg-brand-primary text-text-inverse shadow-none' : 'text-text-secondary hover:bg-surface-muted hover:text-text-primary'"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                        <span>Informasi Profil</span>
                    </button>
                    <button 
                        type="button" 
                        @click="activeTab = 'security'" 
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer"
                        :class="activeTab === 'security' ? 'bg-brand-primary text-text-inverse shadow-none' : 'text-text-secondary hover:bg-surface-muted hover:text-text-primary'"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                        </svg>
                        <span>Keamanan & Sandi</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- TAB 1: General Profile Information & Avatar Upload -->
        <div x-show="activeTab === 'general'" x-transition:enter="transition ease-out duration-150" class="bg-surface-raised rounded-lg border border-border-default p-5 sm:p-7 shadow-none">
            <form method="POST" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @method('PUT')

                <input type="hidden" name="remove_avatar" :value="removeAvatar ? '1' : '0'">

                <!-- Section: Foto Profil -->
                <div>
                    <h3 class="text-sm font-sans font-bold text-text-primary mb-1">Foto Profil Akun</h3>
                    <p class="text-xs text-text-secondary mb-4">Foto ini akan ditampilkan di topbar header, sidebar menu, dan riwayat aktivitas.</p>

                    <div class="flex flex-col sm:flex-row sm:items-center gap-4 p-4 rounded-lg bg-surface-muted/60 border border-border-default">
                        <div class="w-16 h-16 rounded-lg overflow-hidden bg-surface-muted border border-border-default shrink-0 flex items-center justify-center">
                            <template x-if="avatarPreview">
                                <img :src="avatarPreview" alt="Preview Avatar" class="w-full h-full object-cover" decoding="async">
                            </template>
                            <template x-if="!avatarPreview">
                                <span class="font-bold font-sans text-text-primary text-xl">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                            </template>
                        </div>

                        <div class="flex-1 space-y-2.5">
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <div class="flex flex-wrap items-center gap-2">
                                    <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-surface-raised border border-border-default text-text-primary hover:bg-surface-muted shadow-none transition-colors cursor-pointer">
                                        <svg class="w-3.5 h-3.5 text-text-secondary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                        </svg>
                                        <span>Pilih Foto Baru</span>
                                        <input 
                                            type="file" 
                                            name="avatar" 
                                            x-ref="avatarInput" 
                                            @change="handleAvatarChange($event)" 
                                            accept="image/jpeg,image/png,image/jpg,image/webp" 
                                            class="hidden"
                                        />
                                    </label>

                                    <button 
                                        type="button" 
                                        x-show="avatarPreview" 
                                        @click="resetAvatar()" 
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold text-danger bg-danger-subtle hover:bg-danger-subtle/80 border border-danger/30 shadow-none transition-colors cursor-pointer"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                        </svg>
                                        <span>Hapus Foto</span>
                                    </button>
                                </div>
                                <span class="rounded-sm bg-surface-muted px-2.5 py-1 text-xs font-bold text-brand-primary shrink-0">1:1 · 400 × 400 px</span>
                            </div>
                            <p x-show="avatarError" x-text="avatarError" class="text-xs text-danger font-medium" role="alert"></p>

                            <!-- Panduan Spesifikasi Upload -->
                            <div class="flex flex-wrap items-center gap-1.5 text-xs text-text-secondary">
                                <span class="inline-flex items-center gap-1 font-medium bg-surface-raised px-2 py-0.5 rounded-md border border-border-default shadow-none">
                                    <span class="w-1.5 h-1.5 rounded-full bg-success"></span>
                                    Rasio: <strong class="text-text-primary">1:1 Persegi</strong> (400 × 400 px)
                                </span>
                                <span class="inline-flex items-center gap-1 font-medium bg-surface-raised px-2 py-0.5 rounded-md border border-border-default shadow-none">
                                    <span class="w-1.5 h-1.5 rounded-full bg-brand-secondary"></span>
                                    Maks. <strong class="text-text-primary">20 MB</strong> (auto kompres &lt;3 MB)
                                </span>
                                <span class="inline-flex items-center gap-1 font-medium bg-surface-raised px-2 py-0.5 rounded-md border border-border-default shadow-none">
                                    <span class="w-1.5 h-1.5 rounded-full bg-brand-accent"></span>
                                    <strong class="text-text-primary">JPG, PNG, WebP</strong>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section: Identitas & Kontak -->
                <div>
                    <h3 class="text-sm font-sans font-bold text-text-primary mb-3">Informasi Identitas & Kontak</h3>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Nama Lengkap -->
                        <div>
                            <label class="block text-xs font-semibold text-text-primary mb-1">
                                Nama Lengkap <span class="text-danger">*</span>
                            </label>
                            <input 
                                type="text" 
                                name="name" 
                                value="{{ old('name', $user->name) }}" 
                                required 
                                class="w-full px-3.5 py-2 rounded-lg border border-border-default bg-surface-raised text-xs text-text-primary focus:outline-none focus:ring-2 focus:ring-focus/20 focus:border-border-default transition-all shadow-none"
                                placeholder="Contoh: dr. Eny Sulistyowati"
                            />
                        </div>

                        <!-- Email -->
                        <div>
                            <label class="block text-xs font-semibold text-text-primary mb-1">
                                Alamat Email <span class="text-danger">*</span>
                            </label>
                            <input 
                                type="email" 
                                name="email" 
                                value="{{ old('email', $user->email) }}" 
                                required 
                                class="w-full px-3.5 py-2 rounded-lg border border-border-default bg-surface-raised text-xs text-text-primary focus:outline-none focus:ring-2 focus:ring-focus/20 focus:border-border-default transition-all shadow-none"
                                placeholder="nama@daesthetic.id"
                            />
                        </div>

                        <!-- Nomor HP / WhatsApp -->
                        <div>
                            <label class="block text-xs font-semibold text-text-primary mb-1">
                                Nomor HP / WhatsApp
                            </label>
                            <input 
                                type="text" 
                                name="phone" 
                                value="{{ old('phone', $user->phone) }}" 
                                class="w-full px-3.5 py-2 rounded-lg border border-border-default bg-surface-raised text-xs text-text-primary focus:outline-none focus:ring-2 focus:ring-focus/20 focus:border-border-default transition-all shadow-none"
                                placeholder="Contoh: 081234567890"
                            />
                        </div>

                        <!-- Jabatan / Spesialisasi -->
                        <div>
                            <label class="block text-xs font-semibold text-text-primary mb-1">
                                Jabatan / Profesi
                            </label>
                            <input 
                                type="text" 
                                name="occupation" 
                                value="{{ old('occupation', $user->occupation) }}" 
                                class="w-full px-3.5 py-2 rounded-lg border border-border-default bg-surface-raised text-xs text-text-primary focus:outline-none focus:ring-2 focus:ring-focus/20 focus:border-border-default transition-all shadow-none"
                                placeholder="Contoh: Dokter Penanggung Jawab, Senior Aesthetician"
                            />
                        </div>

                        <!-- Tanggal Lahir -->
                        <div>
                            <x-ui.date-picker 
                                name="birthdate" 
                                label="Tanggal Lahir"
                                mode="birthdate"
                                value="{{ old('birthdate', $user->birthdate ? $user->birthdate->format('Y-m-d') : '') }}" 
                                placeholder="Pilih tanggal lahir..."
                            />
                        </div>

                        <!-- Peran Akun (Readonly) -->
                        <div>
                            <label class="block text-xs font-semibold text-text-primary mb-1">
                                Tingkat Akses Akun
                            </label>
                            <input 
                                type="text" 
                                disabled 
                                value="{{ $user->isOwner() ? 'Owner (Hak Akses Penuh Sistem)' : 'Admin Staff (Hak Akses Operasional)' }}" 
                                class="w-full px-3.5 py-2 rounded-lg border border-border-default bg-surface-muted text-xs text-text-secondary cursor-not-allowed shadow-none font-medium"
                            />
                        </div>

                        <!-- Alamat -->
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-text-primary mb-1">
                                Alamat Domisili
                            </label>
                            <textarea 
                                name="address" 
                                rows="2" 
                                class="w-full px-3.5 py-2 rounded-lg border border-border-default bg-surface-raised text-xs text-text-primary focus:outline-none focus:ring-2 focus:ring-focus/20 focus:border-border-default transition-all shadow-none resize-none"
                                placeholder="Contoh: Jl. Diponegoro No. 45, Pontianak"
                            >{{ old('address', $user->address) }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-border-default">
                    <button 
                        type="submit" 
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg text-xs font-semibold bg-brand-primary text-text-inverse hover:bg-brand-primary shadow-none transition-colors cursor-pointer"
                    >
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                        <span>Simpan Perubahan Profil</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- TAB 2: Security & Password Update -->
        <div x-show="activeTab === 'security'" x-cloak x-transition:enter="transition ease-out duration-150" class="bg-surface-raised rounded-lg border border-border-default p-5 sm:p-7 shadow-none">
            <form method="POST" action="{{ route('admin.profile.password') }}" class="space-y-6 max-w-xl">
                @csrf
                @method('PUT')

                <div>
                    <h3 class="text-sm font-sans font-bold text-text-primary mb-1">Ubah Kata Sandi Akun</h3>
                    <p class="text-xs text-text-secondary mb-5">Pastikan menggunakan kombinasi kata sandi yang kuat untuk menjaga keamanan operasional klinik.</p>

                    <div class="space-y-4">
                        <!-- Current Password -->
                        <div>
                            <label class="block text-xs font-semibold text-text-primary mb-1">
                                Kata Sandi Saat Ini <span class="text-danger">*</span>
                            </label>
                            <div class="relative">
                                <input 
                                    :type="showCurrentPassword ? 'text' : 'password'" 
                                    name="current_password" 
                                    required 
                                    placeholder="Masukkan kata sandi lama Anda" 
                                    class="w-full pl-3.5 pr-10 py-2 rounded-lg border border-border-default bg-surface-raised text-xs text-text-primary focus:outline-none focus:ring-2 focus:ring-focus/20 focus:border-border-default transition-all shadow-none"
                                />
                                <button 
                                    type="button" 
                                    @click="showCurrentPassword = !showCurrentPassword" 
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-text-secondary hover:text-text-secondary cursor-pointer"
                                    tabindex="-1"
                                >
                                    <svg x-show="!showCurrentPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                    </svg>
                                    <svg x-show="showCurrentPassword" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- New Password -->
                        <div>
                            <label class="block text-xs font-semibold text-text-primary mb-1">
                                Kata Sandi Baru <span class="text-danger">*</span>
                            </label>
                            <div class="relative">
                                <input 
                                    :type="showNewPassword ? 'text' : 'password'" 
                                    name="password" 
                                    required 
                                    minlength="8" 
                                    placeholder="Minimal 8 karakter kombinasi" 
                                    class="w-full pl-3.5 pr-10 py-2 rounded-lg border border-border-default bg-surface-raised text-xs text-text-primary focus:outline-none focus:ring-2 focus:ring-focus/20 focus:border-border-default transition-all shadow-none"
                                />
                                <button 
                                    type="button" 
                                    @click="showNewPassword = !showNewPassword" 
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-text-secondary hover:text-text-secondary cursor-pointer"
                                    tabindex="-1"
                                >
                                    <svg x-show="!showNewPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                    </svg>
                                    <svg x-show="showNewPassword" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Confirm New Password -->
                        <div>
                            <label class="block text-xs font-semibold text-text-primary mb-1">
                                Ulangi Kata Sandi Baru <span class="text-danger">*</span>
                            </label>
                            <div class="relative">
                                <input 
                                    :type="showConfirmPassword ? 'text' : 'password'" 
                                    name="password_confirmation" 
                                    required 
                                    minlength="8" 
                                    placeholder="Ketik ulang kata sandi baru" 
                                    class="w-full pl-3.5 pr-10 py-2 rounded-lg border border-border-default bg-surface-raised text-xs text-text-primary focus:outline-none focus:ring-2 focus:ring-focus/20 focus:border-border-default transition-all shadow-none"
                                />
                                <button 
                                    type="button" 
                                    @click="showConfirmPassword = !showConfirmPassword" 
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-text-secondary hover:text-text-secondary cursor-pointer"
                                    tabindex="-1"
                                >
                                    <svg x-show="!showConfirmPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                    </svg>
                                    <svg x-show="showConfirmPassword" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Submit Password -->
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-border-default">
                    <button 
                        type="submit" 
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg text-xs font-semibold bg-brand-primary text-text-inverse hover:bg-brand-primary shadow-none transition-colors cursor-pointer"
                    >
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                        </svg>
                        <span>Perbarui Kata Sandi</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
