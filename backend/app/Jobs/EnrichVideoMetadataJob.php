<?php

namespace App\Jobs;

use App\Models\AffiliateLink;
use App\Models\Brand;
use App\Models\Creator;
use App\Models\Sponsorship;
use App\Models\Video;
use App\Models\VideoComment;
use App\Services\IPv6Rotator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

class EnrichVideoMetadataJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1; // We handle retries ourselves with exponential backoff
    public int $timeout = 300;

    public function __construct(
        public string $videoId,
        public bool $fetchComments = true,
        public bool $fetchSubtitles = true,
        public int $backoffLevel = 0,
    ) {}

    public function handle(): void
    {
        // Check if we're in rotation mode (pause scraping during VPS rotation)
        if (Cache::get('scraper:rotating', false)) {
            $this->info("VPS rotation in progress, re-queuing job");
            self::dispatch($this->videoId, $this->fetchComments, $this->fetchSubtitles, $this->backoffLevel)
                ->onQueue(config('scraper.queue_name', 'scraper'))
                ->delay(now()->addMinutes(10));
            return;
        }

        $video = Video::find($this->videoId);

        if (!$video) {
            $this->info("Video {$this->videoId} not found, skipping");
            return;
        }

        if (!$video->needsScraping()) {
            $this->info("Video {$this->videoId} already scraped, skipping");
            return;
        }

        $this->info("Fetching metadata for video: {$this->videoId}");

        // Build the yt-dlp command with IPv6 rotation and anti-detection
        $command = $this->buildCommand();

        $result = Process::timeout(180)->run($command);

        // Handle rate limiting (429)
        if ($this->isRateLimited($result->errorOutput())) {
            $this->handleRateLimit();
            return;
        }

        // Handle video unavailability
        if (!$result->successful()) {
            $status = $this->detectUnavailabilityStatus($result->errorOutput());
            $this->info("Video {$this->videoId} unavailable: {$status}");
            $video->update([
                'status' => $status,
                'scraped_at' => now(),
            ]);
            // Reset 429 counter on successful (non-429) response
            $this->successReset();
            return;
        }

        $metadata = json_decode($result->output(), true);

        if (!$metadata) {
            $this->info("Failed to parse metadata for {$this->videoId}");
            $video->update(['scraped_at' => now(), 'status' => 'unavailable']);
            return;
        }

        // Reset 429 counter on success
        $this->successReset();

        // Find or create creator
        $creator = $this->findOrCreateCreator($metadata);

        // Parse upload date
        $uploadDate = null;
        if (!empty($metadata['upload_date'])) {
            $uploadDate = \DateTime::createFromFormat('Ymd', $metadata['upload_date']);
        }

        // Detect paid promotion flag
        // yt-dlp returns this in various ways depending on version
        $isPaidPromotion = $this->detectPaidPromotion($metadata);

        // Update video with all forensic data
        // Store the ENTIRE raw JSON blob for future re-parsing ("Touch Once, Extract Forever")
        $video->update([
            'title' => $metadata['title'] ?? null,
            'description' => $metadata['description'] ?? null,
            'view_count' => $metadata['view_count'] ?? null,
            'like_count' => $metadata['like_count'] ?? null,
            'duration_seconds' => $metadata['duration'] ?? null,
            'upload_date' => $uploadDate,
            'category' => $metadata['categories'][0] ?? null,
            'tags' => $metadata['tags'] ?? [],
            'is_official_paid_promotion' => $isPaidPromotion,
            'status' => 'available',
            'raw_json' => $metadata, // Store complete yt-dlp output
            'creator_id' => $creator?->id,
            'scraped_at' => now(),
        ]);

        // Update sponsorships with creator_id
        if ($creator) {
            Sponsorship::where('video_id', $this->videoId)
                ->whereNull('creator_id')
                ->update(['creator_id' => $creator->id]);
        }

        // Extract and store affiliate links from description
        $this->extractAffiliateLinks($video, $metadata['description'] ?? '');

        // Store top comments for sentiment analysis
        if ($this->fetchComments && !empty($metadata['comments'])) {
            $this->storeComments($video, $metadata['comments']);
        }

        // Extract transcript segments for sponsorships if subtitles available
        if ($this->fetchSubtitles) {
            $this->extractTranscriptSegments($video, $metadata);
        }

        $this->info("Successfully enriched video: {$this->videoId}");

        // Add jittered sleep between requests for anti-detection
        $this->antiDetectionSleep();
    }

    /**
     * Build the yt-dlp command with IPv6 rotation and anti-detection flags.
     */
    private function buildCommand(): array
    {
        $config = config('scraper');
        $command = [
            'yt-dlp',
            '--print-json',
            '--skip-download',
            '--no-warnings',
        ];

        // IPv6 rotation - the key to unlimited scraping
        $ipv6Rotator = app(IPv6Rotator::class);
        if ($ipv6Rotator->isEnabled()) {
            $randomIp = $ipv6Rotator->getRandomIp();
            if ($randomIp) {
                $command[] = '--source-address';
                $command[] = $randomIp;
                $command[] = '--force-ipv6';
                $this->info("Using IPv6: {$randomIp}");
            }
        }

        // Anti-detection flags
        $command[] = '--sleep-requests';
        $command[] = (string) ($config['sleep_between_requests'] ?? 1.5);

        $command[] = '--user-agent';
        $command[] = $config['user_agent'] ?? 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36';

        // Add comments if requested (adds ~1-2 seconds)
        if ($this->fetchComments) {
            $command[] = '--write-comments';
            $command[] = '--extractor-args';
            $command[] = 'youtube:max_comments=5,all,0,0'; // Top 5 comments only
        }

        $command[] = "https://www.youtube.com/watch?v={$this->videoId}";

        return $command;
    }

    /**
     * Detect if the error indicates rate limiting (429).
     */
    private function isRateLimited(string $errorOutput): bool
    {
        $indicators = [
            '429',
            'too many requests',
            'rate limit',
            'rate-limit',
            'sign in to confirm',
            'confirm you\'re not a bot',
        ];

        $errorLower = strtolower($errorOutput);
        foreach ($indicators as $indicator) {
            if (str_contains($errorLower, $indicator)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Handle rate limiting with exponential backoff.
     */
    private function handleRateLimit(): void
    {
        $config = config('scraper');
        $consecutive429s = Cache::increment('scraper:consecutive_429s');

        Log::warning("Rate limited (429) on video {$this->videoId}", [
            'consecutive_429s' => $consecutive429s,
            'backoff_level' => $this->backoffLevel,
        ]);

        // Check if we've hit the nuclear threshold
        if ($consecutive429s >= ($config['max_consecutive_429s'] ?? 5)) {
            Log::error("Max consecutive 429s reached, triggering VPS rotation");
            RotateVpsJob::dispatch()->onQueue('default'); // Send to main queue, not scraper
            Cache::put('scraper:rotating', true, 600); // Pause scraping for 10 min
            return;
        }

        // Calculate exponential backoff delay
        $initialBackoff = $config['initial_backoff_seconds'] ?? 60;
        $multiplier = $config['backoff_multiplier'] ?? 2;
        $maxBackoff = $config['max_backoff_seconds'] ?? 3600;

        $backoffSeconds = min(
            $initialBackoff * pow($multiplier, $this->backoffLevel),
            $maxBackoff
        );

        // Add jitter (±20%) to prevent thundering herd
        $jitter = $backoffSeconds * (random_int(-20, 20) / 100);
        $backoffSeconds = (int) ($backoffSeconds + $jitter);

        $this->info("Backing off for {$backoffSeconds} seconds (level {$this->backoffLevel})");

        // Re-dispatch with incremented backoff level
        self::dispatch($this->videoId, $this->fetchComments, $this->fetchSubtitles, $this->backoffLevel + 1)
            ->onQueue($config['queue_name'] ?? 'scraper')
            ->delay(now()->addSeconds($backoffSeconds));
    }

    /**
     * Reset the consecutive 429 counter on successful request.
     */
    private function successReset(): void
    {
        Cache::forget('scraper:consecutive_429s');
    }

    /**
     * Add a randomized sleep for anti-detection between jobs.
     */
    private function antiDetectionSleep(): void
    {
        $config = config('scraper');
        $minSleep = $config['min_sleep_interval'] ?? 2;
        $maxSleep = $config['max_sleep_interval'] ?? 10;

        $sleepSeconds = random_int((int) ($minSleep * 1000), (int) ($maxSleep * 1000)) / 1000;
        usleep((int) ($sleepSeconds * 1000000));
    }

    private function findOrCreateCreator(array $metadata): ?Creator
    {
        $channelId = $metadata['channel_id'] ?? null;

        if (!$channelId) {
            return null;
        }

        return Creator::firstOrCreate(
            ['channel_id' => $channelId],
            [
                'name' => $metadata['uploader'] ?? $metadata['channel'] ?? 'Unknown',
                'slug' => Str::slug($metadata['uploader'] ?? $metadata['channel'] ?? $channelId),
            ]
        );
    }

    private function detectUnavailabilityStatus(string $errorOutput): string
    {
        $errorLower = strtolower($errorOutput);

        if (str_contains($errorLower, 'private video')) {
            return 'private';
        }

        if (str_contains($errorLower, 'video unavailable') ||
            str_contains($errorLower, 'removed') ||
            str_contains($errorLower, 'deleted')) {
            return 'deleted';
        }

        return 'unavailable';
    }

    private function detectPaidPromotion(array $metadata): bool
    {
        // yt-dlp exposes this in different ways:
        // 1. Direct flag (newer versions)
        if (!empty($metadata['is_paid_promotion'])) {
            return true;
        }

        // 2. Through availability or special markers
        if (!empty($metadata['paid_promotion'])) {
            return true;
        }

        // 3. Check for "Includes paid promotion" in description (fallback)
        $description = strtolower($metadata['description'] ?? '');
        if (str_contains($description, 'includes paid promotion')) {
            return true;
        }

        return false;
    }

    private function extractAffiliateLinks(Video $video, string $description): void
    {
        if (empty($description)) {
            return;
        }

        // Use the full AffiliateExtractor for PaidFor-spec extraction
        $links = AffiliateLink::extractFromDescription($description);

        // Load brands for matching
        $brands = Brand::whereNotNull('fingerprints')->get();

        foreach ($links as $linkData) {
            // Try to match brand by domain (use resolved domain if available, otherwise original)
            $matchDomain = $linkData['domain'];
            $brandId = null;

            foreach ($brands as $brand) {
                if ($brand->matchesFingerprints($matchDomain)) {
                    $brandId = $brand->id;
                    break;
                }
            }

            AffiliateLink::updateOrCreate(
                [
                    'video_id' => $video->id,
                    'url' => substr($linkData['url'], 0, 2048),
                ],
                [
                    'brand_id' => $brandId,
                    'raw_text' => $linkData['raw_text'],
                    'domain' => $linkData['domain'],
                    'path' => $linkData['path'],
                    'discount_code' => $linkData['discount_code'],
                    'discount_info' => $linkData['discount_info'],
                    'utm_source' => $linkData['utm_source'],
                    'utm_campaign' => $linkData['utm_campaign'],
                    'is_hidden_redirect' => $linkData['is_hidden_redirect'],
                    'link_position_index' => $linkData['link_position_index'],
                ]
            );
        }
    }

    private function storeComments(Video $video, array $comments): void
    {
        // Take top 5 comments sorted by likes
        $topComments = collect($comments)
            ->sortByDesc('like_count')
            ->take(5);

        foreach ($topComments as $comment) {
            $commentId = $comment['id'] ?? null;
            if (!$commentId) {
                continue;
            }

            $text = $comment['text'] ?? '';
            $analysis = VideoComment::analyzeForWarnings($text);

            // Parse published timestamp
            $publishedAt = null;
            if (!empty($comment['timestamp'])) {
                $publishedAt = \DateTime::createFromFormat('U', $comment['timestamp']);
            }

            VideoComment::updateOrCreate(
                ['comment_id' => $commentId],
                [
                    'video_id' => $video->id,
                    'author_name' => $comment['author'] ?? 'Unknown',
                    'author_channel_id' => $comment['author_id'] ?? null,
                    'text' => $text,
                    'like_count' => $comment['like_count'] ?? 0,
                    'reply_count' => $comment['reply_count'] ?? 0,
                    'published_at' => $publishedAt,
                    'contains_scam_warning' => $analysis['contains_scam_warning'],
                    'contains_sponsor_mention' => $analysis['contains_sponsor_mention'],
                ]
            );
        }
    }

    private function extractTranscriptSegments(Video $video, array $metadata): void
    {
        // Get automatic subtitles if available
        $subtitles = $metadata['automatic_captions']['en'] ?? $metadata['subtitles']['en'] ?? null;

        if (!$subtitles) {
            return;
        }

        // Find a VTT or SRT format URL
        $subtitleUrl = null;
        foreach ($subtitles as $sub) {
            if (in_array($sub['ext'] ?? '', ['vtt', 'srv1', 'srv2', 'srv3'])) {
                $subtitleUrl = $sub['url'] ?? null;
                break;
            }
        }

        if (!$subtitleUrl) {
            return;
        }

        // Fetch and parse subtitles
        $subtitleContent = @file_get_contents($subtitleUrl);
        if (!$subtitleContent) {
            return;
        }

        // Store raw subtitles for future re-parsing
        $video->update(['raw_subtitles' => $subtitleContent]);

        $captions = $this->parseSubtitles($subtitleContent);

        // For each sponsorship, extract the transcript segment
        $sponsorships = $video->sponsorships()->get();

        foreach ($sponsorships as $sponsorship) {
            $segment = $this->extractSegmentText(
                $captions,
                (float) $sponsorship->start_time,
                (float) $sponsorship->end_time
            );

            if ($segment) {
                $sponsorship->update(['transcript_segment' => $segment]);
            }
        }
    }

    private function parseSubtitles(string $content): array
    {
        $captions = [];
        $lines = explode("\n", $content);

        $currentStart = null;
        $currentEnd = null;
        $currentText = '';

        foreach ($lines as $line) {
            $line = trim($line);

            // VTT timestamp format: 00:00:00.000 --> 00:00:05.000
            if (preg_match('/(\d{2}:\d{2}:\d{2}[.,]\d{3})\s*-->\s*(\d{2}:\d{2}:\d{2}[.,]\d{3})/', $line, $matches)) {
                // Save previous caption
                if ($currentStart !== null && $currentText) {
                    $captions[] = [
                        'start' => $this->timestampToSeconds($currentStart),
                        'end' => $this->timestampToSeconds($currentEnd),
                        'text' => trim($currentText),
                    ];
                }

                $currentStart = $matches[1];
                $currentEnd = $matches[2];
                $currentText = '';
            } elseif ($currentStart !== null && $line && !str_starts_with($line, 'WEBVTT') && !is_numeric($line)) {
                // Strip HTML tags from caption text
                $cleanLine = strip_tags($line);
                $currentText .= ' ' . $cleanLine;
            }
        }

        // Don't forget last caption
        if ($currentStart !== null && $currentText) {
            $captions[] = [
                'start' => $this->timestampToSeconds($currentStart),
                'end' => $this->timestampToSeconds($currentEnd),
                'text' => trim($currentText),
            ];
        }

        return $captions;
    }

    private function timestampToSeconds(string $timestamp): float
    {
        // Handle both 00:00:00.000 and 00:00:00,000 formats
        $timestamp = str_replace(',', '.', $timestamp);

        if (preg_match('/(\d{2}):(\d{2}):(\d{2})\.(\d{3})/', $timestamp, $matches)) {
            return (int) $matches[1] * 3600 + (int) $matches[2] * 60 + (int) $matches[3] + (int) $matches[4] / 1000;
        }

        return 0;
    }

    private function extractSegmentText(array $captions, float $startTime, float $endTime): ?string
    {
        $segmentText = [];

        foreach ($captions as $caption) {
            // Caption overlaps with sponsorship segment
            if ($caption['end'] >= $startTime && $caption['start'] <= $endTime) {
                $segmentText[] = $caption['text'];
            }
        }

        if (empty($segmentText)) {
            return null;
        }

        return implode(' ', $segmentText);
    }

    private function info(string $message): void
    {
        if (app()->runningInConsole()) {
            echo "[EnrichVideo] {$message}\n";
        }
    }
}
