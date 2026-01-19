<?php

namespace App\Jobs;

use App\Models\Sponsorship;
use App\Models\Video;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

class ImportSponsorBlockJob implements ShouldQueue
{
    use Queueable;

    // SponsorBlock categories we care about for forensics
    private const SPONSOR_CATEGORIES = [
        'sponsor',      // Paid promotion
        'selfpromo',    // Unpaid self-promotion
        'interaction',  // "Like and subscribe" etc.
    ];

    public function __construct(
        public string $filePath,
        public int $minVotes = 5,
        public bool $sponsorsOnly = true, // Set false to import all categories
    ) {}

    public function handle(): void
    {
        $this->info("Starting SponsorBlock import from: {$this->filePath}");
        $this->info("Minimum votes: {$this->minVotes}, Sponsors only: " . ($this->sponsorsOnly ? 'Yes' : 'No'));

        $processed = 0;
        $imported = 0;
        $skippedDupe = 0;
        $batchSize = 1000;
        $sponsorshipBatch = [];
        $videoBatch = [];

        LazyCollection::make(function () {
            $handle = fopen($this->filePath, 'r');
            $headers = fgetcsv($handle);

            while (($row = fgetcsv($handle)) !== false) {
                // Handle case where row has different number of columns than headers
                if (count($row) === count($headers)) {
                    yield array_combine($headers, $row);
                }
            }

            fclose($handle);
        })
            // Filter by category
            ->filter(function ($row) {
                $category = $row['category'] ?? '';
                if ($this->sponsorsOnly) {
                    return $category === 'sponsor';
                }
                return in_array($category, self::SPONSOR_CATEGORIES);
            })
            // Filter by vote threshold
            ->filter(fn($row) => ((int) ($row['votes'] ?? 0)) >= $this->minVotes)
            ->each(function ($row) use (&$processed, &$imported, &$skippedDupe, &$sponsorshipBatch, &$videoBatch, $batchSize) {
                $processed++;

                $videoId = $row['videoID'] ?? null;
                $uuid = $row['UUID'] ?? null;

                if (!$videoId) {
                    return;
                }

                // Skip if no UUID (required for deduplication)
                if (!$uuid) {
                    return;
                }

                // Collect video stubs
                $videoBatch[$videoId] = [
                    'id' => $videoId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                // Collect sponsorships with UUID for deduplication
                $sponsorshipBatch[$uuid] = [
                    'uuid' => $uuid,
                    'video_id' => $videoId,
                    'start_time' => (float) ($row['startTime'] ?? 0),
                    'end_time' => (float) ($row['endTime'] ?? 0),
                    'votes' => (int) ($row['votes'] ?? 0),
                    'sb_category' => $row['category'] ?? 'sponsor',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                // Process batch when it reaches size limit
                if (count($sponsorshipBatch) >= $batchSize) {
                    $result = $this->processBatch($videoBatch, $sponsorshipBatch);
                    $imported += $result['imported'];
                    $skippedDupe += $result['skipped'];
                    $videoBatch = [];
                    $sponsorshipBatch = [];
                }

                if ($processed % 10000 === 0) {
                    $this->info("Processed {$processed} rows, imported {$imported}, skipped {$skippedDupe} duplicates");
                }
            });

        // Process remaining batch
        if (!empty($sponsorshipBatch)) {
            $result = $this->processBatch($videoBatch, $sponsorshipBatch);
            $imported += $result['imported'];
            $skippedDupe += $result['skipped'];
        }

        $this->info("Import complete. Processed {$processed} rows, imported {$imported}, skipped {$skippedDupe} duplicates");
    }

    /**
     * @return array{imported: int, skipped: int}
     */
    private function processBatch(array $videoBatch, array $sponsorshipBatch): array
    {
        $imported = 0;
        $skipped = 0;

        DB::transaction(function () use ($videoBatch, $sponsorshipBatch, &$imported, &$skipped) {
            // Upsert videos (ignore if exists)
            Video::upsert(
                array_values($videoBatch),
                ['id'],
                [] // Don't update anything if exists
            );

            // Upsert sponsorships using UUID for deduplication
            // This allows re-importing dumps without creating duplicates
            // and updates vote counts if they've changed
            foreach (array_values($sponsorshipBatch) as $sponsorship) {
                $existing = Sponsorship::where('uuid', $sponsorship['uuid'])->first();

                if ($existing) {
                    // Update votes if changed
                    if ($existing->votes !== $sponsorship['votes']) {
                        $existing->update(['votes' => $sponsorship['votes']]);
                    }
                    $skipped++;
                } else {
                    Sponsorship::create($sponsorship);
                    $imported++;
                }
            }
        });

        return ['imported' => $imported, 'skipped' => $skipped];
    }

    private function info(string $message): void
    {
        if (app()->runningInConsole()) {
            echo "[ImportSponsorBlock] {$message}\n";
        }
    }
}
