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
        Schema::create('hero_slides', function (Blueprint $table) {
            $table->id();
            $table->string('badge')->nullable();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->text('description')->nullable();
            $table->string('image_path');
            $table->string('original_image_path')->nullable();
            $table->string('cta_text')->nullable()->default('Reservasi Jadwal');
            $table->string('cta_link')->nullable()->default('/booking');
            $table->string('secondary_cta_text')->nullable()->default('Jelajahi Treatment');
            $table->string('secondary_cta_link')->nullable()->default('/treatments');
            $table->string('promo_badge')->nullable();
            $table->json('trust_badges')->nullable(); // e.g. [{"icon":"shield-check","text":"Dokter Spesialis Kulit"}, ...]
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hero_slides');
    }
};
