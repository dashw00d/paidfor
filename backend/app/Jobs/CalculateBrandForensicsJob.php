<?php

namespace App\Jobs;

use App\Models\Brand;
use App\Models\BrandForensics;
use App\Models\DomainIntel;
use App\Services\DomainIntelService;
use App\Services\DiscountForensicsService;
use App\Services\NetworkAnalysisService;
use App\Services\WebsiteAnalysisService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CalculateBrandForensicsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public int $timeout = 300;

    public function __construct(
        public ?int $brandId = null,
        public bool $forceRefresh = false,
    ) {}

    public function handle(
        NetworkAnalysisService $networkService,
        DiscountForensicsService $discountService,
    ): void {
        if ($this->brandId) {
            $brand = Brand::find($this->brandId);
            if ($brand) {
                $this->calculateForBrand($brand, $networkService, $discountService);
            }
            return;
        }

        $this->calculateForAllBrands($networkService, $discountService);
    }

    protected function calculateForBrand(
        Brand $brand,
        NetworkAnalysisService $networkService,
        DiscountForensicsService $discountService,
    ): void {
        $this->info("Calculating forensics for {$brand->name}");

        $networkData = $networkService->calculateCoSponsorNetwork($brand);
        $discountData = $discountService->analyzeForBrand($brand);
        $domainData = $this->aggregateDomainRisk($brand);

        $completeness = $this->calculateCompleteness($networkData, $discountData, $domainData, $brand);

        $overallRisk = $this->calculateOverallRisk(
            $networkData['ecosystem_risk_score'],
            $discountData['discount_aggressiveness_score'],
            $domainData['avg_risk'],
            $brand->websiteIntel?->website_risk_score ?? 0
        );

        BrandForensics::updateOrCreate(
            ['brand_id' => $brand->id],
            [
                'ecosystem_risk_score' => $networkData['ecosystem_risk_score'],
                'risky_cosponsor_count' => $networkData['risky_count'],
                'risky_cosponsor_brands' => $networkData['risky_cosponsors'],
                'total_cosponsor_count' => $networkData['total_count'],

                'avg_discount_percentage' => $discountData['avg_discount_percentage'],
                'max_discount_percentage' => $discountData['max_discount_percentage'],
                'discount_aggressiveness_score' => $discountData['discount_aggressiveness_score'],
                'fomo_keyword_count' => $discountData['fomo_keyword_count'],
                'fomo_keywords_found' => $discountData['fomo_keywords_found'],

                'avg_domain_risk_score' => $domainData['avg_risk'],
                'high_risk_domain_count' => $domainData['high_risk_count'],

                'dossier_completeness' => $completeness,
                'overall_forensic_risk' => $overallRisk,
                'calculated_at' => now(),
            ]
        );

        $this->info("  Ecosystem risk: {$networkData['ecosystem_risk_score']}");
        $this->info("  Discount aggressiveness: {$discountData['discount_aggressiveness_score']}");
        $this->info("  Domain risk: {$domainData['avg_risk']}");
        $this->info("  Overall risk: {$overallRisk}");
        $this->info("  Completeness: {$completeness}%");
    }

    protected function calculateForAllBrands(
        NetworkAnalysisService $networkService,
        DiscountForensicsService $discountService,
    ): void {
        $brands = Brand::whereHas('sponsorships')
            ->orderByDesc('total_sponsorships')
            ->get();

        $this->info("Calculating forensics for {$brands->count()} brands");

        foreach ($brands as $brand) {
            $existingForensics = $brand->forensics;

            if (!$this->forceRefresh && $existingForensics && !$existingForensics->isStale()) {
                continue;
            }

            $this->calculateForBrand($brand, $networkService, $discountService);
        }
    }

    protected function aggregateDomainRisk(Brand $brand): array
    {
        $domains = $brand->affiliateLinks()
            ->distinct()
            ->pluck('domain');

        if ($domains->isEmpty()) {
            return ['avg_risk' => 0, 'high_risk_count' => 0];
        }

        $domainIntels = DomainIntel::whereIn('domain', $domains)->get();

        if ($domainIntels->isEmpty()) {
            return ['avg_risk' => 0, 'high_risk_count' => 0];
        }

        $avgRisk = (int) round($domainIntels->avg('domain_risk_score'));
        $highRiskCount = $domainIntels->filter(fn($d) => $d->domain_risk_score >= 60)->count();

        return [
            'avg_risk' => $avgRisk,
            'high_risk_count' => $highRiskCount,
        ];
    }

    protected function calculateCompleteness(
        array $networkData,
        array $discountData,
        array $domainData,
        Brand $brand
    ): int {
        $points = 0;
        $maxPoints = 100;

        if ($networkData['total_count'] > 0) {
            $points += 25;
        }

        if ($discountData['avg_discount_percentage'] !== null || $discountData['fomo_keyword_count'] > 0) {
            $points += 25;
        }

        if ($domainData['avg_risk'] > 0) {
            $points += 25;
        }

        if ($brand->websiteIntel) {
            $points += 25;
        }

        return $points;
    }

    protected function calculateOverallRisk(
        int $ecosystemRisk,
        int $discountRisk,
        int $domainRisk,
        int $websiteRisk
    ): int {
        $weights = [
            'ecosystem' => 0.25,
            'discount' => 0.20,
            'domain' => 0.30,
            'website' => 0.25,
        ];

        $weightedScore = (
            $ecosystemRisk * $weights['ecosystem'] +
            $discountRisk * $weights['discount'] +
            $domainRisk * $weights['domain'] +
            $websiteRisk * $weights['website']
        );

        return min(100, (int) round($weightedScore));
    }

    protected function info(string $message): void
    {
        if (app()->runningInConsole()) {
            echo "[CalculateBrandForensics] {$message}\n";
        }
    }
}
