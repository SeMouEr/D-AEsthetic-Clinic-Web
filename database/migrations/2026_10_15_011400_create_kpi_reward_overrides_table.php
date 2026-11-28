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
        Schema::create('kpi_reward_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('kpi_periods')->cascadeOnDelete();
            $table->unsignedTinyInteger('quarter'); // 1 - 4
            $table->foreignId('employee_user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('kpi_units')->cascadeOnDelete();
            $table->string('type', 50); // forfeit_team_bonus, manual_note, etc.
            $table->text('reason');
            $table->foreignId('set_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['period_id', 'quarter', 'employee_user_id', 'unit_id'], 'kpi_reward_overrides_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kpi_reward_overrides');
    }
};
