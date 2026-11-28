@props(['booking'])

@php
    $status = strtolower((string) ($booking->getRawOriginal('status') ?? $booking->status ?? 'pending'));
@endphp

<div class="bg-surface-raised rounded-lg border border-border-default overflow-hidden shadow-none p-6 sm:p-7">
    <h3 class="text-base font-sans font-semibold text-text-primary mb-4 pb-3 border-b border-border-default">
        Status & Linimasa Booking
    </h3>

    <div class="relative pl-6 space-y-6 before:absolute before:left-2.5 before:top-2 before:bottom-2 before:w-0.5 before:bg-border-default">
        <!-- Step 1: Dibuat -->
        <div class="relative">
            <div class="absolute -left-6 top-0.5 w-5 h-5 rounded-full bg-success border-4 border-white shadow-none flex items-center justify-center"></div>
            <div>
                <p class="text-xs font-semibold text-text-primary">Booking Berhasil Diajukan</p>
                <p class="text-xs text-text-muted mt-0.5">Permintaan jadwal perawatan Anda telah tercatat di sistem klinik.</p>
            </div>
        </div>

        <!-- Step 2: Hubungi Admin / Konfirmasi WhatsApp -->
        <div class="relative">
            <div class="absolute -left-6 top-0.5 w-5 h-5 rounded-full bg-success border-4 border-white shadow-none flex items-center justify-center"></div>
            <div>
                <p class="text-xs font-semibold text-text-primary">Konfirmasi via WhatsApp</p>
                <p class="text-xs text-text-secondary mt-0.5">Kirimkan bukti resi booking ke WhatsApp klinik untuk verifikasi instan slot perawatan dan konsultasi awal.</p>
                <a 
                    href="{{ $booking->whatsapp_clinic_url }}" 
                    target="_blank" 
                    rel="noopener noreferrer" 
                    class="mt-2 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-success-subtle text-success hover:bg-success-subtle/80 border border-success/30 text-xs font-medium transition-colors focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-success"
                >
                    <x-ui.icon name="whatsapp" size="xs" />
                    <span>Kirim Resi ke WhatsApp Admin &rarr;</span>
                </a>
            </div>
        </div>

        <!-- Step 3: Verifikasi Jadwal -->
        <div class="relative">
            @if($status === 'pending')
                <div class="absolute -left-6 top-0.5 w-5 h-5 rounded-full bg-warning border-4 border-white shadow-none animate-pulse"></div>
                <div>
                    <p class="text-xs font-semibold text-warning">Menunggu Konfirmasi Admin</p>
                    <p class="text-xs text-warning mt-0.5">Admin klinik sedang memeriksa ketersediaan slot dan ruangan perawatan.</p>
                </div>
            @elseif($status === 'rejected')
                <div class="absolute -left-6 top-0.5 w-5 h-5 rounded-full bg-danger border-4 border-white shadow-none"></div>
                <div>
                    <p class="text-xs font-semibold text-danger">Jadwal Tidak Tersedia</p>
                    <p class="text-xs text-danger mt-0.5">{{ $booking->rejectionReason ?? 'Admin tidak dapat mengonfirmasi jadwal ini. Silakan jadwalkan ulang.' }}</p>
                </div>
            @else
                <div class="absolute -left-6 top-0.5 w-5 h-5 rounded-full bg-success border-4 border-white shadow-none"></div>
                <div>
                    <p class="text-xs font-semibold text-text-primary">Jadwal Dikonfirmasi</p>
                    <p class="text-xs text-text-muted mt-0.5">Slot dan ruang perawatan telah disiapkan untuk kedatangan Anda.</p>
                </div>
            @endif
        </div>

        @if($booking->hasPendingCancellation())
            <div class="relative">
                <div class="absolute -left-6 top-0.5 w-5 h-5 rounded-full bg-danger border-4 border-white shadow-none animate-pulse"></div>
                <div class="p-3 bg-danger-subtle rounded-md border border-danger/30">
                    <p class="text-xs font-bold text-danger">Permohonan Pembatalan Sedang Ditinjau</p>
                    <p class="text-xs text-danger mt-0.5">Pengajuan pembatalan telah diterima dan sedang menunggu persetujuan admin klinik.</p>
                </div>
            </div>
        @elseif($booking->hasPendingReschedule())
            <div class="relative">
                <div class="absolute -left-6 top-0.5 w-5 h-5 rounded-full bg-warning border-4 border-white shadow-none animate-pulse"></div>
                <div class="p-3 bg-warning-subtle rounded-md border border-warning/30">
                    <p class="text-xs font-bold text-warning">Permohonan Reschedule Sedang Ditinjau</p>
                    <p class="text-xs text-warning mt-0.5">Pengajuan pindah ke {{ $booking->reschedule_requested_date ? $booking->reschedule_requested_date->translatedFormat('d M Y') : '' }} ({{ $booking->reschedule_requested_time }} WIB) sedang ditinjau.</p>
                </div>
            </div>
        @endif

        <!-- Step 4: Perawatan di Klinik / Pembatalan -->
        @if($status === 'cancelled')
            <div class="relative">
                <div class="absolute -left-6 top-0.5 w-5 h-5 rounded-full bg-danger border-4 border-white shadow-none"></div>
                <div>
                    <p class="text-xs font-semibold text-danger">Booking Dibatalkan</p>
                    <p class="text-xs text-danger mt-0.5">{{ $booking->cancellationReason ?? 'Permintaan pembatalan telah diproses.' }}</p>
                </div>
            </div>
        @else
            <div class="relative">
                <div class="absolute -left-6 top-0.5 w-5 h-5 rounded-full {{ $status === 'completed' ? 'bg-success' : 'bg-surface-muted border-border-default' }} border-4 border-white shadow-none"></div>
                <div>
                    <p class="text-xs font-semibold {{ $status === 'completed' ? 'text-text-primary' : 'text-text-muted' }}">
                        {{ $status === 'completed' ? 'Perawatan Selesai Dilakukan' : 'Kedatangan & Treatment di Klinik' }}
                    </p>
                    <p class="text-xs text-text-muted mt-0.5">
                        @if($status === 'completed')
                            Treatment selesai. Poin reward loyalty telah ditambahkan ke akun Anda.
                        @else
                            Silakan hadir 10 menit sebelum jadwal perawatan: <strong>{{ $booking->date }} ({{ $booking->time }} WIB)</strong>.
                        @endif
                    </p>
                </div>
            </div>
        @endif
    </div>
</div>
