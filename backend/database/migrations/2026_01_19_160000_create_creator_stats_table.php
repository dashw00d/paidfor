<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Pre-calculated metrics for creator report cards.
     * Recalculated by CalculateCreatorStatsJob, consumed by API.
     */
    public function up(): void
    {
        Schema::create('creator_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('creator_id')->constrained()->cascadeOnDelete();

            // Core counts
            $table->integer('total_sponsorships')->default(0);
            $table->integer('total_videos')->default(0);
            $table->integer('unique_brands')->default(0);

            // Sellout metrics
            $table->decimal('sellout_score', 5, 2)->default(0); // (unique_brands / total_videos) * 100
            $table->decimal('sponsor_saturation', 5, 2)->default(0); // sponsored / total videos %

            // Exposure metrics
            $table->bigInteger('total_views')->default(0);
            $table->bigInteger('total_exposure_seconds')->default(0);
            $table->decimal('estimated_earnings', 12, 2)->default(0);

            // Forensic Rating (inverse of script similarity)
            $table->integer('avg_script_similarity')->nullable(); // 0-100, higher = more scripted
            $table->tinyInteger('forensic_rating')->nullable(); // 100 - avg_script_similarity

            // FTC Compliance
            $table->integer('undisclosed_count')->default(0);
            $table->decimal('disclosure_rate', 5, 2)->default(0); // % properly disclosed

            // Risk indicators
            $table->integer('scam_brand_count')->default(0);
            $table->integer('deleted_video_count')->default(0);

            // Aggregations (JSON)
            $table->json('top_sponsors')->nullable(); // [{brand_id, name, slug, count}]
            $table->json('category_breakdown')->nullable(); // {"Gaming": 50, "Tech": 30}
            $table->json('monthly_trend')->nullable(); // {"2024-01": 5, "2024-02": 7}

            $table->timestamp('calculated_at')->nullable();
            $table->timestamps();

            $table->unique('creator_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('creator_stats');
    }
};
