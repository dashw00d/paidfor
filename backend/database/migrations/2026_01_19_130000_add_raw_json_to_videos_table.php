<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Store the entire yt-dlp JSON blob so we can re-parse later
     * without re-scraping YouTube. "Touch Once, Extract Forever."
     */
    public function up(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            // Store complete yt-dlp JSON output (~50-200KB per video)
            // This allows future extraction of fields we didn't think of today
            $table->json('raw_json')->nullable()->after('status');

            // Store raw VTT subtitle content for transcript re-parsing
            $table->mediumText('raw_subtitles')->nullable()->after('raw_json');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->dropColumn(['raw_json', 'raw_subtitles']);
        });
    }
};
