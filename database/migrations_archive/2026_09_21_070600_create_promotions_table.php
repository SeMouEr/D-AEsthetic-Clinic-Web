<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('discount_text'); // e.g. Diskon 25%
            $table->string('target_type')->default('treatment'); // treatment, product, all
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('image_path')->nullable();
            $table->string('image_url')->nullable();
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->string('badge_status')->default('Active');
            $table->unsignedInteger('used_count')->default(0);
            $table->string('quota')->default('Unlimited');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_archived')->default(false);
            $table->index(['is_archived', 'is_featured']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotions');
    }
};
