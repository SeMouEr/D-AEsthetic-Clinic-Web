<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Drop vouchers and rewards tables if they exist
        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('rewards');

        // 2. Add point redemption fields to appointments table
        Schema::table('appointments', function (Blueprint $table) {
            $table->decimal('gross_price', 12, 2)->nullable()->after('status');
            $table->unsignedInteger('points_used')->default(0)->after('price');
            $table->decimal('point_discount_amount', 12, 2)->default(0)->after('points_used');
            $table->unsignedInteger('point_rate_snapshot')->default(0)->after('point_discount_amount');
        });

        // 3. Add point redemption fields to product_transactions table
        Schema::table('product_transactions', function (Blueprint $table) {
            $table->decimal('subtotal', 12, 2)->nullable()->after('quantity');
            $table->unsignedInteger('points_used')->default(0)->after('total_price');
            $table->decimal('point_discount_amount', 12, 2)->default(0)->after('points_used');
            $table->unsignedInteger('point_rate_snapshot')->default(0)->after('point_discount_amount');
        });

        // 4. Backfill existing rows so gross_price matches price
        DB::table('appointments')->whereNull('gross_price')->update([
            'gross_price' => DB::raw('price'),
        ]);

        DB::table('product_transactions')->whereNull('subtotal')->update([
            'subtotal' => DB::raw('total_price'),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn([
                'gross_price',
                'points_used',
                'point_discount_amount',
                'point_rate_snapshot',
            ]);
        });

        Schema::table('product_transactions', function (Blueprint $table) {
            $table->dropColumn([
                'subtotal',
                'points_used',
                'point_discount_amount',
                'point_rate_snapshot',
            ]);
        });

        Schema::create('rewards', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category')->default('Voucher Diskon');
            $table->text('description')->nullable();
            $table->string('image_url')->nullable();
            $table->unsignedInteger('points_required')->default(0);
            $table->foreignId('min_tier_id')->nullable()->constrained('membership_tiers')->onDelete('set null');
            $table->unsignedInteger('validity_days')->default(30);
            $table->unsignedInteger('stock')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('reward_id')->nullable()->constrained('rewards')->onDelete('set null');
            $table->string('code')->unique();
            $table->string('title');
            $table->string('category')->default('Treatment');
            $table->string('discount_type')->default('fixed');
            $table->decimal('discount_value', 12, 2)->default(0);
            $table->decimal('min_purchase', 12, 2)->default(0);
            $table->enum('status', ['available', 'used', 'expired', 'cancelled'])->default('available');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();
        });
    }
};
