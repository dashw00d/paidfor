<?php

namespace App\Services;

/**
 * Extracts affiliate links, discount codes, and promotional info from video descriptions.
 *
 * The "Receipt Scanner" for the PaidFor financial ledger.
 * Handles both explicit codes (RYAN20) and hidden redirects (bit.ly/3xY).
 */
class AffiliateExtractor
{
    /**
     * Known URL shorteners and redirect services.
     * These hide the actual destination and are flagged for forensic analysis.
     */
    private const REDIRECT_DOMAINS = [
        'bit.ly',
        'bitly.com',
        'goo.gl',
        't.co',
        'tinyurl.com',
        'ow.ly',
        'is.gd',
        'buff.ly',
        'adf.ly',
        'j.mp',
        'amzn.to',
        'amzn.com',
        'a.co',
        'youtu.be',
        'redd.it',
        'rb.gy',
        'cutt.ly',
        'shorturl.at',
        'tiny.cc',
        // Brand-specific shorteners (often used to hide affiliate tracking)
        'strms.net',      // Common gaming sponsor shortener
        'bfrhlp.com',     // Betterhelp
        'squarespace.com/offer', // Squarespace (path-based)
        'nordvpn.com/special',   // NordVPN special offers
    ];

    /**
     * Extract all affiliate data from a video description.
     *
     * @return array<int, array{
     *   raw_text: string,
     *   url: string,
     *   domain: string,
     *   path: string|null,
     *   discount_code: string|null,
     *   discount_info: string|null,
     *   utm_source: string|null,
     *   utm_campaign: string|null,
     *   is_hidden_redirect: bool,
     *   link_position_index: int
     * }>
     */
    public function extractAll(string $description): array
    {
        $results = [];
        $lines = preg_split('/\r?\n/', $description);
        $linkIndex = 0;

        foreach ($lines as $line) {
            $line = trim($line);
            if (empty($line)) {
                continue;
            }

            $parsed = $this->parseLine($line, $linkIndex);
            if ($parsed) {
                $results[] = $parsed;
                $linkIndex++;
            }
        }

        return $results;
    }

    /**
     * Parse a single line from the description.
     *
     * Catches patterns like:
     * - "Use code RYAN20 for 20% off at nordvpn.com/ryan"
     * - "Get 50% off: https://btrhlp.com/ryan"
     * - "Download for free: https://strms.net/raid_ryan"
     * - "Check out my merch: https://bit.ly/3xYz123"
     */
    public function parseLine(string $line, int $positionIndex = 0): ?array
    {
        // Extract URL first - if no URL, likely not an affiliate line
        $url = $this->extractUrl($line);
        if (!$url) {
            return null;
        }

        $parsed = parse_url($url);
        if (!$parsed || empty($parsed['host'])) {
            return null;
        }

        $domain = strtolower($parsed['host']);
        $domain = preg_replace('/^www\./', '', $domain);
        $path = $parsed['path'] ?? null;

        // Parse query params for UTM tracking
        $queryParams = [];
        if (!empty($parsed['query'])) {
            parse_str($parsed['query'], $queryParams);
        }

        // Extract discount code from text (not URL)
        $discountCode = $this->extractDiscountCode($line);

        // If no code in text, check if the path looks like a creator code
        if (!$discountCode && $path) {
            $discountCode = $this->extractCodeFromPath($path);
        }

        // Extract discount info ("20% off", "$50 off", "3 months free")
        $discountInfo = $this->extractDiscountInfo($line);

        // Check if this is a hidden redirect
        $isHiddenRedirect = $this->isRedirectDomain($domain);

        return [
            'raw_text' => $line,
            'url' => $url,
            'domain' => $domain,
            'path' => $path,
            'discount_code' => $discountCode,
            'discount_info' => $discountInfo,
            'utm_source' => $queryParams['utm_source'] ?? null,
            'utm_campaign' => $queryParams['utm_campaign'] ?? null,
            'is_hidden_redirect' => $isHiddenRedirect,
            'link_position_index' => $positionIndex,
        ];
    }

    /**
     * Extract the first URL from a line of text.
     */
    public function extractUrl(string $text): ?string
    {
        if (preg_match('#https?://[^\s<>"\')\]]+#i', $text, $match)) {
            // Clean up trailing punctuation that got captured
            $url = rtrim($match[0], '.,;:!?)\'">');
            return $url;
        }
        return null;
    }

    /**
     * Extract all URLs from text.
     *
     * @return array<string>
     */
    public function extractAllUrls(string $text): array
    {
        preg_match_all('#https?://[^\s<>"\')\]]+#i', $text, $matches);

        return array_map(function ($url) {
            return rtrim($url, '.,;:!?)\'">');
        }, $matches[0]);
    }

    /**
     * Extract discount code from text.
     *
     * Patterns:
     * - "code RYAN20"
     * - "code: RYAN20"
     * - "coupon SAVE50"
     * - "promo code DISCOUNT"
     * - "use RYAN at checkout"
     */
    public function extractDiscountCode(string $text): ?string
    {
        $patterns = [
            // "code RYAN20", "code: RYAN20", "promo code DISCOUNT"
            '/\b(?:code|coupon|promo|voucher)[:\s]+([A-Z0-9_-]{2,20})\b/i',
            // "use RYAN at checkout", "use code RYAN"
            '/\buse\s+(?:code\s+)?([A-Z0-9_-]{2,20})\s+(?:at|for|to)/i',
            // "with code RYAN", "with RYAN"
            '/\bwith\s+(?:code\s+)?([A-Z0-9_-]{2,20})\b/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $match)) {
                $code = strtoupper($match[1]);
                // Filter out common false positives
                if (!$this->isFalsePositiveCode($code)) {
                    return $code;
                }
            }
        }

        return null;
    }

    /**
     * Extract discount/offer info from text.
     *
     * Patterns:
     * - "20% off"
     * - "$50 off"
     * - "3 months free"
     * - "free trial"
     * - "50% discount"
     */
    public function extractDiscountInfo(string $text): ?string
    {
        $patterns = [
            // Percentage: "20% off", "50% discount"
            '/(\d+%\s*(?:off|discount))/i',
            // Dollar amount: "$50 off", "$20 discount"
            '/(\$\d+(?:\.\d{2})?\s*(?:off|discount))/i',
            // Time-based: "3 months free", "30 days free", "1 year free"
            '/(\d+\s*(?:months?|days?|years?|weeks?)\s*free)/i',
            // Free trial
            '/(free\s*trial)/i',
            // Double offer: "double your first deposit"
            '/(double\s+(?:your\s+)?(?:first\s+)?(?:order|deposit|purchase))/i',
            // BOGO: "buy one get one"
            '/(buy\s+one\s+get\s+one(?:\s+free)?)/i',
            // Free shipping
            '/(free\s+shipping)/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $match)) {
                return trim($match[1]);
            }
        }

        return null;
    }

    /**
     * Check if a domain is a known URL shortener/redirect service.
     */
    public function isRedirectDomain(string $domain): bool
    {
        $domain = strtolower($domain);
        $domain = preg_replace('/^www\./', '', $domain);

        foreach (self::REDIRECT_DOMAINS as $redirectDomain) {
            // Exact match or subdomain match
            if ($domain === $redirectDomain || str_ends_with($domain, '.' . $redirectDomain)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Extract potential creator code from URL path.
     *
     * Patterns:
     * - /ryan -> RYAN
     * - /offer/ryan -> RYAN
     * - /raid_linus -> LINUS (for Raid Shadow Legends style)
     */
    public function extractCodeFromPath(string $path): ?string
    {
        // Clean up path
        $path = trim($path, '/');

        if (empty($path)) {
            return null;
        }

        // Split by slashes and get the last segment
        $segments = explode('/', $path);
        $lastSegment = end($segments);

        // Check if it looks like a creator code (alphanumeric, 2-20 chars)
        if (preg_match('/^[a-zA-Z0-9_-]{2,20}$/', $lastSegment)) {
            $code = strtoupper($lastSegment);

            // Filter out common non-codes
            if (!$this->isFalsePositiveCode($code)) {
                return $code;
            }
        }

        // Check for patterns like "raid_linus" or "offer_ryan"
        if (preg_match('/(?:raid|offer|promo|code)[_-]([a-zA-Z0-9]+)/i', $lastSegment, $match)) {
            return strtoupper($match[1]);
        }

        return null;
    }

    /**
     * Check if extracted code is likely a false positive.
     */
    private function isFalsePositiveCode(string $code): bool
    {
        $falsePositives = [
            // Common URL segments
            'OFFER', 'OFFERS', 'PROMO', 'PROMOS', 'DEAL', 'DEALS',
            'DISCOUNT', 'DISCOUNTS', 'SALE', 'SALES', 'SHOP', 'STORE',
            'BUY', 'GET', 'FREE', 'TRIAL', 'SIGNUP', 'REGISTER',
            'LOGIN', 'ACCOUNT', 'CHECKOUT', 'CART', 'ORDER', 'ORDERS',
            'PRODUCT', 'PRODUCTS', 'ITEM', 'ITEMS', 'CATEGORY',
            'HOME', 'ABOUT', 'CONTACT', 'HELP', 'FAQ', 'SUPPORT',
            'BLOG', 'NEWS', 'PRESS', 'MEDIA', 'VIDEO', 'VIDEOS',
            'DOWNLOAD', 'DOWNLOADS', 'APP', 'APPS', 'MOBILE',
            'TERMS', 'PRIVACY', 'POLICY', 'LEGAL', 'TOS',
            // Common words that aren't codes
            'THE', 'AND', 'FOR', 'YOU', 'YOUR', 'WITH', 'THIS', 'THAT',
            'FROM', 'HAVE', 'MORE', 'LINK', 'LINKS', 'CLICK', 'HERE',
            // Tech terms
            'HTTP', 'HTTPS', 'WWW', 'COM', 'NET', 'ORG', 'HTML', 'PHP',
            'API', 'RSS', 'XML', 'JSON', 'CSS', 'JS',
            // Single characters or too short
            'A', 'I', 'AN', 'AT', 'BY', 'IF', 'IN', 'IS', 'IT', 'MY',
            'NO', 'OF', 'ON', 'OR', 'SO', 'TO', 'UP', 'US', 'WE',
        ];

        return in_array($code, $falsePositives, true);
    }

    /**
     * Get known redirect domains list.
     *
     * @return array<string>
     */
    public function getRedirectDomains(): array
    {
        return self::REDIRECT_DOMAINS;
    }
}
