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
        Schema::create('kpi_beautician_factors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('kpi_periods')->cascadeOnDelete();
            $table->string('qualification', 50); // perawat, bidan, non_medis, perawat_bidan
            $table->decimal('treatment_factor', 6, 4)->default(1.0000);
            $table->decimal('infus_weight', 6, 4)->default(0.0000);
            $table->timestamps();

            $table->index(['period_id', 'qualification']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kpi_beautician_factors');
    }
};
