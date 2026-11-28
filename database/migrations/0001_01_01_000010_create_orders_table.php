<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 50)->unique();
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('customer_type', 20)->default('guest');
            $table->string('customer_name', 150);
            $table->string('customer_phone', 35)->nullable();
            $table->string('customer_email', 150)->nullable();
            $table->string('source', 30)->default('walk_in');
            $table->decimal('subtotal', 12, 2)->default(0.00);
            $table->decimal('discount_amount', 12, 2)->default(0.00);
            $table->unsignedInteger('points_used')->default(0);
            $table->decimal('point_discount_amount', 12, 2)->default(0.00);
            $table->decimal('total_amount', 12, 2)->default(0.00);
            $table->unsignedInteger('points_earned')->default(0);
            $table->timestamp('points_awarded_at')->nullable();
            $table->string('payment_status', 25)->default('unpaid');
            $table->string('payment_method', 50)->nullable();
            $table->string('transaction_reference', 100)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->foreignId('cashier_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('user_id');
            $table->index('appointment_id');
            $table->index('payment_status');
            $table->index('paid_at');
            $table->index('source');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
