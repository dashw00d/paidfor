<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ScamBrandData extends Data
{
    public function __construct(
        public string $name,
        public string $slug,
        public int $risk_score,
    ) {}
}

#[TypeScript]
class BrandSafetyData extends Data
{
    public function __construct(
        public string $creator_slug,
        public ?int $overall_safety_score,
        public string $safety_level,
        public ?string $disclosure_rate,
        public int $scam_brand_count,
        /** @var ScamBrandData[] */
        public array $scam_brands,
        /** @var string[] */
        public array $risk_flags,
        public string $recommendation,
        public string $recommendation_reason,
    ) {}
}
