<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScraperHealth extends Model
{
    public $timestamps = false;

    protected $table = 'scraper_health';

    protected $fillable = [
        'check_type',
        'is_healthy',
        'status_message',
        'metadata',
        'checked_at',
    ];

    protected $casts = [
        'is_healthy' => 'boolean',
        'metadata' => 'array',
        'checked_at' => 'datetime',
    ];

    /**
     * Record a health check result.
     */
    public static function recordCheck(
        string $checkType,
        bool $isHealthy,
        ?string $statusMessage = null,
        ?array $metadata = null
    ): self {
        return self::create([
            'check_type' => $checkType,
            'is_healthy' => $isHealthy,
            'status_message' => $statusMessage,
            'metadata' => $metadata,
            'checked_at' => now(),
        ]);
    }

    /**
     * Get the latest health check for a given type.
     */
    public static function getLatest(string $checkType): ?self
    {
        return self::where('check_type', $checkType)
            ->orderBy('checked_at', 'desc')
            ->first();
    }

    /**
     * Check if the scraper is currently healthy.
     */
    public static function isHealthy(string $checkType = 'canary'): bool
    {
        $latest = self::getLatest($checkType);

        if (!$latest) {
            return true; // No checks yet, assume healthy
        }

        // Check if the latest check is recent (within 2 hours)
        if ($latest->checked_at->diffInHours(now()) > 2) {
            return false; // Stale check
        }

        return $latest->is_healthy;
    }

    /**
     * Get the count of consecutive failures.
     */
    public static function getConsecutiveFailures(string $checkType): int
    {
        $checks = self::where('check_type', $checkType)
            ->orderBy('checked_at', 'desc')
            ->limit(10)
            ->get();

        $failures = 0;
        foreach ($checks as $check) {
            if ($check->is_healthy) {
                break;
            }
            $failures++;
        }

        return $failures;
    }

    /**
     * Get the current yt-dlp version from metadata.
     */
    public static function getYtDlpVersion(): ?string
    {
        $latest = self::getLatest('yt-dlp-version');

        return $latest?->metadata['version'] ?? null;
    }
}
