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
        Schema::create('kpi_period_parameters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('kpi_periods')->cascadeOnDelete();
            $table->string('key', 100);
            $table->decimal('value', 18, 4);
            $table->text('note')->nullable();
            $table->boolean('is_example')->default(false);
            $table->timestamps();

            $table->unique(['period_id', 'key']);
            $table->index(['period_id', 'key']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kpi_period_parameters');
    }
};
