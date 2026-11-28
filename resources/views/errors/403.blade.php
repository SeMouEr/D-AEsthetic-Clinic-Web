@extends('components.layouts.public')

@section('title', "403 — Akses Dibatasi – " . ($clinicContact['name'] ?? "D'AEsthetic Clinic"))

@section('content')
<div class="min-h-[calc(100vh-200px)] flex items-center justify-center py-16 px-4 bg-surface">
    <div class="max-w-md w-full text-center space-y-5">
        <span class="font-mono text-xs font-bold uppercase tracking-widest text-warning px-2.5 py-1 rounded bg-warning-subtle border border-warning/20 inline-block">
            Status 403
        </span>
        <h1 class="font-display text-3xl sm:text-4xl font-bold text-brand-primary tracking-tight">
            Akses Dibatasi
        </h1>
        <p class="text-xs sm:text-sm text-text-secondary leading-relaxed">
            Anda tidak memiliki izin otorisasi untuk mengakses bagian ini. Silakan masuk dengan akun yang memiliki hak akses.
        </p>
        <div class="pt-2 flex flex-wrap items-center justify-center gap-3">
            <x-ui.button variant="primary" size="md" href="{{ route('home') }}" iconLeft="arrow-left">
                Kembali ke Beranda
            </x-ui.button>
            <x-ui.button variant="secondary" size="md" href="{{ route('login') }}">
                Masuk ke Akun
            </x-ui.button>
        </div>
    </div>
</div>
@endsection
