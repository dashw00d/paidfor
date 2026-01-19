<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VideoComment extends Model
{
    protected $fillable = [
        'video_id',
        'comment_id',
        'author_name',
        'author_channel_id',
        'text',
        'like_count',
        'reply_count',
        'published_at',
        'contains_scam_warning',
        'contains_sponsor_mention',
    ];

    protected $casts = [
        'like_count' => 'integer',
        'reply_count' => 'integer',
        'published_at' => 'datetime',
        'contains_scam_warning' => 'boolean',
        'contains_sponsor_mention' => 'boolean',
    ];

    public function video(): BelongsTo
    {
        return $this->belongsTo(Video::class);
    }

    /**
     * Analyze comment text for scam/warning signals.
     */
    public static function analyzeForWarnings(string $text): array
    {
        $textLower = strtolower($text);

        // Scam warning patterns
        $scamPatterns = [
            'scam',
            'don\'t buy',
            'dont buy',
            'do not buy',
            'waste of money',
            'rip off',
            'ripoff',
            'fraud',
            'fake',
            'misleading',
            'false advertising',
            'doesn\'t work',
            'does not work',
            'snake oil',
        ];

        // Sponsor mention patterns
        $sponsorPatterns = [
            'sponsor',
            'sponsored',
            'advertisement',
            'ad read',
            'paid promotion',
            'affiliate',
            'promo code',
            'discount code',
        ];

        $containsScamWarning = false;
        $containsSponsorMention = false;

        foreach ($scamPatterns as $pattern) {
            if (str_contains($textLower, $pattern)) {
                $containsScamWarning = true;
                break;
            }
        }

        foreach ($sponsorPatterns as $pattern) {
            if (str_contains($textLower, $pattern)) {
                $containsSponsorMention = true;
                break;
            }
        }

        return [
            'contains_scam_warning' => $containsScamWarning,
            'contains_sponsor_mention' => $containsSponsorMention,
        ];
    }
}
