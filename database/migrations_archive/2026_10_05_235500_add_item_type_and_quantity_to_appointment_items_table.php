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
        Schema::table('appointment_items', function (Blueprint $table) {
            $table->string('item_type')->default('treatment')->after('item_id'); // 'treatment' or 'product'
            $table->unsignedInteger('quantity')->default(1)->after('item_name_snapshot');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('appointment_items', function (Blueprint $table) {
            $table->dropColumn(['item_type', 'quantity']);
        });
    }
};
