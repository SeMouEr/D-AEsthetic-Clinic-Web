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
        Schema::create('kpi_sheet_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('period_id')->constrained('kpi_periods')->cascadeOnDelete();
            $table->unsignedTinyInteger('quarter'); // 1 - 4
            $table->foreignId('unit_id')->nullable()->constrained('kpi_units')->cascadeOnDelete();
            $table->foreignId('employee_user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('agreed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('agreed_at')->nullable();
            $table->foreignId('set_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('set_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['period_id', 'quarter', 'unit_id', 'employee_user_id'], 'kpi_sheet_approvals_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kpi_sheet_approvals');
    }
};
