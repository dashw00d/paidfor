<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class CompetitorData extends Data
{
    public function __construct(
        public string $slug,
        public string $name,
        public int $shared_creators,
        public ?int $estimated_spend,
        public float $overlap_score,
        public ?int $total_sponsorships,
    ) {}
}

#[TypeScript]
class SharedCreatorData extends Data
{
    public function __construct(
        public string $name,
        public string $slug,
        public int $brands_promoted,
    ) {}
}

#[TypeScript]
class SpendingComparisonData extends Data
{
    public function __construct(
        public int $target_spend,
        public ?int $competitor_avg_spend,
        public ?int $competitor_max_spend,
        public ?float $percentile_rank,
    ) {}
}

#[TypeScript]
class CompetitorIntelData extends Data
{
    public function __construct(
        public string $brand_slug,
        /** @var CompetitorData[] */
        public array $competitors,
        /** @var SharedCreatorData[] */
        public array $top_shared_creators,
        public SpendingComparisonData $spending_comparison,
    ) {}
}
