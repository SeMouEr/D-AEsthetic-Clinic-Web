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
        Schema::create('kpi_indicator_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('indicator_id')->constrained('kpi_indicators')->cascadeOnDelete();
            $table->unsignedTinyInteger('quarter'); // 1 - 4
            $table->string('mode', 30)->default('manual'); // manual, share, link, derived
            $table->decimal('value', 18, 4)->nullable();
            $table->foreignId('link_indicator_id')->nullable()->constrained('kpi_indicators')->nullOnDelete();
            $table->string('derived_key', 100)->nullable();
            $table->timestamps();

            $table->unique(['indicator_id', 'quarter']);
            $table->index(['quarter']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kpi_indicator_targets');
    }
};
