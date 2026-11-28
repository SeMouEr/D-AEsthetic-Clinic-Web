<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('point_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->integer('amount');
            $table->enum('direction', ['credit', 'debit'])->default('credit');
            $table->boolean('affects_tier')->default(true);
            $table->integer('tier_points_amount')->default(0);
            $table->string('type')->default('treatment');
            $table->string('source')->nullable();
            $table->text('description')->nullable();
            $table->string('created_by')->nullable();
            $table->string('idempotency_key')->nullable()->unique();
            $table->json('policy_snapshot')->nullable();
            $table->string('reference_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('point_transactions');
    }
};
