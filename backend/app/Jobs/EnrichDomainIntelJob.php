<?php

namespace App\Jobs;

use App\Models\AffiliateLink;
use App\Models\DomainIntel;
use App\Services\DomainIntelService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\RateLimiter;

class EnrichDomainIntelJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public int $timeout = 60;

    public function __construct(
        public ?string $domain = null,
    ) {}

    public function handle(DomainIntelService $service): void
    {
        if ($this->domain) {
            $this->enrichSingleDomain($service, $this->domain);
            return;
        }

        $this->enrichAllDomains($service);
    }

    protected function enrichSingleDomain(DomainIntelService $service, string $domain): void
    {
        if (!$this->acquireRateLimit()) {
            self::dispatch($domain)
                ->onQueue('forensics')
                ->delay(now()->addSeconds(10));
            return;
        }

        $service->enrichDomain($domain);
        $this->info("Enriched domain: {$domain}");
    }

    protected function enrichAllDomains(DomainIntelService $service): void
    {
        $domains = AffiliateLink::select('domain')
            ->distinct()
            ->pluck('domain');

        $existingDomains = DomainIntel::where('whois_fetched_at', '>=', now()->subDays(30))
            ->pluck('domain');

        $domainsToEnrich = $domains->diff($existingDomains);

        $this->info("Found {$domainsToEnrich->count()} domains to enrich");

        foreach ($domainsToEnrich as $domain) {
            self::dispatch($domain)
                ->onQueue('forensics')
                ->delay(now()->addSeconds(rand(1, 10)));
        }
    }

    protected function acquireRateLimit(): bool
    {
        return RateLimiter::attempt(
            'whois-lookup',
            10,
            fn() => true,
            60
        );
    }

    protected function info(string $message): void
    {
        if (app()->runningInConsole()) {
            echo "[EnrichDomainIntel] {$message}\n";
        }
    }
}
