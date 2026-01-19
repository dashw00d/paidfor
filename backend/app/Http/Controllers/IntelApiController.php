<?php

namespace App\Http\Controllers;

use App\Data\BrandSafetyData;
use App\Data\CompetitorIntelData;
use App\Data\SpendingComparisonData;
use App\Models\Brand;
use App\Models\Creator;
use App\Services\BrandSafetyService;
use App\Services\CompetitorIntelService;
use Illuminate\Http\JsonResponse;

class IntelApiController extends Controller
{
    public function __construct(
        private CompetitorIntelService $competitorService,
        private BrandSafetyService $safetyService,
    ) {}

    /**
     * Get competitor intelligence for a brand.
     *
     * GET /api/intel/brand/{slug}/competitors
     */
    public function brandCompetitors(string $slug): JsonResponse|CompetitorIntelData
    {
        $brand = Brand::where('slug', $slug)->first();

        if (!$brand) {
            return response()->json([
                'error' => 'Brand not found',
                'message' => "No brand found with slug '{$slug}'",
            ], 404);
        }

        $analysis = $this->competitorService->getCompetitorAnalysis($brand);

        return new CompetitorIntelData(
            brand_slug: $analysis['brand_slug'],
            competitors: $analysis['competitors'],
            top_shared_creators: $analysis['top_shared_creators'],
            spending_comparison: new SpendingComparisonData(
                target_spend: $analysis['spending_comparison']['target_spend'],
                competitor_avg_spend: $analysis['spending_comparison']['competitor_avg_spend'],
                competitor_max_spend: $analysis['spending_comparison']['competitor_max_spend'],
                percentile_rank: $analysis['spending_comparison']['percentile_rank'],
            ),
        );
    }

    /**
     * Get brand safety assessment for a creator.
     *
     * GET /api/intel/creator/{slug}/safety
     */
    public function creatorSafety(string $slug): JsonResponse|BrandSafetyData
    {
        $creator = Creator::where('slug', $slug)->with('stats')->first();

        if (!$creator) {
            return response()->json([
                'error' => 'Creator not found',
                'message' => "No creator found with slug '{$slug}'",
            ], 404);
        }

        $safety = $this->safetyService->getCreatorSafety($creator);

        return new BrandSafetyData(
            creator_slug: $safety['creator_slug'],
            overall_safety_score: $safety['overall_safety_score'],
            safety_level: $safety['safety_level'],
            disclosure_rate: $safety['disclosure_rate'],
            scam_brand_count: $safety['scam_brand_count'],
            scam_brands: $safety['scam_brands'],
            risk_flags: $safety['risk_flags'],
            recommendation: $safety['recommendation'],
            recommendation_reason: $safety['recommendation_reason'],
        );
    }
}
