<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Notification;
use Carbon\Carbon;

class CustomerNotificationService
{
    public function bookingSubmitted(Booking $booking): void
    {
        $this->create(
            $booking,
            'booking_submitted',
            'Booking berhasil diajukan',
            sprintf(
                'Booking %s untuk %s sudah diterima dan sedang menunggu konfirmasi admin klinik.',
                $booking->booking_code,
                $booking->treatment?->name ?? 'perawatan terpilih',
            ),
            'calendar',
        );
    }

    public function bookingConfirmed(Booking $booking): void
    {
        $this->create(
            $booking,
            'booking_confirmed',
            'Booking dikonfirmasi',
            sprintf(
                'Booking %s telah dikonfirmasi untuk %s pukul %s WIB.',
                $booking->booking_code,
                $this->schedule($booking),
                $this->time($booking),
            ),
            'check',
        );
    }

    public function bookingRejected(Booking $booking): void
    {
        $this->create(
            $booking,
            'booking_rejected',
            'Booking belum dapat dikonfirmasi',
            sprintf(
                'Booking %s belum dapat dikonfirmasi. Alasan: %s',
                $booking->booking_code,
                $booking->rejection_reason ?: 'silakan hubungi klinik untuk informasi lebih lanjut',
            ),
            'alert-circle',
        );
    }

    public function bookingRescheduled(Booking $booking): void
    {
        $this->create(
            $booking,
            'booking_rescheduled',
            'Jadwal booking diperbarui',
            sprintf(
                'Jadwal booking %s telah dipindahkan ke %s pukul %s WIB.',
                $booking->booking_code,
                $this->schedule($booking),
                $this->time($booking),
            ),
            'calendar',
        );
    }

    public function cancellationApproved(Booking $booking): void
    {
        $this->create(
            $booking,
            'booking_cancelled',
            'Pembatalan booking disetujui',
            sprintf('Permohonan pembatalan booking %s telah disetujui.', $booking->booking_code),
            'x',
        );
    }

    public function cancellationRejected(Booking $booking): void
    {
        $this->create(
            $booking,
            'booking_cancellation_rejected',
            'Pembatalan booking ditolak',
            sprintf(
                'Permohonan pembatalan booking %s belum disetujui. Jadwal booking tetap aktif.',
                $booking->booking_code,
            ),
            'alert-circle',
        );
    }

    public function bookingRescheduleRejected(Booking $booking): void
    {
        $this->create(
            $booking,
            'booking_reschedule_rejected',
            'Permohonan reschedule ditolak',
            sprintf(
                'Permohonan pemindahan jadwal untuk booking %s belum dapat disetujui klinik. Jadwal perawatan tetap aktif pada %s pukul %s WIB.',
                $booking->booking_code,
                $this->schedule($booking),
                $this->time($booking),
            ),
            'alert-circle',
        );
    }

    private function create(
        Booking $booking,
        string $type,
        string $title,
        string $message,
        string $icon,
    ): void {
        if (! $booking->user_id) {
            return;
        }

        Notification::updateOrCreate(
            [
                'user_id' => $booking->user_id,
                'source_key' => sprintf('booking:%s:%s', $booking->id, $type),
            ],
            [
                'title' => $title,
                'message' => $message,
                'icon' => $icon,
                'type' => $type,
                'action_url' => route('customer.booking.show', $booking->id),
            ],
        );
    }

    private function schedule(Booking $booking): string
    {
        return $booking->booking_date?->translatedFormat('l, d F Y') ?? '-';
    }

    private function time(Booking $booking): string
    {
        return $booking->booking_time
            ? Carbon::parse((string) $booking->booking_time)->format('H:i')
            : '-';
    }
}
