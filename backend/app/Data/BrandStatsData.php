<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class BrandStatsData extends Data
{
    public function __construct(
        public int $brand_id,
        public string $brand_name,
        public string $brand_slug,

        // Core counts
        public int $total_sponsorships,
        public int $total_videos,
        public int $total_creators,

        // Exposure
        public int $total_views,
        public int $total_exposure_seconds,
        public int $avg_segment_duration,

        // Financial
        public string $estimated_spend,
        public string $estimated_cpm,

        // Authenticity
        public ?int $avg_script_similarity,
        public int $high_similarity_count,
        public int $low_similarity_count,

        // FTC compliance
        public int $undisclosed_count,
        public string $undisclosed_ratio,

        // Sentiment
        public int $scam_warning_count,

        // Breakdowns
        public ?array $category_breakdown,
        public ?array $monthly_trend,

        // Deleted
        public int $deleted_video_count,

        public ?string $calculated_at,
    ) {}
}
