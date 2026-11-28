<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->string('batch_code', 100)->nullable();
            $table->integer('stock')->default(0);
            $table->integer('initial_stock')->default(0);
            $table->date('expired_date')->nullable();
            $table->string('status', 25)->default('active');
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(['item_id', 'expired_date']);
            $table->index('expired_date');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_batches');
    }
};
