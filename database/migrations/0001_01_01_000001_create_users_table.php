<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone')->nullable()->unique();
            $table->string('role', 20)->default('customer');
            $table->string('avatar_url')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->date('birthdate')->nullable();
            $table->string('gender', 20)->nullable();
            $table->boolean('must_change_password')->default(false);
            $table->text('address')->nullable();
            $table->string('occupation')->nullable();
            $table->string('skin_type', 50)->nullable();
            $table->string('skin_condition', 150)->nullable();
            $table->text('complaint')->nullable();
            $table->text('allergy')->nullable();
            $table->text('medical_history')->nullable();
            $table->text('current_medication')->nullable();
            $table->string('member_id')->nullable()->unique();
            $table->foreignId('membership_tier_id')->nullable()->constrained('membership_tiers')->nullOnDelete();
            $table->unsignedInteger('available_points')->default(0);
            $table->unsignedInteger('lifetime_points')->default(0);
            $table->timestamp('points_expire_at')->nullable();
            $table->timestamp('last_qualifying_activity_at')->nullable();
            $table->timestamp('joined_at')->nullable();
            $table->string('referral_code')->nullable()->unique();
            $table->foreignId('referred_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('referral_status')->default('pending');
            $table->timestamp('referral_reward_awarded_at')->nullable();
            $table->text('clinical_notes')->nullable();
            $table->text('internal_notes')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();

            $table->index(['role', 'status']);
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
