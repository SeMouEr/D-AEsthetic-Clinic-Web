<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 50)->unique();
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('customer_type', 20)->default('guest'); // 'member' or 'guest'

            // Patient Identity Snapshot
            $table->string('customer_name', 150);
            $table->string('customer_phone', 35)->nullable();
            $table->string('customer_email', 150)->nullable();

            // Transaction Source
            $table->string('source', 30)->default('walk_in'); // 'booking', 'walk_in', 'admin'

            // Financial Calculations
            $table->decimal('subtotal', 12, 2)->default(0.00);
            $table->decimal('discount_amount', 12, 2)->default(0.00);
            $table->unsignedInteger('points_used')->default(0);
            $table->decimal('point_discount_amount', 12, 2)->default(0.00);
            $table->decimal('total_amount', 12, 2)->default(0.00); // Final net cash amount payable

            // Loyalty Points Earned
            $table->unsignedInteger('points_earned')->default(0);
            $table->timestamp('points_awarded_at')->nullable();

            // Payment and Status
            $table->string('payment_status', 25)->default('unpaid'); // 'unpaid', 'paid', 'refunded', 'cancelled'
            $table->string('payment_method', 50)->nullable(); // 'Cash', 'QRIS', 'Transfer', 'Debit Card', 'Credit Card'
            $table->string('transaction_reference', 100)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();

            // Staff & Notes
            $table->foreignId('cashier_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index('user_id');
            $table->index('appointment_id');
            $table->index('payment_status');
            $table->index('paid_at');
            $table->index('source');
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->string('item_type', 30); // 'treatment' or 'product'

            // Permanent Financial & Item Snapshot
            $table->string('item_name_snapshot', 255);
            $table->string('item_sku_snapshot', 100)->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 12, 2)->default(0.00);
            $table->decimal('discount_amount', 12, 2)->default(0.00);
            $table->decimal('subtotal', 12, 2)->default(0.00); // (unit_price * quantity) - discount_amount

            // Practitioner / Staff in charge
            $table->foreignId('assigned_staff_id')->nullable()->constrained('team_members')->nullOnDelete();
            $table->unsignedInteger('points_earned')->default(0);

            $table->timestamps();

            $table->index('order_id');
            $table->index('item_id');
            $table->index('item_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
