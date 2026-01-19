<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Video extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'title',
        'description',
        'view_count',
        'like_count',
        'duration_seconds',
        'upload_date',
        'category',
        'tags',
        'is_official_paid_promotion',
        'status',
        'raw_json',
        'raw_subtitles',
        'scraped_at',
        'creator_id',
    ];

    protected $casts = [
        'upload_date' => 'date',
        'scraped_at' => 'datetime',
        'tags' => 'array',
        'raw_json' => 'array',
        'is_official_paid_promotion' => 'boolean',
        'view_count' => 'integer',
        'like_count' => 'integer',
        'duration_seconds' => 'integer',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Creator::class);
    }

    public function sponsorships(): HasMany
    {
        return $this->hasMany(Sponsorship::class);
    }

    public function affiliateLinks(): HasMany
    {
        return $this->hasMany(AffiliateLink::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(VideoComment::class);
    }

    public function needsScraping(): bool
    {
        return is_null($this->scraped_at);
    }

    public function isAvailable(): bool
    {
        return $this->status === 'available';
    }

    public function hasUndisclosedSponsorship(): bool
    {
        return !$this->is_official_paid_promotion && $this->sponsorships()->exists();
    }
}
