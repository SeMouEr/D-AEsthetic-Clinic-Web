<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code')->unique(); // e.g. APT-202609-0001
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('guest_name')->nullable();
            $table->string('guest_phone')->nullable();
            $table->string('guest_email')->nullable();
            $table->foreignId('item_id')->constrained('items')->onDelete('cascade');
            $table->foreignId('team_member_id')->nullable()->constrained('team_members')->onDelete('set null');
            $table->date('appointment_date');
            $table->string('appointment_time'); // e.g. 13:00
            $table->unsignedInteger('duration_minutes')->default(60);
            $table->string('room_name')->nullable(); // e.g. Ruang Treatment VIP 01
            $table->enum('status', ['pending', 'confirmed', 'completed', 'cancelled', 'rejected'])->default('pending');
            $table->decimal('price', 12, 2);
            $table->text('customer_notes')->nullable();
            $table->text('health_notes')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->string('cancellation_status')->default('none');
            $table->text('rejection_reason')->nullable();
            $table->unsignedInteger('points_earned')->default(0);

            $table->index(['cancellation_status', 'status']);

            // Integrated Reschedule Tracking (No separate orphan table)
            $table->date('reschedule_requested_date')->nullable();
            $table->string('reschedule_requested_time')->nullable();
            $table->text('reschedule_reason')->nullable();
            $table->enum('reschedule_status', ['none', 'pending', 'approved', 'rejected'])->default('none');

            // Integrated Payment & Transaction Tracking (No separate orphan table)
            $table->enum('payment_status', ['unpaid', 'paid', 'refunded'])->default('unpaid');
            $table->string('payment_method')->nullable(); // QRIS, Transfer, Cash
            $table->string('transaction_code')->nullable()->unique();
            $table->timestamp('paid_at')->nullable();
            $table->text('payment_notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
