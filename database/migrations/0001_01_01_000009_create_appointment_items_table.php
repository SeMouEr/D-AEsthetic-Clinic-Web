<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained('appointments')->cascadeOnDelete();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->string('item_type')->default('treatment');
            $table->string('item_name_snapshot');
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('price', 12, 2)->default(0.00);
            $table->unsignedInteger('duration_minutes')->default(60);
            $table->unsignedInteger('points_earned')->default(0);
            $table->timestamps();

            $table->index(['appointment_id', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_items');
    }
};
