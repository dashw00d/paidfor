<?php

namespace App\Jobs;

use App\Models\Brand;
use App\Models\Sponsorship;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Collection;

class AnalyzeTranscriptsJob implements ShouldQueue
{
    use Queueable;

    private const REFERENCE_SET_SIZE = 50;
    private const HIGH_SIMILARITY_THRESHOLD = 80;
    private const LOW_SIMILARITY_THRESHOLD = 30;

    public function __construct(
        public ?int $brandId = null,
    ) {}

    public function handle(): void
    {
        if ($this->brandId) {
            $this->analyzeForBrand($this->brandId);
        } else {
            // Analyze all brands with sponsorships
            Brand::whereHas('sponsorships', fn($q) => $q->whereNotNull('transcript_segment'))
                ->each(fn($brand) => $this->analyzeForBrand($brand->id));
        }
    }

    private function analyzeForBrand(int $brandId): void
    {
        $brand = Brand::find($brandId);
        if (!$brand) {
            return;
        }

        $this->info("Analyzing transcripts for brand: {$brand->name}");

        // Get all sponsorships with transcripts for this brand
        $sponsorships = Sponsorship::where('brand_id', $brandId)
            ->whereNotNull('transcript_segment')
            ->where('transcript_segment', '!=', '')
            ->get();

        if ($sponsorships->isEmpty()) {
            $this->info("No transcripts found for {$brand->name}");
            return;
        }

        $this->info("Found {$sponsorships->count()} sponsorships with transcripts");

        // Build reference set from the first N transcripts
        // These become our "typical ad read" examples
        $referenceSet = $sponsorships
            ->take(self::REFERENCE_SET_SIZE)
            ->pluck('transcript_segment')
            ->map(fn($t) => $this->normalizeText($t))
            ->filter()
            ->values();

        if ($referenceSet->isEmpty()) {
            $this->info("Could not build reference set for {$brand->name}");
            return;
        }

        $this->info("Built reference set of {$referenceSet->count()} transcripts");

        // Calculate similarity for each sponsorship
        $analyzed = 0;
        foreach ($sponsorships as $sponsorship) {
            $text = $this->normalizeText($sponsorship->transcript_segment);

            if (empty($text)) {
                continue;
            }

            // Calculate similarity against reference set
            $similarity = $this->calculateSimilarity($text, $referenceSet);

            $sponsorship->update(['script_similarity_score' => $similarity]);
            $analyzed++;

            if ($analyzed % 100 === 0) {
                $this->info("Analyzed {$analyzed} transcripts...");
            }
        }

        $this->info("Completed analysis for {$brand->name}: {$analyzed} transcripts scored");
    }

    /**
     * Calculate similarity score (0-100) against reference set.
     * Higher = more similar to typical ad reads (more "scripted")
     * Lower = more unique/authentic
     */
    private function calculateSimilarity(string $text, Collection $referenceSet): int
    {
        if ($referenceSet->isEmpty()) {
            return 0;
        }

        // Calculate average similarity to reference set
        $totalSimilarity = 0;
        $comparisons = 0;

        foreach ($referenceSet as $reference) {
            // Skip self-comparison
            if ($reference === $text) {
                continue;
            }

            $similarity = $this->textSimilarity($text, $reference);
            $totalSimilarity += $similarity;
            $comparisons++;
        }

        if ($comparisons === 0) {
            return 0;
        }

        return (int) round($totalSimilarity / $comparisons);
    }

    /**
     * Calculate text similarity percentage using multiple methods.
     */
    private function textSimilarity(string $text1, string $text2): float
    {
        // Method 1: Levenshtein distance (for short texts)
        if (strlen($text1) < 255 && strlen($text2) < 255) {
            $maxLen = max(strlen($text1), strlen($text2));
            if ($maxLen === 0) {
                return 100;
            }
            $levenshtein = levenshtein($text1, $text2);
            $levenshteinSimilarity = (1 - ($levenshtein / $maxLen)) * 100;
        } else {
            // For longer texts, use similar_text
            similar_text($text1, $text2, $percent);
            $levenshteinSimilarity = $percent;
        }

        // Method 2: Word-level Jaccard similarity
        $words1 = array_filter(explode(' ', $text1));
        $words2 = array_filter(explode(' ', $text2));

        $intersection = count(array_intersect($words1, $words2));
        $union = count(array_unique(array_merge($words1, $words2)));

        $jaccardSimilarity = $union > 0 ? ($intersection / $union) * 100 : 0;

        // Method 3: N-gram similarity (bigrams)
        $bigrams1 = $this->getBigrams($text1);
        $bigrams2 = $this->getBigrams($text2);

        $bigramIntersection = count(array_intersect($bigrams1, $bigrams2));
        $bigramUnion = count(array_unique(array_merge($bigrams1, $bigrams2)));

        $bigramSimilarity = $bigramUnion > 0 ? ($bigramIntersection / $bigramUnion) * 100 : 0;

        // Weighted average (bigrams are most reliable for ad-read detection)
        return ($levenshteinSimilarity * 0.2) + ($jaccardSimilarity * 0.3) + ($bigramSimilarity * 0.5);
    }

    /**
     * Extract word bigrams from text.
     */
    private function getBigrams(string $text): array
    {
        $words = array_filter(explode(' ', $text));
        $bigrams = [];

        for ($i = 0; $i < count($words) - 1; $i++) {
            $bigrams[] = $words[$i] . ' ' . $words[$i + 1];
        }

        return $bigrams;
    }

    /**
     * Normalize text for comparison.
     */
    private function normalizeText(string $text): string
    {
        // Convert to lowercase
        $text = strtolower($text);

        // Remove URLs
        $text = preg_replace('#https?://[^\s]+#', '', $text);

        // Remove special characters, keep only letters, numbers, spaces
        $text = preg_replace('/[^a-z0-9\s]/', '', $text);

        // Collapse multiple spaces
        $text = preg_replace('/\s+/', ' ', $text);

        return trim($text);
    }

    private function info(string $message): void
    {
        if (app()->runningInConsole()) {
            echo "[AnalyzeTranscripts] {$message}\n";
        }
    }
}
