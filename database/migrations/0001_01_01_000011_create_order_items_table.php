<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('item_id')->nullable()->constrained('items')->nullOnDelete();
            $table->string('item_type', 30);
            $table->string('item_name_snapshot');
            $table->string('item_sku_snapshot', 100)->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 12, 2)->default(0.00);
            $table->decimal('discount_amount', 12, 2)->default(0.00);
            $table->decimal('subtotal', 12, 2)->default(0.00);
            $table->foreignId('assigned_staff_id')->nullable()->constrained('team_members')->nullOnDelete();
            $table->unsignedInteger('points_earned')->default(0);
            $table->timestamps();

            $table->index('order_id');
            $table->index('item_id');
            $table->index('item_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
