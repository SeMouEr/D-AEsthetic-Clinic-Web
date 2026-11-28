@props(['booking'])

@php
    $status = $booking->status ?? 'Pending';
    $treatmentName = is_object($booking->treatment) ? ($booking->treatment->name ?? 'Treatment Medis') : ($booking->treatment ?? 'Treatment Medis');
@endphp

<div class="bg-surface-raised rounded-lg border border-border-default overflow-hidden shadow-none p-6 sm:p-7">
    <h3 class="text-base font-sans font-semibold text-text-primary mb-4 pb-3 border-b border-border-default">
        Bantuan & Tindakan Booking
    </h3>

    <div class="space-y-3">
        @if($booking->hasPendingCancellation())
            <div class="p-4 rounded-md bg-danger-subtle border border-danger/30 text-xs text-danger flex items-center gap-3">
                <div class="w-8 h-8 rounded-sm bg-danger/20 text-danger flex items-center justify-center shrink-0">
                    <x-ui.icon name="clock" size="xs" />
                </div>
                <div>
                    <h5 class="font-bold text-text-primary">Permohonan Pembatalan Sedang Diproses</h5>
                    <p class="text-danger text-xs mt-0.5">Anda tidak dapat mengajukan perubahan lain saat permohonan pembatalan sedang ditinjau tim klinik.</p>
                </div>
            </div>
        @elseif($booking->hasPendingReschedule())
            <div class="space-y-3">
                <div class="p-4 rounded-md bg-warning-subtle border border-warning/30 text-xs text-warning flex items-center gap-3">
                    <div class="w-8 h-8 rounded-sm bg-warning/20 text-warning flex items-center justify-center shrink-0">
                        <x-ui.icon name="clock" size="xs" />
                    </div>
                    <div>
                        <h5 class="font-bold text-text-primary">Permohonan Reschedule Sedang Diproses</h5>
                        <p class="text-text-secondary text-xs mt-0.5">Admin sedang memverifikasi slot jadwal baru yang Anda ajukan.</p>
                    </div>
                </div>
                @if(in_array(strtolower($status), ['confirmed', 'pending']))
                    <button 
                        type="button"
                        @click="$dispatch('open-cancellation')"
                        class="w-full py-2.5 px-4 rounded-md text-xs font-semibold bg-surface-raised border border-danger/30 hover:bg-danger-subtle text-danger shadow-none transition-colors flex items-center justify-center gap-2 cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-danger"
                    >
                        <x-ui.icon name="x" size="xs" />
                        <span>Batalkan Reservasi Sepenuhnya</span>
                    </button>
                @endif
            </div>
        @elseif(in_array(strtolower($status), ['confirmed', 'pending']))
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <button 
                    type="button"
                    @click="$dispatch('open-reschedule')"
                    class="w-full py-2.5 px-4 rounded-md text-xs font-semibold bg-surface-raised border border-border-control hover:bg-surface-muted text-text-primary shadow-none transition-colors flex items-center justify-center gap-2 cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                >
                    <x-ui.icon name="calendar" size="xs" class="text-text-primary" />
                    <span>Ajukan Reschedule</span>
                </button>

                <button 
                    type="button"
                    @click="$dispatch('open-cancellation')"
                    class="w-full py-2.5 px-4 rounded-md text-xs font-semibold bg-surface-raised border border-danger/30 hover:bg-danger-subtle text-danger shadow-none transition-colors flex items-center justify-center gap-2 cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-danger"
                >
                    <x-ui.icon name="x" size="xs" class="text-danger" />
                    <span>Ajukan Pembatalan</span>
                </button>
            </div>
        @endif

        @if($status === 'Completed')
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <button 
                    type="button"
                    @click="$dispatch('open-testimonial', { 
                        treatment: '{{ addslashes($treatmentName) }}',
                        treatment_id: '{{ is_object($booking->treatment) ? ($booking->item_id ?? $booking->treatment->id ?? '') : ($booking->treatment_id ?? '') }}',
                        booking_code: '{{ addslashes($booking->booking_code ?? $booking->code ?? '') }}'
                    })"
                    class="w-full py-2.5 px-4 rounded-md text-xs font-semibold bg-brand-primary hover:bg-brand-primary-hover text-white shadow-none transition-colors flex items-center justify-center gap-2 cursor-pointer focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                >
                    <svg class="w-4 h-4 text-warning" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path>
                    </svg>
                    <span>Beri Ulasan / Testimoni</span>
                </button>

                <a 
                    href="{{ route('booking') }}?treatment={{ Str::slug($treatmentName) }}" 
                    class="w-full py-2.5 px-4 rounded-md text-xs font-semibold bg-brand-primary hover:bg-brand-primary text-white shadow-none transition-colors flex items-center justify-center gap-2 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    <span>Booking Ulang Treatment</span>
                </a>
            </div>
        @elseif($status === 'Cancelled' || $status === 'Rejected')
            <a 
                href="{{ route('booking') }}?treatment={{ Str::slug($treatmentName) }}" 
                class="w-full py-2.5 px-4 rounded-md text-xs font-semibold bg-brand-primary hover:bg-brand-primary text-white shadow-none transition-colors flex items-center justify-center gap-2 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-focus"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                </svg>
                <span>Booking Ulang Treatment Ini</span>
            </a>
        @endif
    </div>
</div>
