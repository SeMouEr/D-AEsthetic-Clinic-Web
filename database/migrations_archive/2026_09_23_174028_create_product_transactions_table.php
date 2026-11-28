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
        Schema::create('product_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_code')->unique(); // e.g. TRX-PRD-202609-0001
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null'); // customer/member
            $table->foreignId('item_id')->constrained('items')->onDelete('cascade'); // product
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('total_price', 12, 2);
            $table->unsignedInteger('points_awarded')->default(0);
            $table->string('payment_method')->default('Cash'); // Cash, QRIS, Transfer, Debit Card
            $table->enum('payment_status', ['paid', 'unpaid', 'cancelled'])->default('paid');
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('admin_id')->nullable()->constrained('users')->onDelete('set null'); // cashier / admin
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_transactions');
    }
};
