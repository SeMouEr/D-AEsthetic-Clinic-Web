@extends('components.layouts.public')

@section('title', "500 — Gangguan Sistem – " . ($clinicContact['name'] ?? "D'AEsthetic Clinic"))

@section('content')
<div class="min-h-[calc(100vh-200px)] flex items-center justify-center py-16 px-4 bg-surface">
    <div class="max-w-md w-full text-center space-y-5">
        <span class="font-mono text-xs font-bold uppercase tracking-widest text-danger px-2.5 py-1 rounded bg-danger-subtle border border-danger/20 inline-block">
            Status 500
        </span>
        <h1 class="font-display text-3xl sm:text-4xl font-bold text-brand-primary tracking-tight">
            Terjadi Kendala Teknis
        </h1>
        <p class="text-xs sm:text-sm text-text-secondary leading-relaxed">
            Sistem kami sedang mengalami pemulihan berkala. Mohon muat ulang beberapa saat lagi atau hubungi layanan bantuan kami.
        </p>
        <div class="pt-2 flex flex-wrap items-center justify-center gap-3">
            <x-ui.button variant="primary" size="md" href="{{ route('home') }}" iconLeft="arrow-left">
                Kembali ke Beranda
            </x-ui.button>
            <x-ui.button variant="whatsapp" size="md" :href="\App\Support\WhatsAppHelper::generalInquiryUrl()" target="_blank" rel="noopener noreferrer" iconLeft="whatsapp">
                Hubungi Admin
            </x-ui.button>
        </div>
    </div>
</div>
@endsection
