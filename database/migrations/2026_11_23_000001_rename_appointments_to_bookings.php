<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'appointment_id')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->dropForeign(['appointment_id']);
            });

            Schema::table('orders', function (Blueprint $table): void {
                $table->dropIndex(['appointment_id']);
            });
        }

        if (Schema::hasTable('appointment_items') && Schema::hasColumn('appointment_items', 'appointment_id')) {
            Schema::table('appointment_items', function (Blueprint $table): void {
                $table->dropForeign(['appointment_id']);
            });

            Schema::table('appointment_items', function (Blueprint $table): void {
                $table->dropIndex(['appointment_id', 'item_id']);
            });
        }

        if (Schema::hasTable('appointments') && ! Schema::hasTable('bookings')) {
            Schema::rename('appointments', 'bookings');
        }

        if (Schema::hasTable('bookings')) {
            if (Schema::hasColumn('bookings', 'appointment_date')) {
                Schema::table('bookings', function (Blueprint $table): void {
                    $table->renameColumn('appointment_date', 'booking_date');
                });
            }

            if (Schema::hasColumn('bookings', 'appointment_time')) {
                Schema::table('bookings', function (Blueprint $table): void {
                    $table->renameColumn('appointment_time', 'booking_time');
                });
            }
        }

        if (Schema::hasTable('appointment_items') && ! Schema::hasTable('booking_items')) {
            Schema::rename('appointment_items', 'booking_items');
        }

        if (Schema::hasTable('booking_items') && Schema::hasColumn('booking_items', 'appointment_id')) {
            Schema::table('booking_items', function (Blueprint $table): void {
                $table->renameColumn('appointment_id', 'booking_id');
            });

            Schema::table('booking_items', function (Blueprint $table): void {
                $table->foreign('booking_id')->references('id')->on('bookings')->cascadeOnDelete();
                $table->index(['booking_id', 'item_id']);
            });
        }

        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'appointment_id')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->renameColumn('appointment_id', 'booking_id');
            });

            Schema::table('orders', function (Blueprint $table): void {
                $table->foreign('booking_id')->references('id')->on('bookings')->nullOnDelete();
                $table->index('booking_id');
            });
        }

        if (Schema::hasTable('bookings')) {
            DB::table('bookings')
                ->where('before_photo_path', 'like', 'appointment-photos/%')
                ->update([
                    'before_photo_path' => DB::raw("REPLACE(before_photo_path, 'appointment-photos/', 'booking-photos/')"),
                ]);

            DB::table('bookings')
                ->where('after_photo_path', 'like', 'appointment-photos/%')
                ->update([
                    'after_photo_path' => DB::raw("REPLACE(after_photo_path, 'appointment-photos/', 'booking-photos/')"),
                ]);
        }

        if (Schema::hasTable('notifications')) {
            DB::table('notifications')
                ->where('action_url', 'like', '%/admin/appointments%')
                ->update([
                    'action_url' => DB::raw("REPLACE(action_url, '/admin/appointments', '/admin/bookings')"),
                ]);

            DB::table('notifications')
                ->where('action_url', 'like', '%/account/appointments%')
                ->update([
                    'action_url' => DB::raw("REPLACE(action_url, '/account/appointments', '/account/bookings')"),
                ]);

            DB::table('notifications')
                ->where('source_key', 'like', 'appointment:%')
                ->update([
                    'source_key' => DB::raw("REPLACE(source_key, 'appointment:', 'booking:')"),
                ]);
        }

        if (Schema::hasTable('point_transactions')) {
            DB::table('point_transactions')
                ->where('source', 'Appointment')
                ->update(['source' => 'Booking']);

            DB::table('point_transactions')
                ->where('idempotency_key', 'like', '%treatment_appointment_%')
                ->update([
                    'idempotency_key' => DB::raw("REPLACE(idempotency_key, 'treatment_appointment_', 'treatment_booking_')"),
                ]);

            DB::table('point_transactions')
                ->where('idempotency_key', 'like', '%appointment_%')
                ->update([
                    'idempotency_key' => DB::raw("REPLACE(idempotency_key, 'appointment_', 'booking_')"),
                ]);
        }

        if (Schema::hasTable('audit_logs')) {
            DB::table('audit_logs')
                ->where('module', 'Appointments')
                ->update(['module' => 'Bookings']);

            DB::table('audit_logs')
                ->where('description', 'like', '%modul Appointments%')
                ->update([
                    'description' => DB::raw("REPLACE(description, 'modul Appointments', 'modul Bookings')"),
                ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'booking_id')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->dropForeign(['booking_id']);
            });

            Schema::table('orders', function (Blueprint $table): void {
                $table->dropIndex(['booking_id']);
            });
        }

        if (Schema::hasTable('booking_items') && Schema::hasColumn('booking_items', 'booking_id')) {
            Schema::table('booking_items', function (Blueprint $table): void {
                $table->dropForeign(['booking_id']);
            });

            Schema::table('booking_items', function (Blueprint $table): void {
                $table->dropIndex(['booking_id', 'item_id']);
            });
        }

        if (Schema::hasTable('bookings')) {
            DB::table('bookings')
                ->where('before_photo_path', 'like', 'booking-photos/%')
                ->update([
                    'before_photo_path' => DB::raw("REPLACE(before_photo_path, 'booking-photos/', 'appointment-photos/')"),
                ]);

            DB::table('bookings')
                ->where('after_photo_path', 'like', 'booking-photos/%')
                ->update([
                    'after_photo_path' => DB::raw("REPLACE(after_photo_path, 'booking-photos/', 'appointment-photos/')"),
                ]);

            if (Schema::hasColumn('bookings', 'booking_date')) {
                Schema::table('bookings', function (Blueprint $table): void {
                    $table->renameColumn('booking_date', 'appointment_date');
                });
            }

            if (Schema::hasColumn('bookings', 'booking_time')) {
                Schema::table('bookings', function (Blueprint $table): void {
                    $table->renameColumn('booking_time', 'appointment_time');
                });
            }

            if (! Schema::hasTable('appointments')) {
                Schema::rename('bookings', 'appointments');
            }
        }

        if (Schema::hasTable('booking_items') && Schema::hasColumn('booking_items', 'booking_id')) {
            Schema::table('booking_items', function (Blueprint $table): void {
                $table->renameColumn('booking_id', 'appointment_id');
            });

            if (! Schema::hasTable('appointment_items')) {
                Schema::rename('booking_items', 'appointment_items');
            }

            Schema::table('appointment_items', function (Blueprint $table): void {
                $table->foreign('appointment_id')->references('id')->on('appointments')->cascadeOnDelete();
                $table->index(['appointment_id', 'item_id']);
            });
        }

        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'booking_id')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->renameColumn('booking_id', 'appointment_id');
            });

            Schema::table('orders', function (Blueprint $table): void {
                $table->foreign('appointment_id')->references('id')->on('appointments')->nullOnDelete();
                $table->index('appointment_id');
            });
        }

        if (Schema::hasTable('notifications')) {
            DB::table('notifications')
                ->where('action_url', 'like', '%/admin/bookings%')
                ->update([
                    'action_url' => DB::raw("REPLACE(action_url, '/admin/bookings', '/admin/appointments')"),
                ]);

            DB::table('notifications')
                ->where('action_url', 'like', '%/account/bookings%')
                ->update([
                    'action_url' => DB::raw("REPLACE(action_url, '/account/bookings', '/account/appointments')"),
                ]);

            DB::table('notifications')
                ->where('source_key', 'like', 'booking:%')
                ->update([
                    'source_key' => DB::raw("REPLACE(source_key, 'booking:', 'appointment:')"),
                ]);
        }

        if (Schema::hasTable('point_transactions')) {
            DB::table('point_transactions')
                ->where('source', 'Booking')
                ->update(['source' => 'Appointment']);

            DB::table('point_transactions')
                ->where('idempotency_key', 'like', '%treatment_booking_%')
                ->update([
                    'idempotency_key' => DB::raw("REPLACE(idempotency_key, 'treatment_booking_', 'treatment_appointment_')"),
                ]);
        }

        if (Schema::hasTable('audit_logs')) {
            DB::table('audit_logs')
                ->where('module', 'Bookings')
                ->update(['module' => 'Appointments']);

            DB::table('audit_logs')
                ->where('description', 'like', '%modul Bookings%')
                ->update([
                    'description' => DB::raw("REPLACE(description, 'modul Bookings', 'modul Appointments')"),
                ]);
        }
    }
};
