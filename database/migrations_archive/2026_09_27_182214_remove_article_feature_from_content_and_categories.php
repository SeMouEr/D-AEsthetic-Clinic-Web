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
        DB::table('contents')->where('type', 'article')->delete();
        DB::table('categories')->where('type', 'article')->delete();
        Schema::dropIfExists('category_article');

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE contents MODIFY type ENUM('testimonial', 'gallery', 'faq') NOT NULL DEFAULT 'faq'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE contents MODIFY type ENUM('testimonial', 'article', 'gallery', 'faq') NOT NULL DEFAULT 'faq'");
        }

        if (! Schema::hasTable('category_article')) {
            Schema::create('category_article', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('article_id')->constrained('contents')->onDelete('cascade');
                $table->foreignId('category_id')->constrained('categories')->onDelete('cascade');
                $table->timestamps();
                $table->unique(['article_id', 'category_id']);
            });
        }
    }
};
