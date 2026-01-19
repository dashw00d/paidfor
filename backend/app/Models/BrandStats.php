<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BrandStats extends Model
{
    protected $fillable = [
        'brand_id',
        'total_sponsorships',
        'total_videos',
        'total_creators',
        'total_views',
        'total_exposure_seconds',
        'avg_segment_duration',
        'estimated_spend',
        'estimated_cpm',
        'avg_script_similarity',
        'high_similarity_count',
        'low_similarity_count',
        'undisclosed_count',
        'undisclosed_ratio',
        'scam_warning_count',
        'category_breakdown',
        'monthly_trend',
        'deleted_video_count',
        'calculated_at',
    ];

    protected $casts = [
        'category_breakdown' => 'array',
        'monthly_trend' => 'array',
        'estimated_spend' => 'decimal:2',
        'estimated_cpm' => 'decimal:2',
        'undisclosed_ratio' => 'decimal:2',
        'calculated_at' => 'datetime',
    ];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * Format exposure as human-readable string.
     * e.g., "1.2B seconds" or "45M seconds"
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
     * Format spend as human-readable currency.
     */
    public function formattedSpend(): string
    {
        $spend = $this->estimated_spend;

        if ($spend >= 1_000_000) {
            return '$' . round($spend / 1_000_000, 1) . 'M';
        }

        if ($spend >= 1_000) {
            return '$' . round($spend / 1_000, 1) . 'K';
        }

        return '$' . number_format($spend, 2);
    }
}
