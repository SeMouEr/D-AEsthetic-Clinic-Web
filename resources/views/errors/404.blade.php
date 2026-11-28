@extends('components.layouts.public')

@section('title', "404 — Halaman Tidak Ditemukan – " . ($clinicContact['name'] ?? "D'AEsthetic Clinic"))

@section('content')
<div class="min-h-[calc(100vh-200px)] flex items-center justify-center py-16 px-4 bg-surface">
    <div class="max-w-md w-full text-center space-y-5">
        <span class="font-mono text-xs font-bold uppercase tracking-widest text-text-tertiary px-2.5 py-1 rounded bg-surface-muted border border-border-subtle inline-block">
            Status 404
        </span>
        <h1 class="font-display text-3xl sm:text-4xl font-bold text-brand-primary tracking-tight">
            Halaman Tidak Ditemukan
        </h1>
        <p class="text-xs sm:text-sm text-text-secondary leading-relaxed">
            Maaf, tautan yang Anda tuju mungkin telah dipindahkan, diubah, atau tidak lagi tersedia di situs resmi kami.
        </p>
        <div class="pt-2 flex flex-wrap items-center justify-center gap-3">
            <x-ui.button variant="primary" size="md" href="{{ route('home') }}" iconLeft="arrow-left">
                Kembali ke Beranda
            </x-ui.button>
            <x-ui.button variant="whatsapp" size="md" :href="\App\Support\WhatsAppHelper::generalInquiryUrl()" target="_blank" rel="noopener noreferrer" iconLeft="whatsapp">
                Tanya Admin
            </x-ui.button>
        </div>
    </div>
</div>
@endsection
