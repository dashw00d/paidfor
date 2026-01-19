<?php

namespace App\Jobs;

use App\Models\Brand;
use App\Models\Creator;
use App\Models\CreatorStats;
use App\Models\Sponsorship;
use App\Models\Video;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CalculateCreatorStatsJob implements ShouldQueue
{
    use Queueable;

    private const DEFAULT_CPM = 25.00; // Default cost per mille (1000 views)
    private const SCAM_RISK_THRESHOLD = 70; // Brands with overall_forensic_risk >= 70 are considered risky

    public function __construct(
        public ?int $creatorId = null,
    ) {}

    public function handle(): void
    {
        if ($this->creatorId) {
            $this->calculateForCreator($this->creatorId);
        } else {
            // Calculate for all creators with sponsorships
            Creator::whereHas('sponsorships')
                ->each(fn($creator) => $this->calculateForCreator($creator->id));
        }
    }

    private function calculateForCreator(int $creatorId): void
    {
        $creator = Creator::find($creatorId);
        if (!$creator) {
            return;
        }

        $this->info("Calculating stats for creator: {$creator->name}");

        // Get all sponsorships for this creator with video data
        $sponsorships = Sponsorship::where('creator_id', $creatorId)
            ->with(['video', 'brand.forensics'])
            ->get();

        if ($sponsorships->isEmpty()) {
            $this->info("No sponsorships found for {$creator->name}");
            return;
        }

        // Get total video count for this creator (not just sponsored videos)
        $totalVideos = Video::where('creator_id', $creatorId)->count();

        // Core counts
        $totalSponsorships = $sponsorships->count();
        $brandIds = $sponsorships->pluck('brand_id')->filter()->unique();
        $uniqueBrands = $brandIds->count();

        // Sellout metrics
        $selloutScore = $totalVideos > 0
            ? round(($uniqueBrands / $totalVideos) * 100, 2)
            : 0;
        $sponsorSaturation = $totalVideos > 0
            ? round(($totalSponsorships / $totalVideos) * 100, 2)
            : 0;

        // Exposure metrics
        $totalViews = 0;
        $totalExposureSeconds = 0;

        // FTC compliance
        $undisclosedCount = 0;
        $deletedVideoCount = 0;

        // Category breakdown
        $categoryBreakdown = [];

        // Monthly trend
        $monthlyTrend = [];

        // Brand counts for top sponsors
        $brandCounts = [];

        foreach ($sponsorships as $sponsorship) {
            $video = $sponsorship->video;

            if (!$video) {
                continue;
            }

            // Views
            $views = $video->view_count ?? 0;
            $totalViews += $views;

            // Exposure (duration * views)
            $duration = $sponsorship->duration();
            if ($duration > 0) {
                $totalExposureSeconds += (int) ($duration * $views);
            }

            // FTC compliance check
            if ($video->status === 'available' && !$video->is_official_paid_promotion) {
                $undisclosedCount++;
            }

            // Deleted video count
            if ($video->status === 'deleted') {
                $deletedVideoCount++;
            }

            // Category breakdown
            $category = $video->category ?? 'Unknown';
            $categoryBreakdown[$category] = ($categoryBreakdown[$category] ?? 0) + 1;

            // Monthly trend (based on upload date)
            if ($video->upload_date) {
                $month = $video->upload_date->format('Y-m');
                $monthlyTrend[$month] = ($monthlyTrend[$month] ?? 0) + 1;
            }

            // Brand counting for top sponsors
            if ($sponsorship->brand_id) {
                $brandCounts[$sponsorship->brand_id] = ($brandCounts[$sponsorship->brand_id] ?? 0) + 1;
            }
        }

        // Calculate disclosure rate
        $disclosureRate = $totalSponsorships > 0
            ? round((($totalSponsorships - $undisclosedCount) / $totalSponsorships) * 100, 2)
            : 100;

        // Script similarity metrics
        $similarityStats = $this->calculateSimilarityStats($creatorId);

        // Forensic rating (inverse of script similarity)
        $forensicRating = $similarityStats['avg'] !== null
            ? 100 - $similarityStats['avg']
            : null;

        // Count scam brands (brands with high forensic risk)
        $scamBrandCount = $this->countScamBrands($brandIds);

        // Financial estimates
        $estimatedEarnings = ($totalViews / 1000) * self::DEFAULT_CPM;

        // Sort monthly trend by date
        ksort($monthlyTrend);

        // Sort category breakdown by count
        arsort($categoryBreakdown);

        // Build top sponsors list
        $topSponsors = $this->buildTopSponsors($brandCounts);

        // Upsert creator stats
        CreatorStats::updateOrCreate(
            ['creator_id' => $creatorId],
            [
                'total_sponsorships' => $totalSponsorships,
                'total_videos' => $totalVideos,
                'unique_brands' => $uniqueBrands,
                'sellout_score' => $selloutScore,
                'sponsor_saturation' => $sponsorSaturation,
                'total_views' => $totalViews,
                'total_exposure_seconds' => $totalExposureSeconds,
                'estimated_earnings' => $estimatedEarnings,
                'avg_script_similarity' => $similarityStats['avg'],
                'forensic_rating' => $forensicRating,
                'undisclosed_count' => $undisclosedCount,
                'disclosure_rate' => $disclosureRate,
                'scam_brand_count' => $scamBrandCount,
                'deleted_video_count' => $deletedVideoCount,
                'top_sponsors' => $topSponsors,
                'category_breakdown' => $categoryBreakdown,
                'monthly_trend' => $monthlyTrend,
                'calculated_at' => now(),
            ]
        );

        $this->info("Completed stats for {$creator->name}: {$totalSponsorships} sponsorships, \${$estimatedEarnings} estimated earnings");
    }

    /**
     * Calculate script similarity statistics for a creator.
     *
     * @return array{avg: int|null}
     */
    private function calculateSimilarityStats(int $creatorId): array
    {
        $scores = Sponsorship::where('creator_id', $creatorId)
            ->whereNotNull('script_similarity_score')
            ->pluck('script_similarity_score');

        if ($scores->isEmpty()) {
            return ['avg' => null];
        }

        return [
            'avg' => (int) round($scores->avg()),
        ];
    }

    /**
     * Count brands with high forensic risk (scam brands).
     */
    private function countScamBrands($brandIds): int
    {
        if ($brandIds->isEmpty()) {
            return 0;
        }

        return Brand::whereIn('id', $brandIds)
            ->whereHas('forensics', function ($query) {
                $query->where('overall_forensic_risk', '>=', self::SCAM_RISK_THRESHOLD);
            })
            ->count();
    }

    /**
     * Build top sponsors list with brand details.
     *
     * @return array<array{brand_id: int, name: string, slug: string, count: int}>
     */
    private function buildTopSponsors(array $brandCounts): array
    {
        if (empty($brandCounts)) {
            return [];
        }

        // Sort by count descending and take top 10
        arsort($brandCounts);
        $topBrandIds = array_slice(array_keys($brandCounts), 0, 10);

        // Fetch brand details
        $brands = Brand::whereIn('id', $topBrandIds)
            ->get()
            ->keyBy('id');

        $topSponsors = [];
        foreach ($topBrandIds as $brandId) {
            $brand = $brands->get($brandId);
            if ($brand) {
                $topSponsors[] = [
                    'brand_id' => $brand->id,
                    'name' => $brand->name,
                    'slug' => $brand->slug,
                    'count' => $brandCounts[$brandId],
                ];
            }
        }

        return $topSponsors;
    }

    private function info(string $message): void
    {
        if (app()->runningInConsole()) {
            echo "[CalculateCreatorStats] {$message}\n";
        }
    }
}
