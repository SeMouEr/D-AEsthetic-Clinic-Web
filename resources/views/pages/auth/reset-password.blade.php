@extends('layouts.auth')

@section('title', "Atur Ulang Kata Sandi — " . \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny"))

@section('auth-content')
    @php
        $errors = $errors ?? new \Illuminate\Support\ViewErrorBag();
    @endphp

    <x-auth.auth-header 
        eyebrow="Keamanan Akun"
        title="Buat Kata Sandi Baru" 
        description="Gunakan kata sandi baru untuk mengamankan data akun dan rekam medis Anda." 
    />

    <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="email" class="block text-xs font-semibold text-text-primary mb-1">Alamat Email</label>
            <x-ui.input
                id="email"
                name="email"
                type="email"
                required
                autocomplete="email"
                value="{{ old('email', $email) }}"
            />
            @error('email')
                <p class="mt-1 text-xs text-danger">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-xs font-semibold text-text-primary mb-1">Kata Sandi Baru</label>
            <x-ui.input
                id="password"
                name="password"
                type="password"
                required
                autocomplete="new-password"
            />
            @error('password')
                <p class="mt-1 text-xs text-danger">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-xs font-semibold text-text-primary mb-1">Konfirmasi Kata Sandi Baru</label>
            <x-ui.input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                required
                autocomplete="new-password"
            />
        </div>

        <x-ui.button type="submit" variant="primary" class="w-full justify-center min-h-[44px] font-bold text-sm">
            Simpan Kata Sandi Baru
        </x-ui.button>
    </form>

    <div class="mt-6 text-center">
        <a href="{{ route('login') }}" class="inline-flex min-h-[44px] items-center justify-center text-xs sm:text-sm font-semibold text-text-primary hover:underline">
            &larr; Kembali ke Halaman Masuk
        </a>
    </div>
@endsection
