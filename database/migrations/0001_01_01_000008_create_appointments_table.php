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
            $table->string('booking_code')->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('guest_name')->nullable();
            $table->string('guest_phone')->nullable();
            $table->string('guest_email')->nullable();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->foreignId('team_member_id')->nullable()->constrained('team_members')->nullOnDelete();
            $table->date('appointment_date');
            $table->string('appointment_time');
            $table->unsignedInteger('duration_minutes')->default(60);
            $table->string('room_name')->nullable();
            $table->enum('status', ['pending', 'confirmed', 'completed', 'cancelled', 'rejected'])->default('pending');
            $table->decimal('gross_price', 12, 2)->nullable();
            $table->decimal('price', 12, 2);
            $table->unsignedInteger('points_used')->default(0);
            $table->decimal('point_discount_amount', 12, 2)->default(0.00);
            $table->unsignedInteger('point_rate_snapshot')->default(0);
            $table->text('customer_notes')->nullable();
            $table->string('before_photo_path')->nullable();
            $table->string('after_photo_path')->nullable();
            $table->text('health_notes')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->string('cancellation_status')->default('none');
            $table->text('rejection_reason')->nullable();
            $table->unsignedInteger('points_earned')->default(0);
            $table->date('reschedule_requested_date')->nullable();
            $table->string('reschedule_requested_time')->nullable();
            $table->text('reschedule_reason')->nullable();
            $table->enum('reschedule_status', ['none', 'pending', 'approved', 'rejected'])->default('none');
            $table->enum('payment_status', ['unpaid', 'paid', 'refunded'])->default('unpaid');
            $table->string('payment_method')->nullable();
            $table->string('transaction_code')->nullable()->unique();
            $table->timestamp('paid_at')->nullable();
            $table->text('payment_notes')->nullable();
            $table->timestamps();

            $table->index(['cancellation_status', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
