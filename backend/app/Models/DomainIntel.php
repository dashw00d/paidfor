<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DomainIntel extends Model
{
    protected $table = 'domain_intel';

    protected $fillable = [
        'domain',
        'registrar',
        'creation_date',
        'domain_age_days',
        'is_privacy_protected',
        'is_new_domain',
        'hosting_provider',
        'server_country',
        'is_offshore_hosted',
        'domain_risk_score',
        'risk_flags',
        'whois_fetched_at',
    ];

    protected $casts = [
        'creation_date' => 'date',
        'is_privacy_protected' => 'boolean',
        'is_new_domain' => 'boolean',
        'is_offshore_hosted' => 'boolean',
        'domain_risk_score' => 'integer',
        'risk_flags' => 'array',
        'whois_fetched_at' => 'datetime',
    ];

    /**
     * Affiliate links using this domain.
     */
    public function affiliateLinks(): HasMany
    {
        return $this->hasMany(AffiliateLink::class, 'domain', 'domain');
    }

    /**
     * Check if domain intel data is stale (older than 30 days).
     */
    public function isStale(): bool
    {
        if (!$this->whois_fetched_at) {
            return true;
        }

        return $this->whois_fetched_at->diffInDays(now()) > 30;
    }

    /**
     * Get formatted domain age.
     */
    public function formattedAge(): string
    {
        if (!$this->domain_age_days) {
            return 'Unknown';
        }

        if ($this->domain_age_days < 30) {
            return $this->domain_age_days . ' days';
        }

        if ($this->domain_age_days < 365) {
            return round($this->domain_age_days / 30) . ' months';
        }

        return round($this->domain_age_days / 365, 1) . ' years';
    }

    /**
     * Get risk level as string.
     */
    public function riskLevel(): string
    {
        if ($this->domain_risk_score >= 70) {
            return 'high';
        }

        if ($this->domain_risk_score >= 40) {
            return 'medium';
        }

        return 'low';
    }
}
