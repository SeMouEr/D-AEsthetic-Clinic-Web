@php
/**
 * Quick Actions component for the customer dashboard.
 * Provides primary shortcuts: Booking Treatment, Poin Saya (dengan nilai tukar Rupiah), and Jadwal Treatment.
 */
$user = auth()->user();
$availablePoints = (int) ($user?->available_points ?? 0);
$exchangeRate = \App\Models\Setting::getPointExchangeRate();
$rupiahValue = $availablePoints * $exchangeRate;
$upcomingAptsCount = $user ? \App\Models\Booking::where('user_id', $user->id)->whereIn('status', ['pending', 'confirmed'])->count() : 0;
@endphp
<div class="grid grid-cols-3 gap-2.5 sm:gap-3">
    <a 
        href="{{ route('booking') }}" 
        class="group relative flex flex-col items-center justify-center p-3 rounded-lg bg-surface-raised border border-border-default/90 shadow-none hover:border-border-default hover:shadow-none transition-all text-center touch-manipulation cursor-pointer"
    >
        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-accent-subtle/70 text-brand-primary group-transition-transform">
            <x-ui.icon name="calendar-days" size="sm" />
        </span>
        <span class="mt-2 text-xs font-semibold text-text-primary group-hover:text-brand-primary transition-colors">Booking</span>
        <span class="text-xs text-text-secondary hidden sm:block">Jadwalkan Treatment</span>
    </a>

    <a 
        href="{{ route('customer.points') }}" 
        class="group relative flex flex-col items-center justify-center p-3 rounded-lg bg-surface-raised border border-border-default/90 shadow-none hover:border-warning/50 hover:shadow-none transition-all text-center touch-manipulation cursor-pointer"
    >
        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-warning-subtle text-warning group-transition-transform">
            <x-ui.icon name="sparkles" size="sm" />
        </span>
        @if($availablePoints > 0)
            <span class="absolute top-2 right-2 flex h-4 min-w-[1rem] items-center justify-center rounded-full bg-warning px-1 text-[9px] font-bold text-white shadow-none">
                {{ number_format($availablePoints) }}
            </span>
        @endif
        <span class="mt-2 text-xs font-semibold text-text-primary group-hover:text-warning transition-colors">Poin Saya</span>
        <span class="text-xs text-success font-medium hidden sm:block">= Rp {{ number_format($rupiahValue, 0, ',', '.') }}</span>
    </a>

    <a 
        href="{{ route('customer.bookings') }}" 
        class="group relative flex flex-col items-center justify-center p-3 rounded-lg bg-surface-raised border border-border-default/90 shadow-none hover:border-border-default hover:shadow-none transition-all text-center touch-manipulation cursor-pointer"
    >
        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-success-subtle text-success group-transition-transform">
            <x-ui.icon name="clock" size="sm" />
        </span>
        @if($upcomingAptsCount > 0)
            <span class="absolute top-2 right-2 flex h-4 min-w-[1rem] items-center justify-center rounded-full bg-brand-accent px-1 text-xs font-bold text-white shadow-none">
                {{ $upcomingAptsCount }}
            </span>
        @endif
        <span class="mt-2 text-xs font-semibold text-text-primary group-hover:text-brand-primary transition-colors">Jadwal Saya</span>
        <span class="text-xs text-text-secondary hidden sm:block">{{ $upcomingAptsCount > 0 ? $upcomingAptsCount . ' Aktif' : 'Riwayat' }}</span>
    </a>
</div>
