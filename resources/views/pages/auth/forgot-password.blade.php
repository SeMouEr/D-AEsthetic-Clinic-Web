@extends('layouts.auth')

@section('title', "Lupa Kata Sandi — " . \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny"))

@section('auth-content')
    @php
        $errors = $errors ?? new \Illuminate\Support\ViewErrorBag();
        $clinicWa = \App\Support\WhatsAppHelper::clinicWhatsApp();
        $clinicName = \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny");
        $waUrl = \App\Support\WhatsAppHelper::forgotPasswordUrl();
    @endphp

    <x-auth.auth-header 
        eyebrow="Pemulihan Akun"
        title="Lupa Kata Sandi?" 
        description="Untuk menjaga keamanan rekam medis dan data keanggotaan Anda, reset password dapat diproses via email atau dibantu langsung oleh admin klinik." 
    />

    @if (session('status'))
        <div class="mb-4 rounded-md bg-surface-muted border border-border-default px-4 py-3 text-xs sm:text-sm text-text-primary font-medium">
            {{ session('status') }}
        </div>
    @endif

    {{-- WhatsApp Assistance Box --}}
    <div class="p-4 rounded-md bg-surface-muted border border-border-default text-xs text-text-secondary space-y-2.5">
        <div class="flex items-center gap-2">
            <x-ui.icon name="whatsapp" size="sm" class="text-text-primary" />
            <span class="font-bold text-text-primary text-xs">Bantuan Cepat Admin</span>
        </div>
        <p class="leading-relaxed font-sans">
            Admin klinik dapat memverifikasi nomor telepon Anda dan langsung membantu penerbitan kata sandi sementara.
        </p>
        <a 
            href="{{ $waUrl }}" 
            target="_blank"
            rel="noopener"
            class="inline-flex min-h-[44px] items-center justify-center gap-2 w-full py-2.5 px-4 rounded-md font-semibold bg-brand-primary hover:bg-brand-primary text-white transition-colors cursor-pointer text-xs sm:text-sm"
        >
            <x-ui.icon name="whatsapp" size="xs" />
            <span>Hubungi Admin via WhatsApp</span>
        </a>
    </div>

    <div class="relative my-6 text-center">
        <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-border-default"></div></div>
        <span class="relative bg-surface px-3 text-xs uppercase tracking-wider text-text-muted font-semibold">Atau via Email</span>
    </div>

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="block text-xs font-semibold text-text-primary mb-1">Alamat Email Terdaftar</label>
            <x-ui.input
                id="email"
                name="email"
                type="email"
                required
                autocomplete="email"
                placeholder="nama@email.com"
                value="{{ old('email') }}"
            />
            @error('email')
                <p class="mt-1 text-xs text-danger">{{ $message }}</p>
            @enderror
        </div>
        <x-ui.button type="submit" variant="primary" class="w-full justify-center min-h-[44px] font-bold text-sm">
            Kirim Tautan Reset ke Email
        </x-ui.button>
    </form>

    <div class="mt-6 text-center">
        <a href="{{ route('login') }}" class="inline-flex min-h-[44px] items-center justify-center text-xs sm:text-sm font-semibold text-text-primary hover:underline">
            &larr; Kembali ke Halaman Masuk
        </a>
    </div>
@endsection
