<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class CosponsorData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public string $slug,
        public int $shill_score,
        public ?int $forensic_risk,
        public int $shared_creators,
        public string $risk_level,
    ) {}
}
