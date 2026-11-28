@extends('layouts.customer')

@section('page')
    @php
        $status = ucfirst($booking->status ?? 'Pending');
        $treatmentName = is_object($booking->treatment) ? ($booking->treatment->name ?? 'Treatment Medis') : ($booking->treatment ?? 'Treatment Medis');
    @endphp

    <div 
        x-data="{
            showSuccessModal: {{ session('just_booked') ? 'true' : 'false' }},
            rescheduleState: null,
            cancellationState: null,
            handleReschedule(detail) {
                this.rescheduleState = detail;
            },
            handleCancellation(detail) {
                this.cancellationState = detail;
            }
        }"
        @reschedule-requested.window="handleReschedule($event.detail)"
        @cancellation-requested.window="handleCancellation($event.detail)"
        class="max-w-3xl mx-auto space-y-6"
    >
        @if(session('testimonial_success'))
            <div class="p-4 rounded-md bg-surface-raised border border-border-default text-text-primary text-xs flex items-center gap-3">
                <div class="w-8 h-8 rounded-md bg-success-subtle text-success flex items-center justify-center shrink-0 border border-success/20">
                    <x-ui.icon name="check" size="xs" />
                </div>
                <div>
                    <h5 class="font-bold text-text-primary">Ulasan Berhasil Terkirim!</h5>
                    <p class="text-text-secondary text-xs mt-0.5">{{ session('testimonial_success') }}</p>
                </div>
            </div>
        @endif

        <!-- Back Navigation -->
        <div class="flex items-center justify-between pb-2 border-b border-border-subtle">
            <a 
                href="{{ route('customer.bookings') }}" 
                class="inline-flex items-center min-h-[44px] text-xs font-semibold text-text-secondary hover:text-text-primary transition-colors gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary rounded-sm"
            >
                <x-ui.icon name="chevron-left" size="xs" />
                <span>Kembali ke Riwayat Booking</span>
            </a>

            <span class="text-xs font-mono text-text-muted font-semibold select-all bg-surface-raised px-2.5 py-1 rounded-sm border border-border-control shadow-none">
                {{ $booking->code }}
            </span>
        </div>

        <!-- Detail Header -->
        <div class="bg-brand-primary rounded-lg p-6 sm:p-8 text-text-inverse relative border border-brand-primary space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <x-customer.booking-status :status="$status" size="md" />
                <span class="text-xs text-brand-secondary font-mono tracking-wider">{{ $booking->code }}</span>
            </div>

            <h1 class="text-2xl sm:text-3xl font-sans font-semibold text-text-inverse">
                {{ $treatmentName }}
            </h1>

            <p class="text-xs sm:text-sm text-brand-secondary flex items-center gap-2">
                <span>{{ $booking->date }}</span>
                <span>&bull;</span>
                <span>{{ $booking->time }} WIB</span>
            </p>
        </div>

        <!-- Session Success Flash Alert -->
        @if(session('success'))
            <div class="bg-success-subtle border border-success/30 text-success p-4 rounded-lg text-xs flex items-center gap-2">
                <x-ui.icon name="check-circle" size="xs" class="shrink-0" />
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <!-- Database-backed Pending Cancellation Notice -->
        @if($booking->hasPendingCancellation())
            <div class="bg-danger-subtle border border-danger/30 rounded-lg p-5 text-xs text-danger space-y-2">
                <div class="flex items-start gap-3.5">
                    <div class="w-8 h-8 rounded-md bg-danger text-text-inverse flex items-center justify-center shrink-0 mt-0.5">
                        <x-ui.icon name="alert-triangle" size="xs" />
                    </div>
                    <div class="space-y-1.5 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded-sm bg-danger/20 text-danger font-bold uppercase text-xs">
                                Menunggu Review Tim Klinik
                            </span>
                            <span class="font-semibold text-text-primary">Pengajuan Pembatalan</span>
                        </div>
                        <h4 class="font-bold text-sm text-text-primary">Permohonan pembatalan booking sedang diproses tim D'AEsthetic Clinic.</h4>
                        @if($booking->cancellation_reason)
                            <div class="p-2.5 bg-surface-raised rounded-md border border-border-default text-text-primary">
                                <span class="font-semibold text-xs text-text-secondary block mb-0.5">Alasan Pembatalan:</span>
                                <p class="italic font-medium">"{{ $booking->cancellation_reason }}"</p>
                            </div>
                        @endif
                        @if($booking->points_used > 0)
                            <p class="text-xs text-text-secondary">
                                <strong>Poin Reward:</strong> Potongan poin sebanyak <strong>{{ number_format($booking->points_used, 0, ',', '.') }} Poin</strong> akan secara otomatis dikembalikan ke saldo poin Anda jika pembatalan disetujui.
                            </p>
                        @endif
                        <p class="text-xs text-text-secondary">
                            Tim kami akan memproses verifikasi secepatnya. Jika ada hal mendesak, silakan hubungi admin via WhatsApp.
                        </p>
                    </div>
                </div>
            </div>
        @endif

        <!-- Database-backed Pending Reschedule Notice -->
        @if($booking->hasPendingReschedule())
            <div class="bg-warning-subtle border border-warning/30 rounded-lg p-5 text-xs text-warning space-y-2">
                <div class="flex items-start gap-3.5">
                    <div class="w-8 h-8 rounded-md bg-warning text-text-inverse flex items-center justify-center shrink-0 mt-0.5">
                        <x-ui.icon name="clock" size="xs" />
                    </div>
                    <div class="space-y-1.5 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded-sm bg-warning/20 text-warning font-bold uppercase text-xs">
                                Menunggu Persetujuan Admin
                            </span>
                            <span class="font-semibold text-text-primary">Pengajuan Reschedule</span>
                        </div>
                        <h4 class="font-bold text-sm text-text-primary">
                            Anda mengajukan perpindahan jadwal ke: <strong>{{ $booking->reschedule_requested_date ? $booking->reschedule_requested_date->translatedFormat('l, d F Y') : '-' }} pukul {{ $booking->reschedule_requested_time }} WIB</strong>
                        </h4>
                        @if($booking->reschedule_reason)
                            <div class="p-2.5 bg-surface-raised rounded-md border border-border-default text-text-primary">
                                <span class="font-semibold text-xs text-text-secondary block mb-0.5">Alasan Reschedule:</span>
                                <p class="italic font-medium">"{{ $booking->reschedule_reason }}"</p>
                            </div>
                        @endif
                        <p class="text-xs text-text-secondary">
                            Jadwal semula Anda ({{ $booking->date }}, {{ $booking->time }} WIB) tetap aktif hingga admin menyetujui jadwal baru.
                        </p>
                    </div>
                </div>
            </div>
        @endif

        <!-- Rejection Alerts -->
        @if($booking->cancellation_status === 'rejected')
            <div class="bg-danger-subtle border border-danger/30 rounded-lg p-4 text-xs text-danger flex items-start gap-3">
                <x-ui.icon name="alert-circle" size="sm" class="shrink-0 mt-0.5" />
                <div>
                    <h5 class="font-bold text-text-primary">Permohonan Pembatalan Tidak Disetujui</h5>
                    <p class="text-text-secondary text-xs mt-0.5">Permohonan pembatalan sebelumnya belum dapat disetujui. Jadwal booking Anda tetap aktif sesuai jadwal semula.</p>
                </div>
            </div>
        @endif

        @if($booking->reschedule_status === 'rejected')
            <div class="bg-warning-subtle border border-warning/30 rounded-lg p-4 text-xs text-warning flex items-start gap-3">
                <x-ui.icon name="info" size="sm" class="shrink-0 mt-0.5" />
                <div>
                    <h5 class="font-bold text-text-primary">Permohonan Reschedule Tidak Disetujui</h5>
                    <p class="text-text-secondary text-xs mt-0.5">Permohonan perubahan jadwal sebelumnya belum dapat dipenuhi klinik. Jadwal booking Anda tetap berlaku pada <strong>{{ $booking->date }} pukul {{ $booking->time }} WIB</strong>.</p>
                </div>
            </div>
        @endif

        <!-- Quick WhatsApp Confirmation Card (Top Action) -->
        <div class="rounded-lg border border-border-default bg-surface-raised p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-start gap-3.5">
                <div class="w-10 h-10 rounded-md bg-surface-muted text-text-primary flex items-center justify-center shrink-0 border border-border-subtle">
                    <x-ui.icon name="whatsapp" size="md" />
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h3 class="text-sm font-bold text-text-primary">Konfirmasi Cepat via WhatsApp</h3>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-sm text-xs font-bold bg-success-subtle text-success">
                            Respon Cepat
                        </span>
                    </div>
                    <p class="text-xs text-text-secondary mt-1 leading-relaxed font-sans">
                        Kirimkan rincian resi booking ini langsung ke Admin klinik untuk konfirmasi jadwal lebih cepat.
                    </p>
                </div>
            </div>
            <x-ui.button 
                variant="whatsapp"
                size="sm"
                href="{{ $booking->whatsapp_clinic_url }}" 
                target="_blank" 
                rel="noopener noreferrer" 
                iconLeft="whatsapp"
                class="min-h-[44px] shrink-0 justify-center font-semibold"
            >
                Kirim Resi ke WhatsApp Admin
            </x-ui.button>
        </div>

        <!-- Booking Information Structured Detail Card -->
        <x-customer.booking-detail :booking="$booking" />

        <!-- Timeline -->
        <x-customer.booking-timeline :booking="$booking" />

        <!-- Actions -->
        <x-customer.booking-actions :booking="$booking" />

        <!-- Modals -->
        <x-customer.reschedule-modal :booking="$booking" />
        <x-customer.cancellation-modal :booking="$booking" />

        <!-- Success Popup Modal (Shown automatically upon first booking) -->
        <div 
            x-show="showSuccessModal" 
            x-cloak 
            class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-brand-primary/80"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            role="dialog"
            aria-modal="true"
        >
            <div 
                class="relative w-full max-w-md max-h-[90dvh] overflow-y-auto rounded-lg border border-border-default bg-surface-raised p-6 sm:p-7 text-center space-y-5 shadow-overlay"
                @click.outside="showSuccessModal = false"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="translate-y-2 opacity-0"
                x-transition:enter-end="translate-y-0 opacity-100"
            >
                <!-- Success Icon Badge -->
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-md bg-success-subtle border border-success/30 text-success">
                    <x-ui.icon name="check-circle" size="md" />
                </div>

                <!-- Title & Description -->
                <div class="space-y-1.5">
                    <h3 class="font-sans text-xl font-bold text-text-primary">Booking Berhasil Diajukan!</h3>
                    <p class="text-xs sm:text-sm text-text-secondary leading-relaxed font-sans">
                        Permintaan jadwal perawatan Anda telah terdaftar di sistem. Kirimkan konfirmasi ke WhatsApp Admin agar segera diverifikasi oleh tim medis.
                    </p>
                </div>

                <!-- Resi Summary Box -->
                <div class="p-4 rounded-md bg-surface-raised border border-border-control text-left space-y-2 text-xs shadow-none">
                    <div class="flex items-center justify-between pb-2 border-b border-border-subtle">
                        <span class="text-text-muted font-medium">Kode Booking</span>
                        <span class="font-mono font-bold text-text-primary bg-surface px-2 py-0.5 rounded-sm border border-border-subtle">{{ $booking->code }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-text-muted">Perawatan</span>
                        <span class="font-semibold text-text-primary truncate max-w-[200px]">{{ $treatmentName }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-text-muted">Jadwal</span>
                        <span class="font-medium text-text-primary">{{ $booking->date }} • {{ $booking->time }} WIB</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-text-muted">Biaya Perawatan</span>
                        <span class="font-bold text-text-primary text-sm tabular-nums">
                            {{ is_numeric($booking->price) ? 'Rp ' . number_format((float) $booking->price, 0, ',', '.') : ($booking->price ?? '-') }}
                        </span>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="space-y-2 pt-1">
                    <x-ui.button 
                        variant="whatsapp"
                        size="md"
                        href="{{ $booking->whatsapp_clinic_url }}" 
                        target="_blank" 
                        rel="noopener noreferrer" 
                        @click="showSuccessModal = false"
                        iconLeft="whatsapp"
                        class="w-full justify-center min-h-[44px]"
                    >
                        Kirim Resi ke WhatsApp Admin &rarr;
                    </x-ui.button>

                    <button 
                        type="button" 
                        @click="showSuccessModal = false"
                        class="w-full py-2.5 px-4 min-h-[44px] rounded-md text-xs font-medium text-text-secondary bg-surface-muted hover:bg-surface border border-border-default transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary"
                    >
                        Tutup & Lihat Resi di Halaman
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection
