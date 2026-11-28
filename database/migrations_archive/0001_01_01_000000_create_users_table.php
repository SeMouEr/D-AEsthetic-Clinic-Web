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
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone')->nullable()->unique();
            $table->enum('role', ['owner', 'admin', 'customer'])->default('customer');
            $table->string('avatar_url')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');

            $table->date('birthdate')->nullable();
            $table->string('gender', 20)->nullable();
            $table->boolean('must_change_password')->default(false);
            $table->text('address')->nullable();
            $table->string('occupation')->nullable();

            // Medical Profile fields
            $table->string('skin_type', 50)->nullable();
            $table->string('skin_condition', 150)->nullable();
            $table->text('complaint')->nullable();
            $table->text('allergy')->nullable();
            $table->text('medical_history')->nullable();
            $table->text('current_medication')->nullable();

            // Customer & Membership profile fields (integrated)
            $table->string('member_id')->unique()->nullable(); // e.g. DAE-M-000123
            $table->unsignedBigInteger('membership_tier_id')->nullable();
            $table->unsignedInteger('available_points')->default(0);
            $table->unsignedInteger('lifetime_points')->default(0);
            $table->timestamp('joined_at')->nullable();
            $table->string('referral_code')->unique()->nullable();
            $table->foreignId('referred_by_id')->nullable()->constrained('users')->onDelete('set null');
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

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
    }
};
