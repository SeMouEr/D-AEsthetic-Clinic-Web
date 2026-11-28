<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rewards', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category')->default('Voucher Diskon'); // Skincare, Treatment, Voucher Diskon, Eksklusif Tier
            $table->text('description')->nullable();
            $table->string('image_url')->nullable();
            $table->unsignedInteger('points_required')->default(0);
            $table->foreignId('min_tier_id')->nullable()->constrained('membership_tiers')->onDelete('set null');
            $table->unsignedInteger('validity_days')->default(30);
            $table->unsignedInteger('stock')->nullable(); // null = unlimited stock
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rewards');
    }
};
