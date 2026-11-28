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
        Schema::table('items', function (Blueprint $table) {
            $table->string('inventory_type', 30)->default('retail')->after('type'); // 'retail', 'treatment_material', 'operational'
            $table->string('unit', 50)->nullable()->default('Pcs')->after('size'); // 'Syringe', 'Ampul', 'Vial', 'Pouch', 'Kotak', 'Pcs', 'Box', etc.
            $table->string('sku', 100)->nullable()->after('name');
            $table->unsignedInteger('min_stock_alert')->default(5)->after('stock');
            $table->index('inventory_type');
        });

        Schema::create('item_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->string('batch_code', 100)->nullable();
            $table->integer('stock')->default(0);
            $table->integer('initial_stock')->default(0);
            $table->date('expired_date')->nullable(); // null = 'Tidak ada ED' (e.g. operational items)
            $table->string('status', 25)->default('active'); // 'active', 'depleted', 'expired'
            $table->string('notes', 255)->nullable(); // e.g. '1 Box (10 vial)'
            $table->timestamps();

            $table->index(['item_id', 'expired_date']);
            $table->index('expired_date');
            $table->index('status');
        });

        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->foreignId('item_batch_id')->nullable()->constrained('item_batches')->nullOnDelete();
            $table->string('type', 30); // 'in', 'out', 'damaged', 'expired_waste', 'adjustment'
            $table->integer('quantity'); // Positive number representing quantity moved
            $table->integer('previous_stock')->default(0);
            $table->integer('current_stock')->default(0);
            $table->string('reference_type', 50)->nullable(); // 'Order', 'Appointment', 'Restock', 'Wastage', 'Initial'
            $table->string('reference_id', 100)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // Actor/Staff
            $table->timestamps();

            $table->index(['item_id', 'created_at']);
            $table->index('type');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('item_batches');

        Schema::table('items', function (Blueprint $table) {
            $table->dropIndex(['inventory_type']);
            $table->dropColumn(['inventory_type', 'unit', 'sku', 'min_stock_alert']);
        });
    }
};
