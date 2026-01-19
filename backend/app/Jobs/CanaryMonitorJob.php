<?php

namespace App\Jobs;

use App\Models\ScraperHealth;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

class CanaryMonitorJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;
    public int $timeout = 120;

    /**
     * The canary video to test (Rick Astley - Never Gonna Give You Up).
     * This video is stable and unlikely to be deleted.
     */
    private const CANARY_VIDEO_ID = 'dQw4w9WgXcQ';

    /**
     * Number of consecutive failures before marking scraper unhealthy.
     */
    private const FAILURE_THRESHOLD = 3;

    public function handle(): void
    {
        $this->info('Running canary check on video: ' . self::CANARY_VIDEO_ID);

        $result = $this->testVideoScrape(self::CANARY_VIDEO_ID);

        if ($result['success']) {
            $this->handleSuccess($result);
        } else {
            $this->handleFailure($result);
        }
    }

    /**
     * Test scraping a video with yt-dlp.
     */
    private function testVideoScrape(string $videoId): array
    {
        $startTime = microtime(true);

        // Use yt-dlp to get video info (skip download)
        $command = "yt-dlp --skip-download --print title --print duration --no-warnings -q 'https://www.youtube.com/watch?v={$videoId}' 2>&1";

        $result = Process::timeout(60)->run($command);

        $duration = round((microtime(true) - $startTime) * 1000);

        if ($result->successful()) {
            $output = trim($result->output());
            $lines = explode("\n", $output);

            return [
                'success' => true,
                'failure_mode' => null,
                'title' => $lines[0] ?? null,
                'duration' => $lines[1] ?? null,
                'response_time_ms' => $duration,
            ];
        }

        $errorOutput = $result->output() . ' ' . $result->errorOutput();

        // Detect specific failure modes
        $failureMode = $this->detectFailureMode($errorOutput);

        return [
            'success' => false,
            'failure_mode' => $failureMode,
            'error' => substr($errorOutput, 0, 500),
            'response_time_ms' => $duration,
            'exit_code' => $result->exitCode(),
        ];
    }

    /**
     * Detect the specific failure mode from error output.
     */
    private function detectFailureMode(string $error): string
    {
        $error = strtolower($error);

        if (str_contains($error, 'rate limit') || str_contains($error, '429') || str_contains($error, 'too many requests')) {
            return 'rate-limited';
        }

        if (str_contains($error, 'bot') || str_contains($error, 'captcha') || str_contains($error, 'sign in to confirm')) {
            return 'bot-detection';
        }

        if (str_contains($error, 'private video') || str_contains($error, 'unavailable')) {
            return 'video-unavailable';
        }

        if (str_contains($error, 'extractor') || str_contains($error, 'unable to extract')) {
            return 'extraction-failed';
        }

        if (str_contains($error, 'network') || str_contains($error, 'connection') || str_contains($error, 'timeout')) {
            return 'network-error';
        }

        return 'unknown-error';
    }

    /**
     * Handle successful canary check.
     */
    private function handleSuccess(array $result): void
    {
        $this->info("Canary check passed. Title: {$result['title']}, Response time: {$result['response_time_ms']}ms");

        // Clear unhealthy flag
        Cache::forget('scraper:unhealthy');

        ScraperHealth::recordCheck(
            checkType: 'canary',
            isHealthy: true,
            statusMessage: "OK - {$result['response_time_ms']}ms",
            metadata: [
                'video_id' => self::CANARY_VIDEO_ID,
                'title' => $result['title'],
                'duration' => $result['duration'],
                'response_time_ms' => $result['response_time_ms'],
            ]
        );
    }

    /**
     * Handle failed canary check.
     */
    private function handleFailure(array $result): void
    {
        $this->error("Canary check failed. Mode: {$result['failure_mode']}, Error: {$result['error']}");

        ScraperHealth::recordCheck(
            checkType: 'canary',
            isHealthy: false,
            statusMessage: "FAIL - {$result['failure_mode']}",
            metadata: [
                'video_id' => self::CANARY_VIDEO_ID,
                'failure_mode' => $result['failure_mode'],
                'error' => $result['error'],
                'exit_code' => $result['exit_code'],
                'response_time_ms' => $result['response_time_ms'],
            ]
        );

        // Check consecutive failures
        $consecutiveFailures = ScraperHealth::getConsecutiveFailures('canary');

        if ($consecutiveFailures >= self::FAILURE_THRESHOLD) {
            $this->error("ALERT: {$consecutiveFailures} consecutive failures. Setting scraper:unhealthy flag.");
            Cache::put('scraper:unhealthy', true, now()->addHours(24));

            // Here you could trigger additional alerts (Slack, email, etc.)
            $this->triggerAlert($result['failure_mode'], $consecutiveFailures);
        }
    }

    /**
     * Trigger an alert for consecutive failures.
     */
    private function triggerAlert(string $failureMode, int $consecutiveFailures): void
    {
        $message = "Scraper health alert: {$consecutiveFailures} consecutive canary failures. Mode: {$failureMode}";

        Log::critical("[CanaryMonitor] {$message}");

        // TODO: Add Slack/email notifications here
        // Example:
        // Notification::route('slack', config('services.slack.webhook'))
        //     ->notify(new ScraperUnhealthyNotification($failureMode, $consecutiveFailures));
    }

    private function info(string $message): void
    {
        if (app()->runningInConsole()) {
            echo "[CanaryMonitor] {$message}\n";
        }
        Log::info("[CanaryMonitor] {$message}");
    }

    private function error(string $message): void
    {
        if (app()->runningInConsole()) {
            echo "[CanaryMonitor] ERROR: {$message}\n";
        }
        Log::error("[CanaryMonitor] {$message}");
    }
}
