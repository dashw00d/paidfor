<?php

return [
    /*
    |--------------------------------------------------------------------------
    | IPv6 Rotation (Vultr Ghost Swarm)
    |--------------------------------------------------------------------------
    |
    | When enabled, the scraper will generate random IPv6 addresses from
    | the configured /64 subnet for each request. This provides 18 quintillion
    | unique IPs to rotate through, making rate limiting nearly impossible.
    |
    | SCRAPER_IPV6_PREFIX should be the first 4 blocks of your /64 subnet,
    | e.g., "2001:19f0:5:1234" (without trailing colons).
    |
    */

    'ipv6_rotation_enabled' => env('SCRAPER_IPV6_ENABLED', false),
    'ipv6_subnet_prefix' => env('SCRAPER_IPV6_PREFIX', ''),

    /*
    |--------------------------------------------------------------------------
    | Anti-Detection Settings
    |--------------------------------------------------------------------------
    |
    | Configure delays and user agent to appear more human-like.
    | Sleep values add pauses between requests to avoid pattern detection.
    |
    */

    'sleep_between_requests' => env('SCRAPER_SLEEP_REQUESTS', 1.5),
    'min_sleep_interval' => env('SCRAPER_MIN_SLEEP', 2),
    'max_sleep_interval' => env('SCRAPER_MAX_SLEEP', 10),
    'user_agent' => env('SCRAPER_USER_AGENT', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'),

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting & Backoff
    |--------------------------------------------------------------------------
    |
    | When YouTube returns 429 (Too Many Requests), we implement exponential
    | backoff. After max_consecutive_429s, the nuclear option is triggered.
    |
    */

    'max_consecutive_429s' => env('SCRAPER_MAX_429S', 5),
    'backoff_multiplier' => env('SCRAPER_BACKOFF_MULTIPLIER', 2),
    'initial_backoff_seconds' => env('SCRAPER_INITIAL_BACKOFF', 60),
    'max_backoff_seconds' => env('SCRAPER_MAX_BACKOFF', 3600),

    /*
    |--------------------------------------------------------------------------
    | Queue Settings
    |--------------------------------------------------------------------------
    |
    | Scraper jobs are dispatched to a dedicated queue so they can be
    | processed by a separate worker on the Mercenary VPS.
    |
    */

    'queue_name' => env('SCRAPER_QUEUE', 'scraper'),

    /*
    |--------------------------------------------------------------------------
    | Vultr API (Nuclear Option)
    |--------------------------------------------------------------------------
    |
    | When max consecutive 429s are reached, the RotateVpsJob can automatically
    | destroy the current Vultr instance and create a fresh one with a new
    | /64 IPv6 subnet. Requires Vultr API access.
    |
    */

    'vultr_api_key' => env('VULTR_API_KEY', ''),
    'vultr_instance_id' => env('VULTR_INSTANCE_ID', ''),
    'vultr_startup_script_id' => env('VULTR_STARTUP_SCRIPT_ID', ''),
    'vultr_region' => env('VULTR_REGION', 'ewr'),
];
