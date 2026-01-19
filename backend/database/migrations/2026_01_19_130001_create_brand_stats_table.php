<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Pre-calculated forensic metrics for brands.
     * Recalculated by CalculateForensicsJob, consumed by API.
     */
    public function up(): void
    {
        Schema::create('brand_stats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('brand_id')->constrained()->cascadeOnDelete();

            // Core counts
            $table->integer('total_sponsorships')->default(0);
            $table->integer('total_videos')->default(0);
            $table->integer('total_creators')->default(0);

            // Exposure metrics
            $table->bigInteger('total_views')->default(0); // Sum of all sponsored video views
            $table->bigInteger('total_exposure_seconds')->default(0); // duration * views
            $table->integer('avg_segment_duration')->default(0); // Average ad read length in seconds

            // Financial estimates
            $table->decimal('estimated_spend', 12, 2)->default(0); // (views/1000) * CPM
            $table->decimal('estimated_cpm', 8, 2)->default(25.00); // Configurable per brand

            // Authenticity metrics
            $table->integer('avg_script_similarity')->nullable(); // 0-100, higher = more scripted
            $table->integer('high_similarity_count')->default(0); // Segments with >80% match
            $table->integer('low_similarity_count')->default(0); // Segments with <30% match

            // FTC compliance
            $table->integer('undisclosed_count')->default(0); // SponsorBlock yes, YouTube no
            $table->decimal('undisclosed_ratio', 5, 2)->default(0); // Percentage

            // Audience sentiment
            $table->integer('scam_warning_count')->default(0); // Comments with scam warnings

            // Category targeting
            $table->json('category_breakdown')->nullable(); // {"Gaming": 500, "Tech": 300}
            $table->json('monthly_trend')->nullable(); // {"2024-01": 50, "2024-02": 75}

            // Deleted video forensics
            $table->integer('deleted_video_count')->default(0); // Videos creator deleted

            $table->timestamp('calculated_at')->nullable();
            $table->timestamps();

            $table->unique('brand_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('brand_stats');
    }
};
