<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Creator extends Model
{
    protected $fillable = [
        'channel_id',
        'name',
        'slug',
    ];

    protected static function booted(): void
    {
        static::creating(function (Creator $creator) {
            if (empty($creator->slug)) {
                $creator->slug = Str::slug($creator->name);
            }
        });
    }

    public function videos(): HasMany
    {
        return $this->hasMany(Video::class);
    }

    public function sponsorships(): HasMany
    {
        return $this->hasMany(Sponsorship::class);
    }

    public function stats(): HasOne
    {
        return $this->hasOne(CreatorStats::class);
    }
}
