@props(['booking'])

@if(! $booking)
    <div class="rounded-lg border border-border-default bg-surface-raised p-5 sm:p-6 text-center">
        <div class="flex flex-col items-center justify-center py-6">
            <div class="flex h-12 w-12 items-center justify-center rounded-md bg-surface-muted text-text-secondary border border-border-subtle mb-3">
                <x-ui.icon name="calendar" size="md" />
            </div>
            <h3 class="text-base font-semibold text-text-primary">Belum ada booking aktif</h3>
            <p class="mt-1 max-w-sm text-xs leading-relaxed text-text-secondary">Buat reservasi treatment untuk melihat jadwal kunjungan Anda di sini.</p>
            <div class="mt-4">
                <x-ui.button variant="primary" size="sm" :href="route('booking')">
                    Buat Booking Treatment
                </x-ui.button>
            </div>
        </div>
    </div>
@else
@php
    $isEloquent = $booking instanceof \App\Models\Booking;

    if ($isEloquent) {
        $treatmentName = $booking->treatments_summary ?: ($booking->treatment?->name ?? '—');
        $categoryName  = $booking->treatment?->categories?->first()?->name
            ?? $booking->treatment?->category?->name
            ?? '—';
        $imageUrl      = $booking->treatment?->image_url
            ?? ($booking->treatment?->image ? asset($booking->treatment->image) : null);
        $dateFormatted = $booking->booking_date
            ? \Carbon\Carbon::parse($booking->booking_date)->translatedFormat('d F Y')
            : '—';
        $timeFormatted = $booking->booking_time
            ? \Carbon\Carbon::parse($booking->booking_time)->format('H:i')
            : '—';
        $bookingCode   = $booking->booking_code ?? '—';
        $resolvedPrice = $booking->price ?? $booking->estimated_price ?? null;
        $priceFormatted = $resolvedPrice !== null
            ? 'Rp ' . number_format((float) $resolvedPrice, 0, ',', '.')
            : null;
        $rawStatus     = ucfirst(strtolower($booking->status ?? 'pending'));
        $status        = $rawStatus;
        $rawPayment    = ucfirst(strtolower($booking->payment_status ?? 'unpaid'));
        $paymentStatus = $rawPayment;
        $paymentMethod = $booking->payment_method ?? null;
        $pointsEarned  = $booking->points_earned ?? 0;
        $cancellationReason = $booking->cancellation_reason ?? null;
    } else {
        $treatmentName = $booking->treatment ?? '—';
        $categoryName  = $booking->category ?? '—';
        $imageUrl      = isset($booking->image) ? asset($booking->image) : null;
        $dateFormatted = $booking->date ?? '—';
        $timeFormatted = $booking->time ?? '—';
        $bookingCode   = $booking->code ?? '—';
        $priceFormatted = $booking->price ?? null;
        $status        = $booking->status ?? 'Pending';
        $paymentStatus = $booking->paymentStatus ?? 'Unpaid';
        $paymentMethod = $booking->paymentMethod ?? null;
        $pointsEarned  = $booking->pointsEarned ?? 0;
        $cancellationReason = $booking->cancellationReason ?? null;
    }

    if ($isEloquent && $booking instanceof \App\Models\Booking) {
        $waUrl = $booking->whatsapp_clinic_url;
    } else {
        $clinicName = (string) \App\Models\Setting::get('clinic_name', "D'AEsthetic Clinic by dr. Eny");
        $waUrl = \App\Support\WhatsAppHelper::makeUrl(
            $clinicContact['whatsapp'] ?? \App\Support\WhatsAppHelper::clinicWhatsApp(),
            "Halo Admin {$clinicName}.\n\nSaya ingin mengonfirmasi booking saya:\nKode booking: {$bookingCode}\nTreatment: {$treatmentName}\nTanggal: {$dateFormatted}\nJam: {$timeFormatted} WIB\n\nMohon dibantu konfirmasinya. Terima kasih!"
        );
    }
    $detailId = $isEloquent ? $booking->id : ($booking->id ?? $bookingCode);
@endphp

<div class="bg-surface-raised rounded-lg border border-border-default overflow-hidden transition-colors hover:border-border-strong p-5 sm:p-6">
    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
        <!-- Main Details -->
        <div class="flex items-start gap-4">
            @if($imageUrl)
                <img 
                    src="{{ $imageUrl }}" 
                    alt="{{ $treatmentName }}" 
                    class="w-16 h-16 sm:w-20 sm:h-20 rounded-md object-cover shrink-0 bg-surface-muted border border-border-subtle"
                    onerror="this.src='/images/placeholder/treatment.jpg'; this.onerror=null;"
                 loading="lazy" decoding="async" />
            @endif

            <div class="space-y-1.5 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <x-customer.booking-status :status="$status" />
                    <x-customer.payment-status :status="$paymentStatus" :method="$paymentMethod" />
                    @if($isEloquent && $booking->hasPendingCancellation())
                        <x-ui.badge variant="danger" size="sm">Batal Diajukan</x-ui.badge>
                    @elseif($isEloquent && $booking->hasPendingReschedule())
                        <x-ui.badge variant="warning" size="sm">Reschedule Diajukan</x-ui.badge>
                    @endif
                </div>

                <h3 class="text-base sm:text-lg font-sans font-semibold text-text-primary leading-tight">
                    {{ $treatmentName }}
                </h3>

                <div class="flex items-center gap-2 text-xs text-text-secondary">
                    <span class="inline-flex items-center gap-1 font-medium">
                        <x-ui.icon name="calendar" size="xs" />
                        {{ $dateFormatted }}
                    </span>
                    <span>&bull;</span>
                    <span class="inline-flex items-center gap-1 font-medium">
                        <x-ui.icon name="clock" size="xs" />
                        {{ $timeFormatted }} WIB
                    </span>
                </div>

                <div class="flex items-center gap-2 text-xs pt-0.5">
                    <span class="text-text-secondary">Kode Booking:</span>
                    <span class="font-mono font-medium text-text-primary bg-surface-muted px-1.5 py-0.5 rounded-sm text-xs select-all border border-border-subtle">
                        {{ $bookingCode }}
                    </span>
                </div>

                @if($priceFormatted)
                    <div class="text-xs pt-0.5">
                        <span class="text-text-secondary">Biaya:</span>
                        <span class="font-semibold text-text-primary ml-1 tabular-nums">{{ $priceFormatted }}</span>
                    </div>
                @endif
            </div>
        </div>

        <!-- Right Status Summary -->
        <div class="sm:text-right flex sm:flex-col justify-between items-center sm:items-end border-t sm:border-t-0 pt-3 sm:pt-0 border-border-subtle">
            @if(strtolower($status) === 'completed' && $pointsEarned > 0)
                <x-ui.badge variant="success" size="sm">
                    +{{ $pointsEarned }} Poin Didapat
                </x-ui.badge>
            @endif
        </div>
    </div>

    <!-- Status specific alert messages -->
    @if($isEloquent && $booking->hasPendingCancellation())
        <div class="mt-4 p-3 bg-danger-subtle rounded-md border border-danger/30 text-xs text-danger flex items-center gap-2">
            <x-ui.icon name="alert-triangle" size="xs" />
            <span>Pengajuan pembatalan booking sedang ditinjau oleh tim klinik.</span>
        </div>
    @elseif($isEloquent && $booking->hasPendingReschedule())
        <div class="mt-4 p-3 bg-warning-subtle rounded-md border border-warning/30 text-xs text-warning flex items-center gap-2">
            <x-ui.icon name="clock" size="xs" />
            <span>Pengajuan pindah jadwal ke {{ $booking->reschedule_requested_date ? $booking->reschedule_requested_date->translatedFormat('d M Y') : '' }} ({{ $booking->reschedule_requested_time }} WIB) sedang diproses.</span>
        </div>
    @elseif(strtolower($status) === 'pending')
        <div class="mt-4 p-3 bg-warning-subtle rounded-md border border-warning/30 text-xs text-warning flex items-center gap-2">
            <x-ui.icon name="info" size="xs" />
            <span>Booking Anda sedang menunggu konfirmasi dari tim {{ $clinicContact['name'] ?? "D'AEsthetic Clinic" }}.</span>
        </div>
    @elseif(strtolower($status) === 'cancelled' && $cancellationReason)
        <div class="mt-4 p-3 bg-danger-subtle rounded-md border border-danger/30 text-xs text-danger flex items-center gap-2">
            <x-ui.icon name="alert-circle" size="xs" />
            <span>Alasan Pembatalan: <strong class="font-semibold">{{ $cancellationReason }}</strong></span>
        </div>
    @elseif(strtolower($status) === 'rejected')
        <div class="mt-4 p-3 bg-surface-muted rounded-md border border-border-subtle text-xs text-text-secondary flex items-center gap-2">
            <x-ui.icon name="alert-circle" size="xs" />
            <span>Maaf, booking ini tidak dapat dikonfirmasi oleh tim klinik. Silakan hubungi kami untuk informasi lebih lanjut.</span>
        </div>
    @endif

    <!-- Actions Area -->
    <div class="mt-4 pt-4 border-t border-border-subtle flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
            <x-ui.button 
                variant="primary" 
                size="sm" 
                :href="route('customer.booking.show', ['id' => $detailId])"
                class="min-h-[44px] flex-1 sm:flex-initial justify-center"
            >
                Lihat Detail
            </x-ui.button>

            @if(strtolower($status) === 'pending')
                <x-ui.button 
                    variant="whatsapp" 
                    size="sm" 
                    :href="$waUrl" 
                    target="_blank" 
                    rel="noopener noreferrer"
                    iconLeft="whatsapp"
                    class="min-h-[44px] flex-1 sm:flex-initial justify-center"
                >
                    Konfirmasi WA
                </x-ui.button>
            @endif
        </div>

        @if(strtolower($status) === 'completed')
            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                <button 
                    type="button"
                    @click="$dispatch('open-testimonial', { 
                        treatment: '{{ addslashes($treatmentName) }}',
                        treatment_id: '{{ $isEloquent ? ($booking->item_id ?? $booking->treatment?->id) : ($booking->treatment_id ?? '') }}',
                        booking_code: '{{ addslashes($bookingCode) }}'
                    })"
                    class="min-h-[44px] px-3.5 py-2 rounded-md text-xs font-medium text-text-primary bg-surface-raised hover:bg-surface-muted border border-border-default transition-colors inline-flex items-center justify-center gap-1.5 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-secondary flex-1 sm:flex-initial"
                >
                    <x-ui.icon name="star" size="xs" class="text-warning" />
                    <span>Beri Testimoni</span>
                </button>
                <x-ui.button 
                    variant="secondary"
                    size="sm"
                    :href="route('booking') . '?treatment=' . Str::slug($treatmentName)"
                    class="min-h-[44px] flex-1 sm:flex-initial justify-center"
                >
                    Booking Lagi
                </x-ui.button>
            </div>
        @elseif(strtolower($status) === 'cancelled' || strtolower($status) === 'rejected')
            <x-ui.button 
                variant="secondary"
                size="sm"
                :href="route('booking') . '?treatment=' . Str::slug($treatmentName)"
                iconLeft="rotate-ccw"
                class="min-h-[44px] w-full sm:w-auto justify-center"
            >
                Booking Ulang
            </x-ui.button>
        @endif
    </div>
</div>
@endif
