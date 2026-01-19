<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class AffiliateLinkData extends Data
{
    public function __construct(
        public int $id,
        public string $video_id,
        public ?int $brand_id,
        public ?string $brand_name,
        public string $raw_text,
        public string $url,
        public string $domain,
        public ?string $path,
        public ?string $discount_code,
        public ?string $discount_info,
        public ?string $utm_source,
        public ?string $utm_campaign,
        public bool $is_hidden_redirect,
        public ?string $resolved_domain,
        public int $link_position_index,
        public ?string $formatted_discount,
        public bool $is_high_priority,
    ) {}
}
