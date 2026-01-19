<?php

namespace App\Jobs;

use App\Models\Brand;
use App\Models\BrandWebsiteIntel;
use App\Services\WebsiteAnalysisService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\RateLimiter;

class AnalyzeBrandWebsiteJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;
    public int $timeout = 120;

    public function __construct(
        public ?int $brandId = null,
    ) {}

    public function handle(WebsiteAnalysisService $service): void
    {
        if ($this->brandId) {
            $this->analyzeSingleBrand($service, $this->brandId);
            return;
        }

        $this->analyzeAllBrands($service);
    }

    protected function analyzeSingleBrand(WebsiteAnalysisService $service, int $brandId): void
    {
        $brand = Brand::find($brandId);

        if (!$brand) {
            $this->info("Brand not found: {$brandId}");
            return;
        }

        if (!$this->acquireRateLimit()) {
            self::dispatch($brandId)
                ->onQueue('forensics')
                ->delay(now()->addSeconds(5));
            return;
        }

        $intel = $service->analyzeWebsite($brand);

        if ($intel) {
            $this->info("Analyzed website for {$brand->name}: score={$intel->website_risk_score}");
        } else {
            $this->info("Could not analyze website for {$brand->name}");
        }
    }

    protected function analyzeAllBrands(WebsiteAnalysisService $service): void
    {
        $analyzedBrandIds = BrandWebsiteIntel::where('last_scraped_at', '>=', now()->subDays(7))
            ->pluck('brand_id');

        $brands = Brand::whereHas('affiliateLinks')
            ->whereNotIn('id', $analyzedBrandIds)
            ->orderByDesc('total_sponsorships')
            ->limit(100)
            ->get();

        $this->info("Found {$brands->count()} brands to analyze");

        foreach ($brands as $brand) {
            self::dispatch($brand->id)
                ->onQueue('forensics')
                ->delay(now()->addSeconds(rand(1, 10)));
        }
    }

    protected function acquireRateLimit(): bool
    {
        return RateLimiter::attempt(
            'website-scrape',
            1,
            fn() => true,
            1
        );
    }

    protected function info(string $message): void
    {
        if (app()->runningInConsole()) {
            echo "[AnalyzeBrandWebsite] {$message}\n";
        }
    }
}
