<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class DomainIntelData extends Data
{
    public function __construct(
        public int $id,
        public string $domain,
        public ?string $registrar,
        public ?string $creation_date,
        public ?int $domain_age_days,
        public bool $is_privacy_protected,
        public bool $is_new_domain,
        public ?string $hosting_provider,
        public ?string $server_country,
        public bool $is_offshore_hosted,
        public int $domain_risk_score,
        public array $risk_flags,
        public string $risk_level,
        public string $formatted_age,
        public ?string $whois_fetched_at,
    ) {}
}
