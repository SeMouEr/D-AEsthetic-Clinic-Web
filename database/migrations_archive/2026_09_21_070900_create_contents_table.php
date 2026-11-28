<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contents', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['testimonial', 'article', 'gallery', 'faq'])->default('article');
            $table->string('title'); // title or customer name / question
            $table->string('slug')->nullable()->unique();
            $table->string('category')->nullable(); // Clinic, Treatment, Fasilitas, Umum, Edukasi Kulit
            $table->string('source')->nullable();
            $table->boolean('is_treatment_verified')->default(false);
            $table->foreignId('treatment_id')->nullable()->constrained('items')->nullOnDelete();
            $table->text('excerpt')->nullable();
            $table->longText('body')->nullable(); // review text, article content, faq answer
            $table->string('image_url')->nullable();
            $table->unsignedTinyInteger('rating')->nullable(); // 1-5 for testimonials
            $table->foreignId('author_id')->nullable()->constrained('users')->onDelete('set null');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(true);
            $table->timestamp('published_at')->nullable();
            $table->dateTime('testimonial_at')->nullable();
            $table->timestamps();
        });

        Schema::create('category_article', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('article_id')->constrained('contents')->onDelete('cascade');
            $table->foreignId('category_id')->constrained('categories')->onDelete('cascade');
            $table->timestamps();
            $table->unique(['article_id', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_article');
        Schema::dropIfExists('contents');
    }
};
