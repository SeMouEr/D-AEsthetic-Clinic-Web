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
        Schema::create('kpi_revenue_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('kpi_periods')->cascadeOnDelete();
            $table->unsignedTinyInteger('month'); // 1 - 12
            $table->string('source_code', 50); // DOKTER, BEAUTICIAN, INFUS, FRONT_OFFICE, ONLINE
            $table->unsignedBigInteger('amount_idr');
            $table->foreignId('unit_id')->constrained('kpi_units')->cascadeOnDelete();
            $table->foreignId('input_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['period_id', 'unit_id', 'month', 'source_code'], 'kpi_revenue_entries_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kpi_revenue_entries');
    }
};
