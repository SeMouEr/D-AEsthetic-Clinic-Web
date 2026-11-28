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
        // 1. Add fields to point_transactions
        Schema::table('point_transactions', function (Blueprint $table) {
            $table->boolean('affects_tier')->default(true)->after('direction');
            $table->integer('tier_points_amount')->default(0)->after('affects_tier');
            $table->string('idempotency_key')->nullable()->unique()->after('created_by');
            $table->json('policy_snapshot')->nullable()->after('idempotency_key');
            $table->string('reference_id')->nullable()->after('policy_snapshot');
        });

        // 2. Add fields to users
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('points_expire_at')->nullable()->after('lifetime_points');
            $table->timestamp('last_qualifying_activity_at')->nullable()->after('points_expire_at');
            $table->string('referral_status')->default('pending')->after('referred_by_id');
            $table->timestamp('referral_reward_awarded_at')->nullable()->after('referral_status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('point_transactions', function (Blueprint $table) {
            $table->dropColumn([
                'affects_tier',
                'tier_points_amount',
                'idempotency_key',
                'policy_snapshot',
                'reference_id',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'points_expire_at',
                'last_qualifying_activity_at',
                'referral_status',
                'referral_reward_awarded_at',
            ]);
        });
    }
};
