@props(['customer', 'hasPaidCompleted' => null])

@php
    $availablePoints = (int) ($customer->available_points ?? $customer->availablePoints ?? 0);
    $expireAt = $customer->points_expire_at ?? null;
    $expiryMonths = (int) \App\Models\Setting::get('points_expiry_months', 6);
    $isExpiringSoon = is_object($expireAt)
        && $expireAt->isFuture()
        && now()->diffInDays($expireAt) <= 30;
    if ($hasPaidCompleted === null) {
        $hasPaidCompleted = (is_object($customer) && method_exists($customer, 'bookings'))
            ? $customer->bookings()
                ->where('status', 'completed')
                ->where('payment_status', 'paid')
                ->where('price', '>', 0)
                ->exists()
            : false;
    }
@endphp

@if($availablePoints > 0 && (!$hasPaidCompleted || $isExpiringSoon))
    <div 
        x-data="{ show: true }" 
        x-show="show" 
        x-transition
        class="bg-warning-subtle border border-warning/30 rounded-lg p-4 sm:p-5 flex flex-col gap-3 shadow-none relative"
    >
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-start gap-3">
                <div class="w-8 h-8 rounded-md bg-warning-subtle text-warning flex items-center justify-center shrink-0 mt-0.5">
                    <x-ui.icon name="clock" size="xs" />
                </div>
                <div>
                    <h4 class="text-xs sm:text-sm font-semibold text-warning font-sans">
                        {{ $isExpiringSoon ? 'Poin Akan Segera Berakhir' : 'Cara Pakai Poin Anda' }}
                    </h4>
                    @if($expireAt)
                        <p class="text-xs text-warning mt-0.5 font-medium leading-relaxed">
                            {{ number_format($availablePoints) }} poin Anda berlaku sampai <strong class="font-bold underline decoration-warning">{{ $expireAt->translatedFormat('d F Y') }}</strong>.
                        </p>
                    @else
                        <p class="text-xs text-warning mt-0.5 leading-relaxed">
                            Anda punya <strong>{{ number_format($availablePoints) }} poin</strong> aktif.
                        </p>
                    @endif
                </div>
            </div>

            <button 
                type="button" 
                @click="show = false" 
                class="min-h-[36px] min-w-[36px] inline-flex items-center justify-center text-warning hover:text-warning p-1 rounded-sm transition-colors cursor-pointer shrink-0 focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-warning"
                title="Tutup pemberitahuan"
                aria-label="Tutup pemberitahuan"
            >
                <x-ui.icon name="x" size="xs" />
            </button>
        </div>

        <p class="text-xs text-warning bg-surface-raised/80 rounded-md p-2.5 border border-warning/30 leading-relaxed">
            @if(!$hasPaidCompleted)
                Poin sudah aktif dan bisa langsung dipakai untuk potongan bayar setelah treatment berbayar pertama Anda selesai.
            @else
                Poin otomatis diperpanjang {{ $expiryMonths }} bulan setiap Anda treatment atau belanja produk skincare.
            @endif
        </p>

        <div class="flex flex-wrap items-center justify-between gap-2">
            <a 
                href="{{ route('booking') }}" 
                class="inline-flex items-center justify-center gap-1.5 px-3.5 min-h-[44px] w-full sm:w-auto rounded-md text-xs font-semibold bg-warning hover:bg-warning/90 text-white transition-colors shadow-none focus-visible:outline-hidden focus-visible:ring-2 focus-visible:ring-warning"
            >
                <x-ui.icon name="calendar-days" size="xs" />
                <span>{{ $hasPaidCompleted ? 'Pakai Poin Sekarang' : 'Buat Booking Pertama' }}</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>
    </div>
@endif
