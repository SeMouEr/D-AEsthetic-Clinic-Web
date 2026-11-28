@extends('layouts.auth')

@section('auth-content')
<div class="text-center py-8 space-y-6">
    {{-- Success icon --}}
    <div class="w-20 h-20 mx-auto bg-success-subtle text-success rounded-full flex items-center justify-center">
        <x-ui.icon name="check" size="lg" />
    </div>

    <div>
        <h1 class="text-2xl font-bold text-text-primary">Selamat Bergabung!</h1>
        <p class="text-sm text-text-secondary mt-2 max-w-md mx-auto">
            Akun Anda berhasil dibuat. Selamat datang di D'AEsthetic Clinic — Anda kini resmi menjadi Member Bronze.
        </p>
    </div>

    {{-- Membership welcome card --}}
    <x-auth.membership-welcome />

    <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-4">
        <x-ui.button variant="primary" size="md" href="/" iconRight="arrow-right">
            Jelajahi Treatment
        </x-ui.button>
        <x-ui.button variant="outline" size="md" href="{{ route('login') }}">
            Login Sekarang
        </x-ui.button>
    </div>
</div>
@endsection
