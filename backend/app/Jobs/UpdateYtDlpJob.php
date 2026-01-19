<?php

namespace App\Jobs;

use App\Models\ScraperHealth;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

class UpdateYtDlpJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;
    public int $timeout = 300;

    public function handle(): void
    {
        $this->info('Starting yt-dlp update...');

        // Get current version
        $oldVersion = $this->getYtDlpVersion();
        $this->info("Current version: {$oldVersion}");

        // Run pip upgrade
        $result = Process::timeout(240)->run('pip install --upgrade yt-dlp');

        if (!$result->successful()) {
            $this->error("Failed to update yt-dlp: {$result->errorOutput()}");

            ScraperHealth::recordCheck(
                checkType: 'yt-dlp-version',
                isHealthy: false,
                statusMessage: 'Update failed: ' . substr($result->errorOutput(), 0, 200),
                metadata: [
                    'old_version' => $oldVersion,
                    'exit_code' => $result->exitCode(),
                    'error' => $result->errorOutput(),
                ]
            );

            return;
        }

        // Get new version
        $newVersion = $this->getYtDlpVersion();

        if ($newVersion === $oldVersion) {
            $this->info("yt-dlp is already at the latest version: {$newVersion}");
        } else {
            $this->info("yt-dlp updated: {$oldVersion} -> {$newVersion}");
        }

        ScraperHealth::recordCheck(
            checkType: 'yt-dlp-version',
            isHealthy: true,
            statusMessage: $newVersion === $oldVersion
                ? "Already up to date: {$newVersion}"
                : "Updated: {$oldVersion} -> {$newVersion}",
            metadata: [
                'old_version' => $oldVersion,
                'new_version' => $newVersion,
                'version' => $newVersion,
                'updated' => $newVersion !== $oldVersion,
            ]
        );
    }

    /**
     * Get the current yt-dlp version.
     */
    private function getYtDlpVersion(): string
    {
        $result = Process::timeout(30)->run('yt-dlp --version');

        if (!$result->successful()) {
            return 'unknown';
        }

        return trim($result->output());
    }

    private function info(string $message): void
    {
        if (app()->runningInConsole()) {
            echo "[UpdateYtDlp] {$message}\n";
        }
        Log::info("[UpdateYtDlp] {$message}");
    }

    private function error(string $message): void
    {
        if (app()->runningInConsole()) {
            echo "[UpdateYtDlp] ERROR: {$message}\n";
        }
        Log::error("[UpdateYtDlp] {$message}");
    }
}
