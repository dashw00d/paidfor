<?php

namespace App\Jobs;

use App\Models\Brand;
use App\Models\BrandStats;
use App\Models\Sponsorship;
use App\Models\Video;
use App\Models\VideoComment;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class CalculateForensicsJob implements ShouldQueue
{
    use Queueable;

    private const DEFAULT_CPM = 25.00; // Default cost per mille (1000 views)

    public function __construct(
        public ?int $brandId = null,
    ) {}

    public function handle(): void
    {
        if ($this->brandId) {
            $this->calculateForBrand($this->brandId);
        } else {
            // Calculate for all brands with sponsorships
            Brand::whereHas('sponsorships')
                ->each(fn($brand) => $this->calculateForBrand($brand->id));
        }
    }

    private function calculateForBrand(int $brandId): void
    {
        $brand = Brand::find($brandId);
        if (!$brand) {
            return;
        }

        $this->info("Calculating forensics for brand: {$brand->name}");

        // Get all sponsorships for this brand with video data
        $sponsorships = Sponsorship::where('brand_id', $brandId)
            ->with(['video', 'creator'])
            ->get();

        if ($sponsorships->isEmpty()) {
            $this->info("No sponsorships found for {$brand->name}");
            return;
        }

        // Core counts
        $totalSponsorships = $sponsorships->count();
        $videoIds = $sponsorships->pluck('video_id')->unique();
        $totalVideos = $videoIds->count();
        $totalCreators = $sponsorships->pluck('creator_id')->filter()->unique()->count();

        // Exposure metrics
        $totalViews = 0;
        $totalExposureSeconds = 0;
        $totalDuration = 0;
        $durationCount = 0;

        // FTC compliance
        $undisclosedCount = 0;
        $deletedVideoCount = 0;

        // Category breakdown
        $categoryBreakdown = [];

        // Monthly trend
        $monthlyTrend = [];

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
                $totalDuration += $duration;
                $durationCount++;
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
        }

        // Calculate averages
        $avgSegmentDuration = $durationCount > 0 ? (int) ($totalDuration / $durationCount) : 0;
        $undisclosedRatio = $totalSponsorships > 0 ? round(($undisclosedCount / $totalSponsorships) * 100, 2) : 0;

        // Script similarity metrics
        $similarityStats = $this->calculateSimilarityStats($brandId);

        // Scam warning count from comments on sponsored videos
        $scamWarningCount = VideoComment::whereIn('video_id', $videoIds)
            ->where('contains_scam_warning', true)
            ->count();

        // Financial estimates
        $estimatedCpm = $brand->stats?->estimated_cpm ?? self::DEFAULT_CPM;
        $estimatedSpend = ($totalViews / 1000) * $estimatedCpm;

        // Sort monthly trend by date
        ksort($monthlyTrend);

        // Sort category breakdown by count
        arsort($categoryBreakdown);

        // Upsert brand stats
        BrandStats::updateOrCreate(
            ['brand_id' => $brandId],
            [
                'total_sponsorships' => $totalSponsorships,
                'total_videos' => $totalVideos,
                'total_creators' => $totalCreators,
                'total_views' => $totalViews,
                'total_exposure_seconds' => $totalExposureSeconds,
                'avg_segment_duration' => $avgSegmentDuration,
                'estimated_spend' => $estimatedSpend,
                'estimated_cpm' => $estimatedCpm,
                'avg_script_similarity' => $similarityStats['avg'],
                'high_similarity_count' => $similarityStats['high'],
                'low_similarity_count' => $similarityStats['low'],
                'undisclosed_count' => $undisclosedCount,
                'undisclosed_ratio' => $undisclosedRatio,
                'scam_warning_count' => $scamWarningCount,
                'category_breakdown' => $categoryBreakdown,
                'monthly_trend' => $monthlyTrend,
                'deleted_video_count' => $deletedVideoCount,
                'calculated_at' => now(),
            ]
        );

        // Also update the brand's total_sponsorships for quick access
        $brand->update(['total_sponsorships' => $totalSponsorships]);

        $this->info("Completed forensics for {$brand->name}: {$totalSponsorships} sponsorships, \${$estimatedSpend} estimated spend");
    }

    /**
     * Calculate script similarity statistics for a brand.
     *
     * @return array{avg: int|null, high: int, low: int}
     */
    private function calculateSimilarityStats(int $brandId): array
    {
        $scores = Sponsorship::where('brand_id', $brandId)
            ->whereNotNull('script_similarity_score')
            ->pluck('script_similarity_score');

        if ($scores->isEmpty()) {
            return ['avg' => null, 'high' => 0, 'low' => 0];
        }

        return [
            'avg' => (int) round($scores->avg()),
            'high' => $scores->filter(fn($s) => $s >= 80)->count(),
            'low' => $scores->filter(fn($s) => $s <= 30)->count(),
        ];
    }

    private function info(string $message): void
    {
        if (app()->runningInConsole()) {
            echo "[CalculateForensics] {$message}\n";
        }
    }
}
