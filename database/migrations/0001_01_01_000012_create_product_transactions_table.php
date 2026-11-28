<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_code')->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('subtotal', 12, 2)->nullable();
            $table->decimal('unit_price', 12, 2);
            $table->decimal('total_price', 12, 2);
            $table->unsignedInteger('points_used')->default(0);
            $table->decimal('point_discount_amount', 12, 2)->default(0.00);
            $table->unsignedInteger('point_rate_snapshot')->default(0);
            $table->unsignedInteger('points_awarded')->default(0);
            $table->string('payment_method')->default('Cash');
            $table->enum('payment_status', ['paid', 'unpaid', 'cancelled'])->default('paid');
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_transactions');
    }
};
