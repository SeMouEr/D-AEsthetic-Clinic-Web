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
        Schema::create('kpi_reward_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('kpi_periods')->cascadeOnDelete();
            $table->string('code', 50);
            $table->string('title', 150);
            $table->foreignId('unit_id')->nullable()->constrained('kpi_units')->cascadeOnDelete();
            $table->string('qualification', 50)->nullable();
            $table->unsignedBigInteger('allowance_cap_idr')->default(0);
            $table->decimal('bonus_points', 6, 2)->default(0);
            $table->timestamps();

            $table->index(['period_id', 'unit_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kpi_reward_positions');
    }
};
