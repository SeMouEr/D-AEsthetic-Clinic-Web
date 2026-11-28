@extends('layouts.customer')

@section('page')
    <div 
        x-data="{ tab: '{{ in_array(request('tab'), ['upcoming', 'history', 'cancelled', 'all']) ? request('tab') : 'upcoming' }}' }" 
        x-init="window.addEventListener('popstate', () => { const p = new URLSearchParams(window.location.search); tab = p.get('tab') || 'upcoming'; })"
        class="max-w-3xl mx-auto space-y-6 sm:space-y-8"
    >
        @if(session('testimonial_success'))
            <div class="p-4 rounded-md bg-surface-raised border border-border-default text-text-primary text-xs flex items-center gap-3">
                <div class="w-8 h-8 rounded-md bg-success-subtle text-success flex items-center justify-center shrink-0 border border-success/20">
                    <x-ui.icon name="check" size="xs" />
                </div>
                <div>
                    <h5 class="font-semibold text-text-primary">Ulasan Berhasil Terkirim</h5>
                    <p class="text-text-secondary text-xs mt-0.5">{{ session('testimonial_success') }}</p>
                </div>
            </div>
        @endif

        {{-- Page Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-border-subtle">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-text-muted">Portal Pasien &bull; D'AEsthetic Clinic</p>
                <h1 class="text-2xl sm:text-3xl font-sans font-bold text-text-primary tracking-tight mt-1">Riwayat Booking Perawatan</h1>
                <p class="text-xs sm:text-sm text-text-secondary mt-1 font-sans">
                    Pantau jadwal perawatan kulit mendatang serta riwayat kunjungan medis Anda.
                </p>
            </div>
            
            <div class="shrink-0">
                <x-ui.button 
                    variant="primary" 
                    size="sm"
                    href="{{ route('booking') }}" 
                    iconLeft="calendar"
                    class="w-full sm:w-auto font-semibold min-h-[44px]"
                >
                    Booking Treatment Baru
                </x-ui.button>
            </div>
        </div>

        {{-- Booking Tabs (Underline Specification D8) --}}
        <x-customer.booking-tabs :counts="$counts" />

        {{-- Tab 1: Upcoming --}}
        <div x-show="tab === 'upcoming'" x-transition class="space-y-4">
            @forelse($upcomingList as $booking)
                <x-customer.booking-card :booking="$booking" />
            @empty
                <div class="rounded-lg border border-border-default bg-surface-raised p-8 sm:p-12 text-center space-y-3">
                    <div class="w-12 h-12 rounded-md bg-surface-muted text-text-muted mx-auto flex items-center justify-center border border-border-subtle">
                        <x-ui.icon name="calendar" size="md" />
                    </div>
                    <h3 class="text-base font-sans font-bold text-text-primary">Belum Ada Jadwal Treatment Mendatang</h3>
                    <p class="text-xs text-text-secondary max-w-sm mx-auto font-sans leading-relaxed">
                        Jadwalkan konsultasi dokter atau perawatan kulit terbaik Anda bersama tim medis kami.
                    </p>
                    <div class="pt-2">
                        <x-ui.button variant="primary" size="sm" href="{{ route('booking') }}" class="min-h-[44px]">
                            Reservasi Treatment &rarr;
                        </x-ui.button>
                    </div>
                </div>
            @endforelse
        </div>

        {{-- Tab 2: History --}}
        <div x-show="tab === 'history'" x-transition class="space-y-4">
            @forelse($historyList as $booking)
                <x-customer.booking-card :booking="$booking" />
            @empty
                <div class="rounded-lg border border-border-default bg-surface-raised p-8 sm:p-12 text-center space-y-3">
                    <div class="w-12 h-12 rounded-md bg-surface-muted text-text-muted mx-auto flex items-center justify-center border border-border-subtle">
                        <x-ui.icon name="file-text" size="md" />
                    </div>
                    <h3 class="text-base font-sans font-bold text-text-primary">Belum Ada Riwayat Perawatan Selesai</h3>
                    <p class="text-xs text-text-secondary max-w-sm mx-auto font-sans leading-relaxed">
                        Seluruh riwayat perawatan yang telah diselesaikan di klinik akan tercatat rapi di sini.
                    </p>
                </div>
            @endforelse
        </div>

        {{-- Tab 3: Cancelled --}}
        <div x-show="tab === 'cancelled'" x-transition class="space-y-4">
            @forelse($cancelledList as $booking)
                <x-customer.booking-card :booking="$booking" />
            @empty
                <div class="rounded-lg border border-border-default bg-surface-raised p-8 sm:p-12 text-center space-y-3">
                    <div class="w-12 h-12 rounded-md bg-surface-muted text-text-muted mx-auto flex items-center justify-center border border-border-subtle">
                        <x-ui.icon name="check-circle" size="md" />
                    </div>
                    <h3 class="text-base font-sans font-bold text-text-primary">Tidak Ada Booking yang Dibatalkan</h3>
                    <p class="text-xs text-text-secondary max-w-sm mx-auto font-sans leading-relaxed">
                        Semua reservasi perawatan Anda berjalan lancar tanpa pembatalan.
                    </p>
                </div>
            @endforelse
        </div>

        {{-- Tab 4: All --}}
        <div x-show="tab === 'all'" x-transition class="space-y-4">
            @forelse($bookings as $booking)
                <x-customer.booking-card :booking="$booking" />
            @empty
                <div class="rounded-lg border border-border-default bg-surface-raised p-8 sm:p-12 text-center space-y-3">
                    <div class="w-12 h-12 rounded-md bg-surface-muted text-text-muted mx-auto flex items-center justify-center border border-border-subtle">
                        <x-ui.icon name="calendar" size="md" />
                    </div>
                    <h3 class="text-base font-sans font-bold text-text-primary">Belum Ada Riwayat Kunjungan</h3>
                    <p class="text-xs text-text-secondary max-w-sm mx-auto font-sans leading-relaxed">
                        Anda belum memiliki jadwal reservasi atau riwayat perawatan tercatat di sistem kami.
                    </p>
                    <div class="pt-2">
                        <x-ui.button variant="primary" size="sm" href="{{ route('booking') }}" class="min-h-[44px]">
                            Mulai Booking Pertama
                        </x-ui.button>
                    </div>
                </div>
            @endforelse
        </div>
    </div>
@endsection
