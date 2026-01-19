<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class VideoData extends Data
{
    public function __construct(
        public string $id,
        public ?string $title,
        public ?string $upload_date,
        public ?string $creator_name,
        public int $sponsorship_count,
        public ?int $view_count,
        public ?int $like_count,
        public ?int $duration_seconds,
        public ?string $category,
        public ?array $tags,
        public bool $is_official_paid_promotion,
        public string $status,
    ) {}
}
