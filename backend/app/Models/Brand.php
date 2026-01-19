<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Brand extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'shill_score',
        'total_sponsorships',
        'monthly_history',
        'fingerprints',
    ];

    protected $casts = [
        'monthly_history' => 'array',
        'fingerprints' => 'array',
    ];

    public function sponsorships(): HasMany
    {
        return $this->hasMany(Sponsorship::class);
    }

    public function affiliateLinks(): HasMany
    {
        return $this->hasMany(AffiliateLink::class);
    }

    public function stats(): HasOne
    {
        return $this->hasOne(BrandStats::class);
    }

    public function forensics(): HasOne
    {
        return $this->hasOne(BrandForensics::class);
    }

    public function websiteIntel(): HasOne
    {
        return $this->hasOne(BrandWebsiteIntel::class);
    }

    public function matchesFingerprints(string $text): bool
    {
        if (empty($this->fingerprints)) {
            return false;
        }

        $text = strtolower($text);

        foreach ($this->fingerprints as $fingerprint) {
            if (str_contains($text, strtolower($fingerprint))) {
                return true;
            }
        }

        return false;
    }
}
