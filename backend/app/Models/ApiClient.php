<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ApiClient extends Model
{
    protected $fillable = [
        'name',
        'email',
        'api_key',
        'api_secret',
        'tier',
        'balance',
        'price_per_lookup',
        'rate_limit_per_minute',
        'monthly_quota',
        'monthly_usage',
        'allowed_endpoints',
        'is_active',
        'last_used_at',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
        'price_per_lookup' => 'decimal:4',
        'allowed_endpoints' => 'array',
        'is_active' => 'boolean',
        'last_used_at' => 'datetime',
    ];

    protected $hidden = [
        'api_secret',
    ];

    public function usageLogs(): HasMany
    {
        return $this->hasMany(ApiUsageLog::class);
    }

    /**
     * Generate a new API key.
     */
    public static function generateApiKey(): string
    {
        return 'sk_live_' . Str::random(48);
    }

    /**
     * Generate a new API secret.
     */
    public static function generateApiSecret(): string
    {
        return Str::random(64);
    }

    /**
     * Check if the client has access to a specific endpoint.
     */
    public function hasEndpointAccess(string $endpoint): bool
    {
        // Enterprise tier has access to all endpoints
        if ($this->tier === 'enterprise') {
            return true;
        }

        // If no allowed_endpoints set, allow all
        if (empty($this->allowed_endpoints)) {
            return true;
        }

        return in_array($endpoint, $this->allowed_endpoints);
    }

    /**
     * Check if the client can make another request (within quota).
     */
    public function canMakeRequest(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        // Check monthly quota
        if ($this->monthly_usage >= $this->monthly_quota) {
            return false;
        }

        return true;
    }

    /**
     * Check if client has sufficient balance for a lookup.
     */
    public function hasSufficientBalance(): bool
    {
        // Free tier doesn't require balance
        if ($this->tier === 'free') {
            return true;
        }

        return $this->balance >= $this->price_per_lookup;
    }

    /**
     * Record a usage and deduct from balance.
     */
    public function recordUsage(float $cost = null): void
    {
        $cost = $cost ?? $this->price_per_lookup;

        $this->increment('monthly_usage');
        $this->update([
            'balance' => max(0, $this->balance - $cost),
            'last_used_at' => now(),
        ]);
    }

    /**
     * Get tier limits.
     */
    public static function getTierLimits(string $tier): array
    {
        return match ($tier) {
            'free' => [
                'rate_limit_per_minute' => 10,
                'monthly_quota' => 100,
                'price_per_lookup' => 0,
            ],
            'starter' => [
                'rate_limit_per_minute' => 60,
                'monthly_quota' => 1000,
                'price_per_lookup' => 0.05,
            ],
            'pro' => [
                'rate_limit_per_minute' => 300,
                'monthly_quota' => 10000,
                'price_per_lookup' => 0.03,
            ],
            'enterprise' => [
                'rate_limit_per_minute' => 1000,
                'monthly_quota' => 100000,
                'price_per_lookup' => 0.01,
            ],
            default => [
                'rate_limit_per_minute' => 10,
                'monthly_quota' => 100,
                'price_per_lookup' => 0.10,
            ],
        };
    }

    /**
     * Reset monthly usage (for scheduled job).
     */
    public function resetMonthlyUsage(): void
    {
        $this->update(['monthly_usage' => 0]);
    }
}
