<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class BrandWebsiteIntelData extends Data
{
    public function __construct(
        public int $brand_id,
        public ?string $homepage_url,
        public ?string $platform_detected,
        public bool $is_dropshipper,
        public bool $has_broken_social_links,
        public ?array $social_links_checked,
        public int $website_risk_score,
        public string $risk_level,
        public ?string $last_scraped_at,
    ) {}
}
