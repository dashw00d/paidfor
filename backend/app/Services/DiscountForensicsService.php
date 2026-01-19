<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\AffiliateLink;
use Illuminate\Support\Collection;

class DiscountForensicsService
{
    private const FOMO_KEYWORDS = [
        'limited time',
        'act now',
        'hurry',
        'don\'t miss',
        'ending soon',
        'last chance',
        'exclusive',
        'special offer',
        'only today',
        'flash sale',
        'while supplies last',
        'urgent',
        'expires',
        'final hours',
        'running out',
    ];

    private const DISCOUNT_PATTERNS = [
        '/(\d{1,3})%\s*off/i',
        '/save\s*(\d{1,3})%/i',
        '/(\d{1,3})%\s*discount/i',
        '/(\d{1,3})%\s*savings?/i',
        '/get\s*(\d{1,3})%/i',
    ];

    /**
     * Analyze discounts and FOMO tactics for a brand.
     */
    public function analyzeForBrand(Brand $brand): array
    {
        $videos = $brand->sponsorships()
            ->with('video')
            ->get()
            ->pluck('video')
            ->filter();

        $discountData = $this->analyzeDiscounts($videos);
        $fomoData = $this->analyzeFomoKeywords($videos);

        return [
            'avg_discount_percentage' => $discountData['avg'],
            'max_discount_percentage' => $discountData['max'],
            'discount_aggressiveness_score' => $this->calculateAggressivenessScore($discountData, $fomoData),
            'fomo_keyword_count' => $fomoData['count'],
            'fomo_keywords_found' => $fomoData['keywords'],
        ];
    }

    /**
     * Extract discount percentage from text.
     */
    public function extractDiscountPercentage(string $text): ?int
    {
        foreach (self::DISCOUNT_PATTERNS as $pattern) {
            if (preg_match($pattern, $text, $matches)) {
                $discount = (int) $matches[1];
                if ($discount > 0 && $discount <= 100) {
                    return $discount;
                }
            }
        }

        return null;
    }

    /**
     * Detect FOMO keywords in text.
     */
    public function detectFomoKeywords(string $text): array
    {
        $text = strtolower($text);
        $found = [];

        foreach (self::FOMO_KEYWORDS as $keyword) {
            if (str_contains($text, $keyword)) {
                $found[] = $keyword;
            }
        }

        return array_unique($found);
    }

    /**
     * Analyze discount percentages across videos.
     */
    protected function analyzeDiscounts(Collection $videos): array
    {
        $percentages = [];

        foreach ($videos as $video) {
            if (!$video || !$video->description) {
                continue;
            }

            $discount = $this->extractDiscountPercentage($video->description);
            if ($discount !== null) {
                $percentages[] = $discount;
            }
        }

        if (empty($percentages)) {
            return ['avg' => null, 'max' => null, 'count' => 0];
        }

        return [
            'avg' => round(array_sum($percentages) / count($percentages), 2),
            'max' => max($percentages),
            'count' => count($percentages),
        ];
    }

    /**
     * Analyze FOMO keywords across videos.
     */
    protected function analyzeFomoKeywords(Collection $videos): array
    {
        $allKeywords = [];
        $totalCount = 0;

        foreach ($videos as $video) {
            if (!$video || !$video->description) {
                continue;
            }

            $keywords = $this->detectFomoKeywords($video->description);
            $allKeywords = array_merge($allKeywords, $keywords);
            $totalCount += count($keywords);
        }

        return [
            'keywords' => array_values(array_unique($allKeywords)),
            'count' => $totalCount,
        ];
    }

    /**
     * Calculate discount aggressiveness score (0-100).
     */
    protected function calculateAggressivenessScore(array $discountData, array $fomoData): int
    {
        $score = 0;

        if ($discountData['max'] !== null) {
            if ($discountData['max'] > 50) {
                $score += 25;
            } elseif ($discountData['max'] > 30) {
                $score += 15;
            } elseif ($discountData['max'] > 20) {
                $score += 10;
            }
        }

        if ($discountData['avg'] !== null && $discountData['avg'] > 40) {
            $score += 20;
        }

        $keywordScore = min(count($fomoData['keywords']) * 5, 35);
        $score += $keywordScore;

        if ($fomoData['count'] > 10) {
            $score += 20;
        } elseif ($fomoData['count'] > 5) {
            $score += 10;
        }

        return min(100, $score);
    }

    /**
     * Get brands with the most aggressive discounting.
     */
    public function getMostAggressiveBrands(int $limit = 20): Collection
    {
        return \App\Models\BrandForensics::with('brand')
            ->where('discount_aggressiveness_score', '>', 0)
            ->orderByDesc('discount_aggressiveness_score')
            ->limit($limit)
            ->get();
    }
}
