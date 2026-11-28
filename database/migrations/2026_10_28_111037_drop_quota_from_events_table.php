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
        Schema::table('events', function (Blueprint $table): void {
            $table->dropColumn('quota');
        });

        DB::table('events')
            ->where('slug', 'october-glow-fest-diskon-up-to-55')
            ->update([
                'description' => 'Sambut bulan Oktober dengan kilau kulit impianmu! Nikmati penawaran eksklusif diskon hingga 55% untuk seluruh treatment yang tersedia.',
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->unsignedInteger('quota')->nullable();
        });

        DB::table('events')
            ->where('slug', 'october-glow-fest-diskon-up-to-55')
            ->update([
                'description' => 'Sambut bulan Oktober dengan kilau kulit impianmu! Nikmati penawaran eksklusif diskon hingga 55% untuk paket treatment favorit pilihan dokter (Laser Glow Rejuvenation, Hydra Deluxe, & Skin Booster). Kuota terbatas untuk 50 pendaftar pertama!',
            ]);
    }
};
