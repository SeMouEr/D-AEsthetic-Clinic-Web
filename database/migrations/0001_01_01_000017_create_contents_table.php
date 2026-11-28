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
            $table->enum('type', ['testimonial', 'gallery', 'faq'])->default('faq');
            $table->string('title');
            $table->boolean('is_name_masked')->default(false);
            $table->string('slug')->nullable()->unique();
            $table->string('category')->nullable();
            $table->string('source')->nullable();
            $table->boolean('is_treatment_verified')->default(false);
            $table->foreignId('treatment_id')->nullable()->constrained('items')->nullOnDelete();
            $table->text('excerpt')->nullable();
            $table->longText('body')->nullable();
            $table->string('image_url')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(true);
            $table->timestamp('published_at')->nullable();
            $table->dateTime('testimonial_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contents');
    }
};
