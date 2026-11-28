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
        Schema::create('kpi_distribution_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('kpi_periods')->cascadeOnDelete();
            $table->foreignId('clinic_indicator_id')->constrained('kpi_indicators')->cascadeOnDelete();
            $table->foreignId('unit_indicator_id')->constrained('kpi_indicators')->cascadeOnDelete();
            $table->decimal('share_percent', 6, 4)->nullable();
            $table->boolean('is_remainder')->default(false);
            $table->timestamps();

            $table->index(['period_id', 'clinic_indicator_id', 'unit_indicator_id'], 'kpi_dist_shares_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kpi_distribution_shares');
    }
};
