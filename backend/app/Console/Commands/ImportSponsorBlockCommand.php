<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

class ImportSponsorBlockCommand extends Command
{
    protected $signature = 'import:sponsorblock
                            {file : Path to sponsorTimes.csv}
                            {--min-votes=1 : Minimum votes to import}
                            {--chunk-size=5000 : Records per batch insert}
                            {--categories=sponsor : Comma-separated categories to import}';

    protected $description = 'Import SponsorBlock sponsorTimes.csv data';

    public function handle(): int
    {
        $file = $this->argument('file');
        $minVotes = (int) $this->option('min-votes');
        $chunkSize = (int) $this->option('chunk-size');
        $categories = explode(',', $this->option('categories'));

        if (! file_exists($file)) {
            $this->error("File not found: {$file}");

            return self::FAILURE;
        }

        $this->info('Counting rows...');
        $totalRows = $this->countLines($file) - 1; // minus header
        $this->info("Total rows in CSV: " . number_format($totalRows));

        $this->info("Importing categories: " . implode(', ', $categories));
        $this->info("Minimum votes: {$minVotes}");

        // Disable foreign key checks for faster bulk insert
        $driver = DB::connection()->getDriverName();
        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF');
        } else {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
        }

        $videoIds = [];
        $sponsorships = [];
        $imported = 0;
        $skipped = 0;
        $videosCreated = 0;

        $bar = $this->output->createProgressBar($totalRows);
        $bar->setFormat(' %current%/%max% [%bar%] %percent:3s%% | %elapsed:6s%/%estimated:-6s% | Imported: %imported% | Skipped: %skipped%');
        $bar->setMessage('0', 'imported');
        $bar->setMessage('0', 'skipped');
        $bar->start();

        LazyCollection::make(function () use ($file) {
            $handle = fopen($file, 'r');
            $header = fgetcsv($handle); // Skip header

            while (($row = fgetcsv($handle)) !== false) {
                if (count($row) >= 11) {
                    yield array_combine(
                        ['videoID', 'startTime', 'endTime', 'votes', 'locked', 'incorrectVotes', 'UUID', 'userID', 'timeSubmitted', 'views', 'category', 'actionType', 'service', 'videoDuration', 'hidden', 'reputation', 'shadowHidden', 'hashedVideoID', 'userAgent', 'description'],
                        array_pad($row, 20, '')
                    );
                }
            }

            fclose($handle);
        })->each(function ($row) use (&$videoIds, &$sponsorships, &$imported, &$skipped, &$videosCreated, $minVotes, $categories, $chunkSize, $bar) {
            $bar->advance();

            // Filter criteria
            if ($row['service'] !== 'YouTube') {
                $skipped++;
                $bar->setMessage((string) $skipped, 'skipped');
                return;
            }

            if (! in_array($row['category'], $categories)) {
                $skipped++;
                $bar->setMessage((string) $skipped, 'skipped');
                return;
            }

            if ((int) $row['votes'] < $minVotes) {
                $skipped++;
                $bar->setMessage((string) $skipped, 'skipped');
                return;
            }

            if ($row['hidden'] === '1' || $row['shadowHidden'] === '1') {
                $skipped++;
                $bar->setMessage((string) $skipped, 'skipped');
                return;
            }

            // Collect video ID
            $videoId = substr($row['videoID'], 0, 11);
            $videoIds[$videoId] = true;

            // Collect sponsorship
            $now = now();
            $sponsorships[] = [
                'uuid' => $row['UUID'],
                'video_id' => $videoId,
                'start_time' => (float) $row['startTime'],
                'end_time' => (float) $row['endTime'],
                'votes' => (int) $row['votes'],
                'sb_category' => $row['category'],
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $imported++;
            $bar->setMessage((string) $imported, 'imported');

            // Bulk insert when chunk is full
            if (count($sponsorships) >= $chunkSize) {
                $videosCreated += $this->flushData($videoIds, $sponsorships);
                $videoIds = [];
                $sponsorships = [];
            }
        });

        // Flush remaining data
        if (count($sponsorships) > 0) {
            $videosCreated += $this->flushData($videoIds, $sponsorships);
        }

        $bar->finish();
        $this->newLine(2);

        // Re-enable foreign key checks
        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON');
        } else {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        $this->info("Import complete!");
        $this->table(
            ['Metric', 'Count'],
            [
                ['Sponsorships imported', number_format($imported)],
                ['Rows skipped', number_format($skipped)],
                ['Videos created', number_format($videosCreated)],
            ]
        );

        return self::SUCCESS;
    }

    private function flushData(array $videoIds, array $sponsorships): int
    {
        $videosCreated = 0;

        // Insert videos (ignore duplicates)
        if (! empty($videoIds)) {
            $videoInserts = array_map(fn ($id) => ['id' => $id], array_keys($videoIds));

            // Count existing videos
            $existingCount = DB::table('videos')
                ->whereIn('id', array_keys($videoIds))
                ->count();

            DB::table('videos')->insertOrIgnore($videoInserts);

            $videosCreated = count($videoIds) - $existingCount;
        }

        // Insert sponsorships (ignore duplicates by UUID)
        if (! empty($sponsorships)) {
            DB::table('sponsorships')->upsert(
                $sponsorships,
                ['uuid'],
                ['video_id', 'start_time', 'end_time', 'votes', 'sb_category', 'updated_at']
            );
        }

        return $videosCreated;
    }

    private function countLines(string $file): int
    {
        $count = 0;
        $handle = fopen($file, 'r');
        while (! feof($handle)) {
            fgets($handle);
            $count++;
        }
        fclose($handle);

        return $count - 1; // Subtract 1 for the empty line at end
    }
}
