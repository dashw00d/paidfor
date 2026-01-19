<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\BrandForensics;
use App\Models\Sponsorship;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class NetworkAnalysisService
{
    private const RISKY_SCORE_THRESHOLD = 60;
    private const RISKY_COSPONSOR_WEIGHT = 20;

    /**
     * Calculate the co-sponsor network for a brand.
     *
     * Finds all brands that share creators with this brand.
     */
    public function calculateCoSponsorNetwork(Brand $brand): array
    {
        $creatorIds = $this->getCreatorIdsForBrand($brand->id);

        if ($creatorIds->isEmpty()) {
            return [
                'cosponsors' => [],
                'risky_cosponsors' => [],
                'total_count' => 0,
                'risky_count' => 0,
                'ecosystem_risk_score' => 0,
            ];
        }

        $cosponsors = $this->findCosponsors($brand->id, $creatorIds);

        $riskyCosponsors = $cosponsors->filter(function ($cosponsor) {
            return ($cosponsor['forensic_risk'] ?? 0) >= self::RISKY_SCORE_THRESHOLD
                || ($cosponsor['shill_score'] ?? 0) >= 70;
        });

        return [
            'cosponsors' => $cosponsors->values()->all(),
            'risky_cosponsors' => $riskyCosponsors->map(fn($c) => [
                'name' => $c['name'],
                'risk' => $c['forensic_risk'] ?? $c['shill_score'],
            ])->values()->all(),
            'total_count' => $cosponsors->count(),
            'risky_count' => $riskyCosponsors->count(),
            'ecosystem_risk_score' => $this->calculateEcosystemRisk($riskyCosponsors->count(), $cosponsors->count()),
        ];
    }

    /**
     * Find all risky cosponsors for a brand.
     */
    public function findRiskyCosponsors(Brand $brand): Collection
    {
        $network = $this->calculateCoSponsorNetwork($brand);

        return collect($network['risky_cosponsors']);
    }

    /**
     * Get creator IDs that have been sponsored by a brand.
     */
    protected function getCreatorIdsForBrand(int $brandId): Collection
    {
        return Sponsorship::where('brand_id', $brandId)
            ->whereNotNull('creator_id')
            ->distinct()
            ->pluck('creator_id');
    }

    /**
     * Find all brands that share creators with the target brand.
     */
    protected function findCosponsors(int $brandId, Collection $creatorIds): Collection
    {
        return DB::table('sponsorships')
            ->join('brands', 'sponsorships.brand_id', '=', 'brands.id')
            ->leftJoin('brand_forensics', 'brands.id', '=', 'brand_forensics.brand_id')
            ->whereIn('sponsorships.creator_id', $creatorIds)
            ->where('sponsorships.brand_id', '!=', $brandId)
            ->whereNotNull('sponsorships.brand_id')
            ->select([
                'brands.id',
                'brands.name',
                'brands.slug',
                'brands.shill_score',
                'brand_forensics.overall_forensic_risk as forensic_risk',
            ])
            ->groupBy([
                'brands.id',
                'brands.name',
                'brands.slug',
                'brands.shill_score',
                'brand_forensics.overall_forensic_risk',
            ])
            ->selectRaw('COUNT(DISTINCT sponsorships.creator_id) as shared_creators')
            ->orderByDesc('shared_creators')
            ->get()
            ->map(fn($row) => (array) $row);
    }

    /**
     * Calculate ecosystem risk score based on risky cosponsors.
     */
    protected function calculateEcosystemRisk(int $riskyCount, int $totalCount): int
    {
        if ($totalCount === 0) {
            return 0;
        }

        $riskyRatio = $riskyCount / $totalCount;
        $baseScore = $riskyRatio * 50;
        $bonusScore = min($riskyCount * self::RISKY_COSPONSOR_WEIGHT, 50);

        return min(100, (int) round($baseScore + $bonusScore));
    }

    /**
     * Get brands that have the most risky cosponsors.
     */
    public function getBrandsWithRiskyCrowds(int $limit = 20): Collection
    {
        return BrandForensics::with('brand')
            ->where('risky_cosponsor_count', '>', 0)
            ->orderByDesc('ecosystem_risk_score')
            ->limit($limit)
            ->get();
    }
}
