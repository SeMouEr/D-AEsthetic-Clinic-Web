<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_tiers', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Bronze, Silver, Gold
            $table->string('badge_color')->default('amber');
            $table->unsignedInteger('min_lifetime_points')->default(0);
            $table->decimal('discount_percentage', 5, 2)->default(0.00);
            $table->json('perks')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreign('membership_tier_id')
                ->references('id')
                ->on('membership_tiers')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['membership_tier_id']);
        });

        Schema::dropIfExists('membership_tiers');
    }
};
