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
        Schema::create('kpi_realizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('indicator_id')->constrained('kpi_indicators')->cascadeOnDelete();
            $table->foreignId('employee_user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('quarter'); // 1 - 4
            $table->decimal('value', 18, 4)->nullable();
            $table->string('status', 30)->default('draft'); // draft, diajukan, terverifikasi, ditolak
            $table->foreignId('input_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('reject_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['indicator_id', 'employee_user_id', 'quarter'], 'kpi_realizations_unique');
            $table->index(['indicator_id', 'quarter', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kpi_realizations');
    }
};
