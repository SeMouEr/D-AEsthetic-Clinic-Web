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
        Schema::create('category_item', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->onDelete('cascade');
            $table->foreignId('category_id')->constrained('categories')->onDelete('cascade');
            $table->timestamps();

            $table->unique(['item_id', 'category_id']);
        });

        // Safely migrate existing single category_id associations into the new pivot table
        if (Schema::hasColumn('items', 'category_id')) {
            $existingItems = DB::table('items')
                ->whereNotNull('category_id')
                ->get(['id', 'category_id', 'created_at', 'updated_at']);

            foreach ($existingItems as $item) {
                // Ensure foreign key category still exists before migrating
                $categoryExists = DB::table('categories')->where('id', $item->category_id)->exists();
                if ($categoryExists) {
                    DB::table('category_item')->insertOrIgnore([
                        'item_id' => $item->id,
                        'category_id' => $item->category_id,
                        'created_at' => $item->created_at ?? now(),
                        'updated_at' => $item->updated_at ?? now(),
                    ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('category_item');
    }
};
