<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class BrandData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public string $slug,
        public int $shill_score,
        public int $total_sponsorships,
        public array $monthly_history,
        public ?array $fingerprints,
    ) {}
}
