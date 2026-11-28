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
        Schema::create('kpi_indicators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('kpi_periods')->cascadeOnDelete();
            $table->string('scope', 30); // clinic, unit, individual
            $table->foreignId('unit_id')->nullable()->constrained('kpi_units')->cascadeOnDelete();
            $table->string('qualification_scope', 30)->default('all'); // all, non_medis, perawat_bidan
            $table->string('perspective', 100)->nullable();
            $table->unsignedSmallInteger('number');
            $table->string('name', 255);
            $table->string('source', 150)->nullable();
            $table->string('uom', 50); // Satuan
            $table->string('nature', 30); // cumulative, per_period
            $table->string('direction', 30); // higher, lower
            $table->decimal('weight', 6, 4); // 0.0000 - 1.0000
            $table->text('explanation')->nullable();
            $table->json('supports_clinic_numbers')->nullable();
            $table->string('mutual_group', 50)->nullable();
            $table->string('aggregation', 30)->default('manual'); // sum, avg, manual
            $table->boolean('is_summable_to_clinic')->default(false);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_example')->default(false);
            $table->timestamps();

            $table->index(['period_id', 'scope', 'unit_id']);
            $table->index(['period_id', 'number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kpi_indicators');
    }
};
