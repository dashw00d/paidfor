<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApiUsageLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'api_client_id',
        'endpoint',
        'resource_type',
        'resource_slug',
        'response_code',
        'response_time_ms',
        'cost',
        'created_at',
    ];

    protected $casts = [
        'cost' => 'decimal:4',
        'created_at' => 'datetime',
    ];

    public function apiClient(): BelongsTo
    {
        return $this->belongsTo(ApiClient::class);
    }

    /**
     * Log an API request.
     */
    public static function logRequest(
        int $apiClientId,
        string $endpoint,
        string $resourceType,
        ?string $resourceSlug,
        int $responseCode,
        int $responseTimeMs,
        float $cost = 0
    ): self {
        return self::create([
            'api_client_id' => $apiClientId,
            'endpoint' => $endpoint,
            'resource_type' => $resourceType,
            'resource_slug' => $resourceSlug,
            'response_code' => $responseCode,
            'response_time_ms' => $responseTimeMs,
            'cost' => $cost,
            'created_at' => now(),
        ]);
    }
}
