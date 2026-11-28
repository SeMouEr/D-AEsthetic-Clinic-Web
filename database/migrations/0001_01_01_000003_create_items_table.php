<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->enum('type', ['treatment', 'product'])->default('treatment');
            $table->string('inventory_type', 30)->default('retail');
            $table->string('name');
            $table->string('sku', 100)->nullable();
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->json('benefits')->nullable();
            $table->string('image_url')->nullable();
            $table->decimal('normal_price', 12, 2);
            $table->decimal('promo_price', 12, 2)->nullable();
            $table->date('promo_start')->nullable();
            $table->date('promo_end')->nullable();
            $table->unsignedInteger('duration_minutes')->nullable()->default(60);
            $table->string('staff_type')->nullable()->default('Beautician');
            $table->string('downtime')->nullable();
            $table->string('suitable_for')->nullable();
            $table->string('frequency')->nullable();
            $table->integer('stock')->nullable()->default(0);
            $table->unsignedInteger('min_stock_alert')->default(5);
            $table->string('size')->nullable();
            $table->string('unit', 50)->nullable()->default('Pcs');
            $table->unsignedInteger('points_earned')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->index('inventory_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
