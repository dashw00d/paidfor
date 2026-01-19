<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class CreatorData extends Data
{
    public function __construct(
        public int $id,
        public string $channel_id,
        public string $name,
        public string $slug,
        public int $sponsorship_count,
    ) {}
}
