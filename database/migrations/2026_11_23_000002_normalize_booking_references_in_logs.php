<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('inventory_movements')) {
            DB::table('inventory_movements')
                ->where('reference_type', 'Appointment')
                ->update(['reference_type' => 'Booking']);

            DB::table('inventory_movements')
                ->where('notes', 'like', '%Booking Appointment%')
                ->update([
                    'notes' => DB::raw("REPLACE(notes, 'Booking Appointment', 'Booking')"),
                ]);
        }

        if (Schema::hasTable('audit_logs')) {
            DB::table('audit_logs')
                ->where('action', 'appointment.reopened')
                ->update(['action' => 'booking.reopened']);
        }

        if (Schema::hasTable('point_transactions')) {
            DB::table('point_transactions')
                ->where('idempotency_key', 'like', 'referral_recurring_%_apt_%')
                ->update([
                    'idempotency_key' => DB::raw("REPLACE(idempotency_key, '_apt_', '_booking_')"),
                ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('inventory_movements')) {
            DB::table('inventory_movements')
                ->where('reference_type', 'Booking')
                ->update(['reference_type' => 'Appointment']);
        }

        if (Schema::hasTable('audit_logs')) {
            DB::table('audit_logs')
                ->where('action', 'booking.reopened')
                ->update(['action' => 'appointment.reopened']);
        }

        if (Schema::hasTable('point_transactions')) {
            DB::table('point_transactions')
                ->where('idempotency_key', 'like', 'referral_recurring_%_booking_%')
                ->update([
                    'idempotency_key' => DB::raw("REPLACE(idempotency_key, '_booking_', '_apt_')"),
                ]);
        }
    }
};
