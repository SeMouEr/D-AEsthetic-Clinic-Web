<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('reward_id')->nullable()->constrained('rewards')->onDelete('set null');
            $table->string('code')->unique(); // e.g. VCH-2026-001
            $table->string('title');
            $table->string('category')->default('Treatment');
            $table->string('discount_type')->default('fixed'); // fixed, percentage, free_treatment
            $table->decimal('discount_value', 12, 2)->default(0);
            $table->decimal('min_purchase', 12, 2)->default(0);
            $table->enum('status', ['available', 'used', 'expired', 'cancelled'])->default('available');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vouchers');
    }
};
