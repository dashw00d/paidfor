<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class CreatorStatsData extends Data
{
    public function __construct(
        public int $creator_id,
        public string $creator_name,
        public string $creator_slug,
        public string $channel_id,

        // Core counts
        public int $total_sponsorships,
        public int $total_videos,
        public int $unique_brands,

        // Sellout metrics
        public string $sellout_score,
        public string $sellout_level, // 'high', 'medium', 'low'
        public string $sponsor_saturation,

        // Exposure
        public int $total_views,
        public string $formatted_views,
        public int $total_exposure_seconds,
        public string $formatted_exposure,

        // Financial
        public string $estimated_earnings,
        public string $formatted_earnings,

        // Forensic Rating
        public ?int $avg_script_similarity,
        public ?int $forensic_rating,
        public string $authenticity_level, // 'authentic', 'mixed', 'scripted'

        // FTC Compliance
        public int $undisclosed_count,
        public string $disclosure_rate,
        public string $compliance_level, // 'excellent', 'good', 'fair', 'poor'

        // Risk indicators
        public int $scam_brand_count,
        public int $deleted_video_count,

        // Aggregations
        public ?array $top_sponsors,
        public ?array $category_breakdown,
        public ?array $monthly_trend,

        public ?string $calculated_at,
    ) {}
}
