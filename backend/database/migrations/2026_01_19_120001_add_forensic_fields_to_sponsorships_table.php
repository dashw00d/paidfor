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
        Schema::table('sponsorships', function (Blueprint $table) {
            // SponsorBlock UUID for deduplication on re-imports
            $table->string('uuid', 64)->nullable()->unique()->after('id');

            // SponsorBlock category (sponsor, selfpromo, interaction, intro, outro, etc.)
            $table->string('sb_category', 30)->nullable()->after('votes');

            // The actual spoken ad-read text extracted from subtitles
            $table->text('transcript_segment')->nullable()->after('sb_category');

            // Score indicating how closely this matches known brand scripts (0-100)
            $table->integer('script_similarity_score')->nullable()->after('transcript_segment');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sponsorships', function (Blueprint $table) {
            $table->dropColumn([
                'uuid',
                'sb_category',
                'transcript_segment',
                'script_similarity_score',
            ]);
        });
    }
};
