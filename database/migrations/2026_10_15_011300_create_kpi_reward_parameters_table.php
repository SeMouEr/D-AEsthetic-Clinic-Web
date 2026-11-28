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
        Schema::create('kpi_reward_parameters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('kpi_periods')->cascadeOnDelete();
            $table->decimal('bonus_percent_revenue', 6, 4)->default(0.0200); // 2%
            $table->decimal('bonus_percent_excess', 6, 4)->default(0.1000); // 10%
            $table->decimal('min_unit_score', 6, 4)->default(1.0000); // 1.0000
            $table->decimal('partial_share', 6, 4)->default(0.5000); // 50%
            $table->json('predicate_factors');
            $table->timestamps();

            $table->index(['period_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kpi_reward_parameters');
    }
};
