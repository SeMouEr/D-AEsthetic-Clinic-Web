<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'tier_period_started_at')) {
                $table->timestamp('tier_period_started_at')->nullable()->after('membership_tier_id');
            }

            if (! Schema::hasColumn('users', 'tier_expires_at')) {
                $table->timestamp('tier_expires_at')->nullable()->after('tier_period_started_at');
                $table->index('tier_expires_at');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            if (Schema::hasColumn('users', 'tier_expires_at')) {
                $table->dropIndex(['tier_expires_at']);
                $table->dropColumn('tier_expires_at');
            }

            if (Schema::hasColumn('users', 'tier_period_started_at')) {
                $table->dropColumn('tier_period_started_at');
            }
        });
    }
};
