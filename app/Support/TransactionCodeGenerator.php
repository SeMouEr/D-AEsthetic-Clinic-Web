<?php

namespace App\Support;

use App\Models\Booking;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class TransactionCodeGenerator
{
    /**
     * Generate a unified transaction code (TRX-YYYYMMDD-XXXX) unique across
     * both bookings and orders for the given date.
     */
    public static function generateNext(?CarbonInterface $forDate = null): string
    {
        $date = $forDate ? Carbon::instance($forDate) : Carbon::now();
        $prefix = 'TRX-'.$date->format('Ymd').'-';

        $bookingCodes = DB::table('bookings')
            ->where('booking_code', 'like', $prefix.'%')
            ->pluck('booking_code');

        $orderCodes = DB::table('orders')
            ->where('order_code', 'like', $prefix.'%')
            ->pluck('order_code');

        $maxSequence = 0;

        foreach ($bookingCodes->merge($orderCodes) as $code) {
            if (preg_match('/^'.preg_quote($prefix, '/').'(\d+)/', (string) $code, $matches) === 1) {
                $sequence = (int) $matches[1];
                if ($sequence > $maxSequence) {
                    $maxSequence = $sequence;
                }
            }
        }

        $nextSequence = $maxSequence + 1;

        do {
            $candidate = $prefix.str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
            $nextSequence++;
        } while (self::codeExists($candidate));

        return $candidate;
    }

    /**
     * Resolve the order_code linked to a Booking.
     * Reuses booking_code directly for the first invoice, and appends -2, -3, ...
     * when re-invoicing after a reopen/refund.
     */
    public static function forBookingOrder(Booking $booking): string
    {
        $baseCode = trim((string) $booking->booking_code);

        if ($baseCode === '') {
            $date = $booking->created_at instanceof CarbonInterface ? $booking->created_at : null;

            return self::generateNext($date);
        }

        if (! DB::table('orders')->where('order_code', $baseCode)->exists()) {
            return $baseCode;
        }

        $attempt = 2;

        while (DB::table('orders')->where('order_code', "{$baseCode}-{$attempt}")->exists()) {
            $attempt++;
        }

        return "{$baseCode}-{$attempt}";
    }

    /**
     * Check whether a candidate code already exists on either bookings or orders.
     */
    public static function codeExists(string $code): bool
    {
        return DB::table('bookings')
            ->where('booking_code', $code)
            ->orWhere('transaction_code', $code)
            ->exists()
            || DB::table('orders')
                ->where('order_code', $code)
                ->exists();
    }
}
