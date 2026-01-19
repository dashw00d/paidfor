<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Creator;
use App\Models\CreatorStats;
use Illuminate\Support\Collection;

class BrandSafetyService
{
    private const SCAM_RISK_THRESHOLD = 70;
    private const LOW_DISCLOSURE_THRESHOLD = 50;
    private const HIGH_UNDISCLOSED_THRESHOLD = 10;

    /**
     * Get safety assessment for a creator.
     */
    public function getCreatorSafety(Creator $creator): array
    {
        $stats = $creator->stats;

        if (!$stats) {
            return [
                'creator_slug' => $creator->slug,
                'overall_safety_score' => null,
                'safety_level' => 'unknown',
                'disclosure_rate' => null,
                'scam_brand_count' => 0,
                'scam_brands' => [],
                'risk_flags' => [],
                'recommendation' => 'pending',
                'recommendation_reason' => 'Creator stats are still being calculated.',
            ];
        }

        $riskFlags = $this->calculateRiskFlags($stats);
        $scamBrands = $this->getScamBrandsForCreator($creator);
        $safetyScore = $this->calculateSafetyScore($stats, count($riskFlags), $scamBrands->count());
        $safetyLevel = $this->getSafetyLevel($safetyScore);
        [$recommendation, $reason] = $this->getRecommendation($safetyScore, $riskFlags, $stats);

        return [
            'creator_slug' => $creator->slug,
            'overall_safety_score' => $safetyScore,
            'safety_level' => $safetyLevel,
            'disclosure_rate' => number_format($stats->disclosure_rate, 1) . '%',
            'scam_brand_count' => $scamBrands->count(),
            'scam_brands' => $scamBrands->values()->all(),
            'risk_flags' => $riskFlags,
            'recommendation' => $recommendation,
            'recommendation_reason' => $reason,
        ];
    }

    /**
     * Calculate risk flags for a creator.
     */
    protected function calculateRiskFlags(CreatorStats $stats): array
    {
        $flags = [];

        // Low disclosure rate
        if ($stats->disclosure_rate < self::LOW_DISCLOSURE_THRESHOLD) {
            $flags[] = 'low_disclosure';
        }

        // High undisclosed count
        if ($stats->undisclosed_count >= self::HIGH_UNDISCLOSED_THRESHOLD) {
            $flags[] = 'many_undisclosed';
        }

        // Scam brand associations
        if ($stats->scam_brand_count > 0) {
            $flags[] = 'scam_associations';
        }

        // Multiple deleted videos
        if ($stats->deleted_video_count >= 3) {
            $flags[] = 'deleted_content';
        }

        // Very high sellout score
        if ($stats->sellout_score >= 50) {
            $flags[] = 'high_sellout';
        }

        // Very low forensic rating (highly scripted)
        if ($stats->forensic_rating !== null && $stats->forensic_rating < 30) {
            $flags[] = 'scripted_reads';
        }

        return $flags;
    }

    /**
     * Get scam brands that the creator has promoted.
     */
    protected function getScamBrandsForCreator(Creator $creator): Collection
    {
        return Brand::whereHas('sponsorships', function ($query) use ($creator) {
            $query->where('creator_id', $creator->id);
        })
            ->whereHas('forensics', function ($query) {
                $query->where('overall_forensic_risk', '>=', self::SCAM_RISK_THRESHOLD);
            })
            ->with('forensics')
            ->get()
            ->map(fn ($brand) => [
                'name' => $brand->name,
                'slug' => $brand->slug,
                'risk_score' => $brand->forensics->overall_forensic_risk,
            ]);
    }

    /**
     * Calculate overall safety score.
     */
    protected function calculateSafetyScore(CreatorStats $stats, int $flagCount, int $scamBrandCount): int
    {
        // Start with base score
        $score = 100;

        // Deduct for low disclosure rate
        if ($stats->disclosure_rate < 100) {
            $score -= (100 - $stats->disclosure_rate) * 0.3; // Up to -30 points
        }

        // Deduct for undisclosed sponsorships
        $score -= min($stats->undisclosed_count * 2, 20); // Up to -20 points

        // Deduct for scam brand associations
        $score -= $scamBrandCount * 15; // -15 per scam brand

        // Deduct for deleted videos
        $score -= min($stats->deleted_video_count * 3, 15); // Up to -15 points

        // Deduct for each risk flag
        $score -= $flagCount * 5; // -5 per flag

        // Bonus for good forensic rating
        if ($stats->forensic_rating !== null && $stats->forensic_rating >= 70) {
            $score += 10;
        }

        return max(0, min(100, (int) round($score)));
    }

    /**
     * Get safety level from score.
     */
    protected function getSafetyLevel(int $score): string
    {
        if ($score >= 80) {
            return 'safe';
        }

        if ($score >= 60) {
            return 'moderate';
        }

        if ($score >= 40) {
            return 'caution';
        }

        return 'risky';
    }

    /**
     * Get recommendation and reason.
     *
     * @return array{0: string, 1: string}
     */
    protected function getRecommendation(int $score, array $flags, CreatorStats $stats): array
    {
        if ($score >= 80) {
            return [
                'approve',
                'Creator has a strong track record with good disclosure compliance and no significant red flags.',
            ];
        }

        if ($score >= 60) {
            $concerns = $this->formatConcerns($flags);
            return [
                'review',
                "Creator is generally acceptable but has some concerns: {$concerns}. Manual review recommended.",
            ];
        }

        if ($score >= 40) {
            $concerns = $this->formatConcerns($flags);
            return [
                'caution',
                "Creator has multiple red flags: {$concerns}. Proceed with caution and consider contract safeguards.",
            ];
        }

        $concerns = $this->formatConcerns($flags);
        return [
            'reject',
            "Creator has significant risk factors: {$concerns}. Partnership not recommended.",
        ];
    }

    /**
     * Format risk flags into human-readable concerns.
     */
    protected function formatConcerns(array $flags): string
    {
        $flagDescriptions = [
            'low_disclosure' => 'low FTC disclosure rate',
            'many_undisclosed' => 'many undisclosed sponsorships',
            'scam_associations' => 'history of promoting risky brands',
            'deleted_content' => 'deleted sponsored content',
            'high_sellout' => 'excessive brand partnerships',
            'scripted_reads' => 'inauthentic sponsor reads',
        ];

        $concerns = array_map(
            fn ($flag) => $flagDescriptions[$flag] ?? $flag,
            $flags
        );

        return implode(', ', $concerns);
    }
}
