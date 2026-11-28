@extends('layouts.customer')

@section('page')
<div class="max-w-md mx-auto py-4 sm:py-6 space-y-6">
    {{-- Header --}}
    <div class="pb-2 border-b border-border-subtle">
        <p class="text-xs font-semibold uppercase tracking-wider text-text-muted">Portal Pasien &bull; D'AEsthetic Clinic</p>
        <h1 class="text-2xl sm:text-3xl font-sans font-bold text-text-primary tracking-tight mt-1">Keamanan &amp; Kata Sandi</h1>
        <p class="text-xs sm:text-sm text-text-secondary mt-1 font-sans">
            Kelola kata sandi untuk melindungi akses akun membership dan rekam kunjungan Anda.
        </p>
    </div>

    {{-- Forced Password Change Banner --}}
    @if($mustChangePassword || session('warning'))
        <div class="p-4 rounded-md bg-warning-subtle border border-warning/30 flex items-start gap-3">
            <div class="p-2 rounded-sm bg-warning text-text-inverse shrink-0">
                <x-ui.icon name="shield-check" size="sm" />
            </div>
            <div class="space-y-1">
                <h3 class="text-sm font-semibold text-text-primary font-sans">Wajib Membuat Kata Sandi Baru</h3>
                <p class="text-xs text-text-secondary leading-relaxed font-sans">
                    {{ session('warning') ?? 'Kata sandi Anda baru saja direset oleh staf klinik. Demi privasi dan keamanan medis, silakan buat kata sandi baru sebelum menggunakan fitur portal lainnya.' }}
                </p>
            </div>
        </div>
    @endif

    {{-- Success Feedback --}}
    @if(session('success'))
        <div class="p-4 rounded-md bg-success-subtle border border-success/30 text-success text-xs flex items-center gap-2">
            <x-ui.icon name="check-circle" size="xs" class="shrink-0" />
            <span>{{ session('success') }}</span>
        </div>
    @endif

    {{-- Change Password Form Card --}}
    <div class="bg-surface-raised rounded-lg border border-border-default p-6 sm:p-7 space-y-5">
        <div class="p-3.5 rounded-md bg-surface-muted border border-border-subtle text-xs text-text-secondary space-y-1 font-sans">
            <span class="font-semibold text-text-primary block">Ketentuan Kata Sandi:</span>
            <ul class="list-disc pl-4 space-y-0.5 text-xs">
                <li>Minimal sepanjang 8 karakter.</li>
                <li>Kata sandi konfirmasi harus sama persis.</li>
            </ul>
        </div>

        <form action="{{ route('account.security.update') }}" method="POST" class="space-y-4">
            @csrf

            {{-- Current Password (If not forced change) --}}
            @if(! $mustChangePassword)
                <div x-data="{ showCurrent: false }">
                    <label for="current_password" class="block text-xs font-semibold text-text-primary mb-1.5">
                        Kata Sandi Saat Ini <span class="text-danger">*</span>
                    </label>
                    <div class="relative">
                        <input
                            :type="showCurrent ? 'text' : 'password'"
                            id="current_password"
                            name="current_password"
                            required
                            autocomplete="current-password"
                            class="w-full min-h-[44px] px-3.5 py-2.5 rounded-md border border-border-default bg-surface text-xs text-text-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-secondary transition-colors placeholder:text-text-muted pr-11"
                            placeholder="Masukkan kata sandi lama Anda"
                        />
                        <button
                            type="button"
                            @click="showCurrent = !showCurrent"
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-text-muted hover:text-text-primary transition-colors cursor-pointer min-h-[44px] min-w-[44px] justify-center"
                            :title="showCurrent ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                        >
                            <span x-show="!showCurrent"><x-ui.icon name="eye" size="xs" /></span>
                            <span x-show="showCurrent" x-cloak><x-ui.icon name="eye-off" size="xs" /></span>
                        </button>
                    </div>
                    @error('current_password')
                        <p class="mt-1 text-xs text-danger font-medium">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            {{-- New Password --}}
            <div x-data="{ showNew: false }">
                <label for="password" class="block text-xs font-semibold text-text-primary mb-1.5">
                    Kata Sandi Baru <span class="text-danger">*</span>
                </label>
                <div class="relative">
                    <input
                        :type="showNew ? 'text' : 'password'"
                        id="password"
                        name="password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        class="w-full min-h-[44px] px-3.5 py-2.5 rounded-md border border-border-default bg-surface text-xs text-text-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-secondary transition-colors placeholder:text-text-muted pr-11"
                        placeholder="Minimal 8 karakter"
                    />
                    <button
                        type="button"
                        @click="showNew = !showNew"
                        class="absolute inset-y-0 right-0 pr-3 flex items-center text-text-muted hover:text-text-primary transition-colors cursor-pointer min-h-[44px] min-w-[44px] justify-center"
                        :title="showNew ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                    >
                        <span x-show="!showNew"><x-ui.icon name="eye" size="xs" /></span>
                        <span x-show="showNew" x-cloak><x-ui.icon name="eye-off" size="xs" /></span>
                    </button>
                </div>
                @error('password')
                    <p class="mt-1 text-xs text-danger font-medium">{{ $message }}</p>
                @enderror
            </div>

            {{-- Password Confirmation --}}
            <div x-data="{ showConfirm: false }">
                <label for="password_confirmation" class="block text-xs font-semibold text-text-primary mb-1.5">
                    Konfirmasi Kata Sandi Baru <span class="text-danger">*</span>
                </label>
                <div class="relative">
                    <input
                        :type="showConfirm ? 'text' : 'password'"
                        id="password_confirmation"
                        name="password_confirmation"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        class="w-full min-h-[44px] px-3.5 py-2.5 rounded-md border border-border-default bg-surface text-xs text-text-primary focus:border-brand-primary focus:outline-none focus:ring-2 focus:ring-brand-secondary transition-colors placeholder:text-text-muted pr-11"
                        placeholder="Ulangi kata sandi baru"
                    />
                    <button
                        type="button"
                        @click="showConfirm = !showConfirm"
                        class="absolute inset-y-0 right-0 pr-3 flex items-center text-text-muted hover:text-text-primary transition-colors cursor-pointer min-h-[44px] min-w-[44px] justify-center"
                        :title="showConfirm ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                    >
                        <span x-show="!showConfirm"><x-ui.icon name="eye" size="xs" /></span>
                        <span x-show="showConfirm" x-cloak><x-ui.icon name="eye-off" size="xs" /></span>
                    </button>
                </div>
                @error('password_confirmation')
                    <p class="mt-1 text-xs text-danger font-medium">{{ $message }}</p>
                @enderror
            </div>

            {{-- Submit and Cancel Area --}}
            <div class="pt-3 border-t border-border-subtle flex flex-col sm:flex-row items-center justify-between gap-3">
                @if(! $mustChangePassword)
                    <a 
                        href="{{ route('customer.profile') }}" 
                        class="min-h-[44px] inline-flex items-center text-xs font-medium text-text-secondary hover:text-text-primary transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary rounded-sm"
                    >
                        Kembali ke Profil
                    </a>
                @else
                    <span class="text-xs text-text-muted">Wajib diselesaikan</span>
                @endif

                <x-ui.button 
                    variant="primary" 
                    type="submit" 
                    iconLeft="check"
                    class="w-full sm:w-auto min-h-[44px] font-semibold justify-center"
                >
                    Perbarui Kata Sandi
                </x-ui.button>
            </div>
        </form>
    </div>
</div>
@endsection
