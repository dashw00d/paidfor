<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BrandWebsiteIntel extends Model
{
    protected $table = 'brand_website_intel';

    protected $fillable = [
        'brand_id',
        'homepage_url',
        'platform_detected',
        'is_dropshipper',
        'has_broken_social_links',
        'social_links_checked',
        'website_risk_score',
        'last_scraped_at',
    ];

    protected $casts = [
        'is_dropshipper' => 'boolean',
        'has_broken_social_links' => 'boolean',
        'social_links_checked' => 'array',
        'website_risk_score' => 'integer',
        'last_scraped_at' => 'datetime',
    ];

    /**
     * The brand this intel belongs to.
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * Check if website intel is stale (older than 7 days).
     */
    public function isStale(): bool
    {
        if (!$this->last_scraped_at) {
            return true;
        }

        return $this->last_scraped_at->diffInDays(now()) > 7;
    }

    /**
     * Get risk level as string.
     */
    public function riskLevel(): string
    {
        if ($this->website_risk_score >= 70) {
            return 'high';
        }

        if ($this->website_risk_score >= 40) {
            return 'medium';
        }

        return 'low';
    }

    /**
     * Count broken social links.
     */
    public function brokenLinkCount(): int
    {
        if (!$this->social_links_checked) {
            return 0;
        }

        return collect($this->social_links_checked)
            ->filter(fn($status) => $status === '404' || $status === 'error')
            ->count();
    }
}
