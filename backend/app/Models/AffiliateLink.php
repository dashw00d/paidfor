<?php

namespace App\Models;

use App\Services\AffiliateExtractor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AffiliateLink extends Model
{
    protected $fillable = [
        'video_id',
        'brand_id',
        'raw_text',
        'url',
        'domain',
        'path',
        'discount_code',
        'discount_info',
        'utm_source',
        'utm_campaign',
        'is_hidden_redirect',
        'resolved_domain',
        'link_position_index',
    ];

    protected $casts = [
        'is_hidden_redirect' => 'boolean',
        'link_position_index' => 'integer',
    ];

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * Extract affiliate links from video description text.
     *
     * @return array<array{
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
    public static function extractFromDescription(string $description): array
    {
        $extractor = new AffiliateExtractor();
        return $extractor->extractAll($description);
    }

    /**
     * Extract discount codes from description text.
     *
     * @return array<string>
     */
    public static function extractDiscountCodes(string $description): array
    {
        $extractor = new AffiliateExtractor();
        $codes = [];

        $lines = preg_split('/\r?\n/', $description);
        foreach ($lines as $line) {
            $code = $extractor->extractDiscountCode($line);
            if ($code) {
                $codes[] = $code;
            }
        }

        return array_unique($codes);
    }

    /**
     * Check if this link is a high-priority placement (first 3 links).
     */
    public function isHighPriority(): bool
    {
        return $this->link_position_index < 3;
    }

    /**
     * Check if this link needs redirect resolution.
     */
    public function needsResolution(): bool
    {
        return $this->is_hidden_redirect && empty($this->resolved_domain);
    }

    /**
     * Get the effective domain (resolved if available, otherwise original).
     */
    public function getEffectiveDomain(): string
    {
        return $this->resolved_domain ?? $this->domain;
    }

    /**
     * Format discount info for display.
     */
    public function formattedDiscount(): ?string
    {
        if ($this->discount_code && $this->discount_info) {
            return "{$this->discount_code}: {$this->discount_info}";
        }
        return $this->discount_info ?? $this->discount_code;
    }
}
