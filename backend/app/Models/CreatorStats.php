<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreatorStats extends Model
{
    protected $fillable = [
        'creator_id',
        'total_sponsorships',
        'total_videos',
        'unique_brands',
        'sellout_score',
        'sponsor_saturation',
        'total_views',
        'total_exposure_seconds',
        'estimated_earnings',
        'avg_script_similarity',
        'forensic_rating',
        'undisclosed_count',
        'disclosure_rate',
        'scam_brand_count',
        'deleted_video_count',
        'top_sponsors',
        'category_breakdown',
        'monthly_trend',
        'calculated_at',
    ];

    protected $casts = [
        'top_sponsors' => 'array',
        'category_breakdown' => 'array',
        'monthly_trend' => 'array',
        'sellout_score' => 'decimal:2',
        'sponsor_saturation' => 'decimal:2',
        'estimated_earnings' => 'decimal:2',
        'disclosure_rate' => 'decimal:2',
        'calculated_at' => 'datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Creator::class);
    }

    /**
     * Format earnings as human-readable currency.
     */
    public function formattedEarnings(): string
    {
        $earnings = $this->estimated_earnings;

        if ($earnings >= 1_000_000) {
            return '$' . round($earnings / 1_000_000, 1) . 'M';
        }

        if ($earnings >= 1_000) {
            return '$' . round($earnings / 1_000, 1) . 'K';
        }

        return '$' . number_format($earnings, 2);
    }

    /**
     * Format exposure as human-readable string.
     */
    public function formattedExposure(): string
    {
        $seconds = $this->total_exposure_seconds;

        if ($seconds >= 1_000_000_000) {
            return round($seconds / 1_000_000_000, 1) . 'B seconds';
        }

        if ($seconds >= 1_000_000) {
            return round($seconds / 1_000_000, 1) . 'M seconds';
        }

        if ($seconds >= 1_000) {
            return round($seconds / 1_000, 1) . 'K seconds';
        }

        return $seconds . ' seconds';
    }

    /**
     * Format views as human-readable string.
     */
    public function formattedViews(): string
    {
        $views = $this->total_views;

        if ($views >= 1_000_000_000) {
            return round($views / 1_000_000_000, 1) . 'B';
        }

        if ($views >= 1_000_000) {
            return round($views / 1_000_000, 1) . 'M';
        }

        if ($views >= 1_000) {
            return round($views / 1_000, 1) . 'K';
        }

        return (string) $views;
    }

    /**
     * Get the sellout level based on score.
     */
    public function selloutLevel(): string
    {
        if ($this->sellout_score >= 50) {
            return 'high';
        }

        if ($this->sellout_score >= 20) {
            return 'medium';
        }

        return 'low';
    }

    /**
     * Get the forensic authenticity level based on rating.
     */
    public function authenticityLevel(): string
    {
        if ($this->forensic_rating >= 70) {
            return 'authentic';
        }

        if ($this->forensic_rating >= 40) {
            return 'mixed';
        }

        return 'scripted';
    }

    /**
     * Get compliance level based on disclosure rate.
     */
    public function complianceLevel(): string
    {
        if ($this->disclosure_rate >= 90) {
            return 'excellent';
        }

        if ($this->disclosure_rate >= 70) {
            return 'good';
        }

        if ($this->disclosure_rate >= 50) {
            return 'fair';
        }

        return 'poor';
    }
}
