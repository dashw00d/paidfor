<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class BrandForensicsData extends Data
{
    public function __construct(
        public int $brand_id,
        public string $brand_name,
        public string $brand_slug,

        // Network Analysis
        public int $ecosystem_risk_score,
        public string $ecosystem_risk_level,
        public int $risky_cosponsor_count,
        public array $risky_cosponsor_brands,
        public int $total_cosponsor_count,

        // Discount Forensics
        public ?string $avg_discount_percentage,
        public ?string $max_discount_percentage,
        public int $discount_aggressiveness_score,
        public string $discount_aggressiveness_level,
        public int $fomo_keyword_count,
        public array $fomo_keywords_found,

        // Domain Risk
        public int $avg_domain_risk_score,
        public int $high_risk_domain_count,

        // Website Intel
        public ?BrandWebsiteIntelData $website_intel,

        // Overall
        public int $dossier_completeness,
        public int $overall_forensic_risk,
        public string $overall_risk_level,
        public ?string $calculated_at,
    ) {}
}
