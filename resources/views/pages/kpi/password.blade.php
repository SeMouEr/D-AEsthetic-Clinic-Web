@extends('layouts.kpi', ['title' => 'Perbarui Password Sementara — Modul KPI'])

@section('content')
<div class="max-w-xl mx-auto space-y-6">
    <x-admin.breadcrumb :items="[
        ['label' => 'Modul KPI', 'url' => route('kpi.dashboard')],
        ['label' => 'Ganti Password']
    ]" />

    <x-admin.page-header 
        title="Perbarui Password Akun Anda" 
        description="Demi keamanan akun kerja Anda, silakan ganti password sementara yang diberikan Owner klinik dengan password baru."
    />

    <div class="rounded-lg border border-border-default bg-surface-raised p-5 sm:p-7">
        <form action="{{ route('kpi.password.update') }}" method="POST" class="space-y-5">
            @csrf

            <!-- Current Temporary Password -->
            <div>
                <label for="current_password" class="block text-xs font-semibold text-text-primary mb-1.5">
                    Password Sementara (Saat Ini) <span class="text-danger">*</span>
                </label>
                <input 
                    type="password" 
                    id="current_password" 
                    name="current_password" 
                    required 
                    autocomplete="current-password"
                    class="w-full rounded-lg border border-border-default bg-surface-raised px-3.5 py-2.5 text-base sm:text-sm text-text-primary focus:border-brand-primary focus:outline-none focus:ring-1 focus:ring-brand-primary min-h-[44px]"
                    placeholder="Masukkan password sementara Anda"
                />
                @error('current_password')
                    <p class="mt-1.5 text-xs text-danger font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- New Password -->
            <div>
                <label for="password" class="block text-xs font-semibold text-text-primary mb-1.5">
                    Password Baru <span class="text-danger">*</span>
                </label>
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    required 
                    autocomplete="new-password"
                    class="w-full rounded-lg border border-border-default bg-surface-raised px-3.5 py-2.5 text-base sm:text-sm text-text-primary focus:border-brand-primary focus:outline-none focus:ring-1 focus:ring-brand-primary min-h-[44px]"
                    placeholder="Minimal 8 karakter"
                />
                @error('password')
                    <p class="mt-1.5 text-xs text-danger font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Confirm New Password -->
            <div>
                <label for="password_confirmation" class="block text-xs font-semibold text-text-primary mb-1.5">
                    Ulangi Password Baru <span class="text-danger">*</span>
                </label>
                <input 
                    type="password" 
                    id="password_confirmation" 
                    name="password_confirmation" 
                    required 
                    autocomplete="new-password"
                    class="w-full rounded-lg border border-border-default bg-surface-raised px-3.5 py-2.5 text-base sm:text-sm text-text-primary focus:border-brand-primary focus:outline-none focus:ring-1 focus:ring-brand-primary min-h-[44px]"
                    placeholder="Ulangi password baru Anda"
                />
            </div>

            <div class="pt-2">
                <button 
                    type="submit" 
                    class="w-full sm:w-auto inline-flex items-center justify-center px-6 py-2.5 rounded-md text-xs sm:text-sm font-bold bg-brand-primary text-text-inverse hover:bg-brand-primary-hover transition-colors cursor-pointer min-h-[44px]"
                >
                    Simpan Password & Masuk ke Modul KPI
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
