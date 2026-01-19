<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sponsorship extends Model
{
    protected $fillable = [
        'uuid',
        'video_id',
        'start_time',
        'end_time',
        'votes',
        'sb_category',
        'transcript_segment',
        'script_similarity_score',
        'brand_id',
        'creator_id',
    ];

    protected $casts = [
        'start_time' => 'decimal:3',
        'end_time' => 'decimal:3',
        'votes' => 'integer',
        'script_similarity_score' => 'integer',
    ];

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Creator::class);
    }

    public function duration(): float
    {
        return (float) $this->end_time - (float) $this->start_time;
    }

    public function isUndisclosed(): bool
    {
        return $this->video && !$this->video->is_official_paid_promotion;
    }
}
