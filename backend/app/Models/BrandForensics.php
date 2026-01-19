<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BrandForensics extends Model
{
    protected $table = 'brand_forensics';

    protected $fillable = [
        'brand_id',
        // Network Analysis
        'ecosystem_risk_score',
        'risky_cosponsor_count',
        'risky_cosponsor_brands',
        'total_cosponsor_count',
        // Discount Forensics
        'avg_discount_percentage',
        'max_discount_percentage',
        'discount_aggressiveness_score',
        'fomo_keyword_count',
        'fomo_keywords_found',
        // Aggregated Domain Risk
        'avg_domain_risk_score',
        'high_risk_domain_count',
        // Overall
        'dossier_completeness',
        'overall_forensic_risk',
        'calculated_at',
    ];

    protected $casts = [
        'ecosystem_risk_score' => 'integer',
        'risky_cosponsor_count' => 'integer',
        'risky_cosponsor_brands' => 'array',
        'total_cosponsor_count' => 'integer',
        'avg_discount_percentage' => 'decimal:2',
        'max_discount_percentage' => 'decimal:2',
        'discount_aggressiveness_score' => 'integer',
        'fomo_keyword_count' => 'integer',
        'fomo_keywords_found' => 'array',
        'avg_domain_risk_score' => 'integer',
        'high_risk_domain_count' => 'integer',
        'dossier_completeness' => 'integer',
        'overall_forensic_risk' => 'integer',
        'calculated_at' => 'datetime',
    ];

    /**
     * The brand this forensics data belongs to.
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * Check if forensics data is stale (older than 1 day).
     */
    public function isStale(): bool
    {
        if (!$this->calculated_at) {
            return true;
        }

        return $this->calculated_at->diffInDays(now()) > 1;
    }

    /**
     * Get overall risk level as string.
     */
    public function riskLevel(): string
    {
        if ($this->overall_forensic_risk >= 70) {
            return 'high';
        }

        if ($this->overall_forensic_risk >= 40) {
            return 'medium';
        }

        return 'low';
    }

    /**
     * Get ecosystem risk level as string.
     */
    public function ecosystemRiskLevel(): string
    {
        if ($this->ecosystem_risk_score >= 70) {
            return 'high';
        }

        if ($this->ecosystem_risk_score >= 40) {
            return 'medium';
        }

        return 'low';
    }

    /**
     * Get discount aggressiveness level as string.
     */
    public function discountAggressivenessLevel(): string
    {
        if ($this->discount_aggressiveness_score >= 70) {
            return 'high';
        }

        if ($this->discount_aggressiveness_score >= 40) {
            return 'medium';
        }

        return 'low';
    }

    /**
     * Determine if data is sufficient for display.
     */
    public function hasEnoughData(): bool
    {
        return $this->dossier_completeness >= 30;
    }
}
