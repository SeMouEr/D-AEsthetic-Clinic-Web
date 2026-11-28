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
        DB::table('items')
            ->where('type', 'treatment')
            ->update(['staff_type' => 'Beautician']);

        Schema::table('items', function (Blueprint $table) {
            $table->string('staff_type')->nullable()->default('Beautician')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->string('staff_type')->nullable()->default('Beauty Therapist')->change();
        });
    }
};
