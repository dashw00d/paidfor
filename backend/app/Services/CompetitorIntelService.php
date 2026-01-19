<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\BrandStats;
use App\Models\Sponsorship;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CompetitorIntelService
{
    private const DEFAULT_CPM = 25.00;

    /**
     * Get competitor analysis for a brand.
     */
    public function getCompetitorAnalysis(Brand $brand): array
    {
        $creatorIds = $this->getCreatorIdsForBrand($brand->id);

        if ($creatorIds->isEmpty()) {
            return [
                'brand_slug' => $brand->slug,
                'competitors' => [],
                'top_shared_creators' => [],
                'spending_comparison' => [],
            ];
        }

        $competitors = $this->findCompetitors($brand->id, $creatorIds);
        $topSharedCreators = $this->getTopSharedCreators($brand->id, $creatorIds);
        $spendingComparison = $this->getSpendingComparison($brand, $competitors);

        return [
            'brand_slug' => $brand->slug,
            'competitors' => $competitors->values()->all(),
            'top_shared_creators' => $topSharedCreators->values()->all(),
            'spending_comparison' => $spendingComparison,
        ];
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
     * Find competing brands that share creators.
     */
    protected function findCompetitors(int $brandId, Collection $creatorIds): Collection
    {
        return DB::table('sponsorships')
            ->join('brands', 'sponsorships.brand_id', '=', 'brands.id')
            ->leftJoin('brand_stats', 'brands.id', '=', 'brand_stats.brand_id')
            ->whereIn('sponsorships.creator_id', $creatorIds)
            ->where('sponsorships.brand_id', '!=', $brandId)
            ->whereNotNull('sponsorships.brand_id')
            ->select([
                'brands.id',
                'brands.name',
                'brands.slug',
                'brand_stats.total_sponsorships',
                'brand_stats.estimated_spend',
                'brand_stats.total_views',
            ])
            ->groupBy([
                'brands.id',
                'brands.name',
                'brands.slug',
                'brand_stats.total_sponsorships',
                'brand_stats.estimated_spend',
                'brand_stats.total_views',
            ])
            ->selectRaw('COUNT(DISTINCT sponsorships.creator_id) as shared_creators')
            ->orderByDesc('shared_creators')
            ->limit(20)
            ->get()
            ->map(function ($row) use ($creatorIds) {
                $overlapScore = round(($row->shared_creators / max(1, $creatorIds->count())) * 100, 1);
                return [
                    'slug' => $row->slug,
                    'name' => $row->name,
                    'shared_creators' => $row->shared_creators,
                    'estimated_spend' => $row->estimated_spend ? round($row->estimated_spend, 0) : null,
                    'overlap_score' => $overlapScore,
                    'total_sponsorships' => $row->total_sponsorships,
                ];
            });
    }

    /**
     * Get top shared creators between brands.
     */
    protected function getTopSharedCreators(int $brandId, Collection $creatorIds): Collection
    {
        return DB::table('sponsorships')
            ->join('creators', 'sponsorships.creator_id', '=', 'creators.id')
            ->whereIn('sponsorships.creator_id', $creatorIds)
            ->whereNotNull('sponsorships.brand_id')
            ->select([
                'creators.id',
                'creators.name',
                'creators.slug',
            ])
            ->groupBy([
                'creators.id',
                'creators.name',
                'creators.slug',
            ])
            ->selectRaw('COUNT(DISTINCT sponsorships.brand_id) as brands_promoted')
            ->orderByDesc('brands_promoted')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'name' => $row->name,
                'slug' => $row->slug,
                'brands_promoted' => $row->brands_promoted,
            ]);
    }

    /**
     * Get spending comparison between target brand and competitors.
     */
    protected function getSpendingComparison(Brand $brand, Collection $competitors): array
    {
        $targetStats = $brand->stats;
        $targetSpend = $targetStats?->estimated_spend ?? 0;

        $competitorSpendings = $competitors
            ->filter(fn ($c) => $c['estimated_spend'] !== null)
            ->map(fn ($c) => $c['estimated_spend'])
            ->values();

        if ($competitorSpendings->isEmpty()) {
            return [
                'target_spend' => round($targetSpend, 0),
                'competitor_avg_spend' => null,
                'competitor_max_spend' => null,
                'percentile_rank' => null,
            ];
        }

        $avgSpend = $competitorSpendings->avg();
        $maxSpend = $competitorSpendings->max();

        // Calculate percentile rank
        $belowTarget = $competitorSpendings->filter(fn ($s) => $s < $targetSpend)->count();
        $percentileRank = round(($belowTarget / $competitorSpendings->count()) * 100, 1);

        return [
            'target_spend' => round($targetSpend, 0),
            'competitor_avg_spend' => round($avgSpend, 0),
            'competitor_max_spend' => round($maxSpend, 0),
            'percentile_rank' => $percentileRank,
        ];
    }
}
