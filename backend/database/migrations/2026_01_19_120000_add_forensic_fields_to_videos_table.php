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
        Schema::table('videos', function (Blueprint $table) {
            // Core metrics
            $table->bigInteger('view_count')->nullable()->after('description');
            $table->bigInteger('like_count')->nullable()->after('view_count');
            $table->integer('duration_seconds')->nullable()->after('like_count');

            // Context metrics for niche targeting analysis
            $table->string('category')->nullable()->after('upload_date');
            $table->json('tags')->nullable()->after('category');

            // The "FTC Violation" flag - if SponsorBlock says yes but this is false = undisclosed ad
            $table->boolean('is_official_paid_promotion')->default(false)->after('tags');

            // Video availability status for handling deleted/private videos
            $table->enum('status', ['available', 'deleted', 'private', 'unavailable'])->default('available')->after('is_official_paid_promotion');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->dropColumn([
                'view_count',
                'like_count',
                'duration_seconds',
                'category',
                'tags',
                'is_official_paid_promotion',
                'status',
            ]);
        });
    }
};
