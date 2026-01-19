<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\BrandWebsiteIntel;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WebsiteAnalysisService
{
    private const SHOPIFY_INDICATORS = [
        'cdn.shopify.com',
        'myshopify.com',
        'Shopify.theme',
        '/cdn/shop/',
    ];

    private const WOOCOMMERCE_INDICATORS = [
        'woocommerce',
        'wp-content/plugins/woocommerce',
        'wc-ajax',
    ];

    private const PLATFORM_INDICATORS = [
        'shopify' => self::SHOPIFY_INDICATORS,
        'woocommerce' => self::WOOCOMMERCE_INDICATORS,
        'squarespace' => ['squarespace.com', 'sqsp.net'],
        'bigcommerce' => ['bigcommerce.com', 'bcapp.dev'],
        'wix' => ['wix.com', 'wixsite.com', 'parastorage.com'],
        'magento' => ['magento', 'mage/'],
    ];

    private const SOCIAL_PLATFORMS = [
        'twitter' => ['twitter.com', 'x.com'],
        'instagram' => ['instagram.com'],
        'facebook' => ['facebook.com', 'fb.com'],
        'youtube' => ['youtube.com'],
        'tiktok' => ['tiktok.com'],
        'linkedin' => ['linkedin.com'],
    ];

    private const DROPSHIPPER_INDICATORS = [
        'aliexpress',
        'alibaba',
        'dropship',
        'shipped directly',
        'ships from china',
        'processing time 2-4 weeks',
    ];

    /**
     * Analyze a brand's website.
     */
    public function analyzeWebsite(Brand $brand): ?BrandWebsiteIntel
    {
        $homepageUrl = $this->findHomepageUrl($brand);

        if (!$homepageUrl) {
            return null;
        }

        try {
            $html = $this->fetchPage($homepageUrl);

            if (!$html) {
                return null;
            }

            $platform = $this->detectPlatform($html);
            $socialLinks = $this->extractSocialLinks($html);
            $socialStatus = $this->checkSocialLinks($socialLinks);
            $isDropshipper = $this->detectDropshipper($html);
            $hasBrokenLinks = $this->hasBrokenSocialLinks($socialStatus);

            $riskScore = $this->calculateWebsiteRiskScore([
                'platform' => $platform,
                'is_dropshipper' => $isDropshipper,
                'has_broken_social_links' => $hasBrokenLinks,
                'social_links_checked' => $socialStatus,
            ]);

            return BrandWebsiteIntel::updateOrCreate(
                ['brand_id' => $brand->id],
                [
                    'homepage_url' => $homepageUrl,
                    'platform_detected' => $platform,
                    'is_dropshipper' => $isDropshipper,
                    'has_broken_social_links' => $hasBrokenLinks,
                    'social_links_checked' => $socialStatus,
                    'website_risk_score' => $riskScore,
                    'last_scraped_at' => now(),
                ]
            );
        } catch (\Exception $e) {
            Log::warning("Failed to analyze website for brand {$brand->name}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Detect the e-commerce platform from HTML.
     */
    public function detectPlatform(string $html): ?string
    {
        $html = strtolower($html);

        foreach (self::PLATFORM_INDICATORS as $platform => $indicators) {
            foreach ($indicators as $indicator) {
                if (str_contains($html, strtolower($indicator))) {
                    return $platform;
                }
            }
        }

        return null;
    }

    /**
     * Check if social links are valid.
     */
    public function checkSocialLinks(array $links): array
    {
        $results = [];

        foreach ($links as $platform => $url) {
            $results[$platform] = $this->checkLink($url);
        }

        return $results;
    }

    /**
     * Find the homepage URL for a brand from affiliate links.
     */
    protected function findHomepageUrl(Brand $brand): ?string
    {
        $affiliateLink = $brand->affiliateLinks()->first();

        if (!$affiliateLink) {
            return null;
        }

        $domain = $affiliateLink->domain;

        if (str_contains($domain, 'bit.ly') ||
            str_contains($domain, 'linktr.ee') ||
            str_contains($domain, 'geni.us')) {
            return null;
        }

        return "https://{$domain}";
    }

    /**
     * Fetch a page's HTML content.
     */
    protected function fetchPage(string $url): ?string
    {
        try {
            $response = Http::timeout(10)
                ->withUserAgent('Mozilla/5.0 (compatible; ShillDetector/1.0)')
                ->get($url);

            if ($response->successful()) {
                return $response->body();
            }
        } catch (\Exception $e) {
            Log::debug("Failed to fetch {$url}: " . $e->getMessage());
        }

        return null;
    }

    /**
     * Extract social media links from HTML.
     */
    protected function extractSocialLinks(string $html): array
    {
        $links = [];

        preg_match_all('/href=["\']([^"\']+)["\']/', $html, $matches);

        foreach ($matches[1] as $url) {
            foreach (self::SOCIAL_PLATFORMS as $platform => $domains) {
                foreach ($domains as $domain) {
                    if (str_contains(strtolower($url), $domain) && !isset($links[$platform])) {
                        if (str_starts_with($url, 'http')) {
                            $links[$platform] = $url;
                        }
                        break 2;
                    }
                }
            }
        }

        return $links;
    }

    /**
     * Check if a URL is accessible.
     */
    protected function checkLink(string $url): string
    {
        try {
            $response = Http::timeout(5)
                ->withUserAgent('Mozilla/5.0 (compatible; ShillDetector/1.0)')
                ->head($url);

            if ($response->successful()) {
                return 'valid';
            }

            if ($response->status() === 404) {
                return '404';
            }

            return 'error';
        } catch (\Exception $e) {
            return 'error';
        }
    }

    /**
     * Detect if the site appears to be a dropshipper.
     */
    protected function detectDropshipper(string $html): bool
    {
        $html = strtolower($html);

        foreach (self::DROPSHIPPER_INDICATORS as $indicator) {
            if (str_contains($html, $indicator)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if any social links are broken.
     */
    protected function hasBrokenSocialLinks(array $socialStatus): bool
    {
        foreach ($socialStatus as $status) {
            if ($status === '404' || $status === 'error') {
                return true;
            }
        }

        return false;
    }

    /**
     * Calculate website risk score.
     */
    protected function calculateWebsiteRiskScore(array $data): int
    {
        $score = 0;

        if ($data['platform'] === 'shopify') {
            $validSocialCount = collect($data['social_links_checked'])
                ->filter(fn($s) => $s === 'valid')
                ->count();

            if ($validSocialCount === 0) {
                $score += 30;
            }
        }

        if ($data['is_dropshipper']) {
            $score += 30;
        }

        if ($data['has_broken_social_links']) {
            $score += 20;
        }

        $totalLinks = count($data['social_links_checked']);
        if ($totalLinks === 0) {
            $score += 20;
        }

        return min(100, $score);
    }
}
