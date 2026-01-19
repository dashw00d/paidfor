<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class SponsorshipData extends Data
{
    public function __construct(
        public int $id,
        public ?string $uuid,
        public string $video_id,
        public ?string $video_title,
        public float $start_time,
        public float $end_time,
        public int $votes,
        public ?string $sb_category,
        public ?string $transcript_segment,
        public ?int $script_similarity_score,
        public ?int $brand_id,
        public ?string $brand_name,
        public ?string $brand_slug,
        public ?int $creator_id,
        public ?string $creator_name,
        public ?string $creator_slug,
        public bool $is_undisclosed,
    ) {}
}
