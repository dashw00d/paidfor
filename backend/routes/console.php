<?php

use App\Jobs\AnalyzeTranscriptsJob;
use App\Jobs\CalculateCreatorStatsJob;
use App\Jobs\CalculateForensicsJob;
use App\Jobs\CanaryMonitorJob;
use App\Jobs\ClassifySponsorJob;
use App\Jobs\EnrichVideoMetadataJob;
use App\Jobs\ImportSponsorBlockJob;
use App\Jobs\UpdateYtDlpJob;
use App\Models\Brand;
use App\Models\Creator;
use App\Models\CreatorStats;
use App\Models\ScraperHealth;
use App\Models\Sponsorship;
use App\Models\Video;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('sponsorblock:import {file} {--min-votes=5} {--all-categories} {--sync}', function (string $file, int $minVotes, bool $allCategories, bool $sync) {
    if (!file_exists($file)) {
        $this->error("File not found: {$file}");
        return 1;
    }

    $this->info("Importing SponsorBlock data from: {$file}");
    $this->info("Minimum votes: {$minVotes}");
    $this->info("Categories: " . ($allCategories ? 'All (sponsor, selfpromo, interaction)' : 'Sponsors only'));

    $job = new ImportSponsorBlockJob($file, $minVotes, !$allCategories);

    if ($sync) {
        $job->handle();
    } else {
        dispatch($job);
        $this->info('Job dispatched to queue');
    }

    return 0;
})->purpose('Import sponsorship data from SponsorBlock CSV export');

Artisan::command('videos:enrich {--limit=100} {--priority} {--no-comments} {--no-subtitles} {--sync}', function (int $limit = 100, bool $priority = false, bool $noComments = false, bool $noSubtitles = false, bool $sync = false) {
    // Build query for unscraped videos
    $query = Video::whereNull('scraped_at')
        ->where('status', 'available');

    if ($priority) {
        // Priority mode: scrape videos with most sponsorships first
        // These are likely big tech channels with the most valuable data
        $videos = DB::table('videos')
            ->select('videos.id', DB::raw('COUNT(sponsorships.id) as sponsor_count'))
            ->leftJoin('sponsorships', 'videos.id', '=', 'sponsorships.video_id')
            ->whereNull('videos.scraped_at')
            ->where('videos.status', 'available')
            ->groupBy('videos.id')
            ->orderByDesc('sponsor_count')
            ->limit($limit)
            ->pluck('id');

        $this->info("Priority mode: scraping videos with most sponsorships first");
    } else {
        $videos = $query->limit($limit)->pluck('id');
    }

    $this->info("Found {$videos->count()} videos to enrich");
    $this->info("Options: comments=" . ($noComments ? 'off' : 'on') . ", subtitles=" . ($noSubtitles ? 'off' : 'on'));

    foreach ($videos as $videoId) {
        $job = new EnrichVideoMetadataJob(
            videoId: $videoId,
            fetchComments: !$noComments,
            fetchSubtitles: !$noSubtitles
        );

        if ($sync) {
            $job->handle();
        } else {
            dispatch($job);
        }
    }

    if (!$sync) {
        $this->info('Jobs dispatched to queue');
    }

    return 0;
})->purpose('Fetch video metadata via yt-dlp for unscraped videos');

Artisan::command('sponsors:classify {--sync}', function (bool $sync) {
    $this->info('Classifying sponsorships by brand fingerprints');

    $job = new ClassifySponsorJob();

    if ($sync) {
        $job->handle();
    } else {
        dispatch($job);
        $this->info('Job dispatched to queue');
    }

    return 0;
})->purpose('Match sponsorships to brands using fingerprints');

Artisan::command('transcripts:analyze {--brand=} {--sync}', function (?int $brand, bool $sync) {
    $this->info('Analyzing transcript similarity...');

    if ($brand) {
        $brandModel = Brand::find($brand);
        if (!$brandModel) {
            $this->error("Brand not found: {$brand}");
            return 1;
        }
        $this->info("Analyzing for brand: {$brandModel->name}");
    } else {
        $this->info("Analyzing all brands with transcripts");
    }

    $job = new AnalyzeTranscriptsJob($brand);

    if ($sync) {
        $job->handle();
    } else {
        dispatch($job);
        $this->info('Job dispatched to queue');
    }

    return 0;
})->purpose('Calculate script similarity scores for sponsor transcripts');

Artisan::command('forensics:calculate {--brand=} {--sync}', function (?int $brand, bool $sync) {
    $this->info('Calculating forensic metrics...');

    if ($brand) {
        $brandModel = Brand::find($brand);
        if (!$brandModel) {
            $this->error("Brand not found: {$brand}");
            return 1;
        }
        $this->info("Calculating for brand: {$brandModel->name}");
    } else {
        $this->info("Calculating for all brands");
    }

    $job = new CalculateForensicsJob($brand);

    if ($sync) {
        $job->handle();
    } else {
        dispatch($job);
        $this->info('Job dispatched to queue');
    }

    return 0;
})->purpose('Calculate spend, exposure, and other forensic metrics');

Artisan::command('pipeline:run {file} {--enrich-limit=100} {--priority}', function (string $file, int $enrichLimit, bool $priority) {
    if (!file_exists($file)) {
        $this->error("File not found: {$file}");
        return 1;
    }

    $this->info('=== Running Full Pipeline ===');
    $this->newLine();

    // Step 1: Import
    $this->info('Step 1: Importing SponsorBlock data...');
    $importJob = new ImportSponsorBlockJob($file, 5);
    $importJob->handle();
    $this->newLine();

    // Step 2: Enrich (with priority option)
    $this->info("Step 2: Enriching video metadata (limit: {$enrichLimit})...");

    if ($priority) {
        $videos = DB::table('videos')
            ->select('videos.id', DB::raw('COUNT(sponsorships.id) as sponsor_count'))
            ->leftJoin('sponsorships', 'videos.id', '=', 'sponsorships.video_id')
            ->whereNull('videos.scraped_at')
            ->where('videos.status', 'available')
            ->groupBy('videos.id')
            ->orderByDesc('sponsor_count')
            ->limit($enrichLimit)
            ->pluck('id');
    } else {
        $videos = Video::whereNull('scraped_at')
            ->limit($enrichLimit)
            ->pluck('id');
    }

    foreach ($videos as $videoId) {
        $enrichJob = new EnrichVideoMetadataJob($videoId);
        $enrichJob->handle();
    }
    $this->newLine();

    // Step 3: Classify
    $this->info('Step 3: Classifying sponsorships...');
    $classifyJob = new ClassifySponsorJob();
    $classifyJob->handle();
    $this->newLine();

    // Step 4: Analyze Transcripts
    $this->info('Step 4: Analyzing transcript similarity...');
    $analyzeJob = new AnalyzeTranscriptsJob();
    $analyzeJob->handle();
    $this->newLine();

    // Step 5: Calculate Forensics
    $this->info('Step 5: Calculating forensic metrics...');
    $forensicsJob = new CalculateForensicsJob();
    $forensicsJob->handle();
    $this->newLine();

    $this->info('=== Pipeline Complete ===');

    return 0;
})->purpose('Run the full data pipeline: import -> enrich -> classify -> analyze -> forensics');

Artisan::command('backfill:status', function () {
    $totalVideos = Video::count();
    $scrapedVideos = Video::whereNotNull('scraped_at')->count();
    $deletedVideos = Video::where('status', 'deleted')->count();
    $pendingVideos = Video::whereNull('scraped_at')->where('status', 'available')->count();

    $totalSponsorships = Sponsorship::count();
    $classifiedSponsorships = Sponsorship::whereNotNull('brand_id')->count();
    $withTranscripts = Sponsorship::whereNotNull('transcript_segment')->count();
    $withSimilarity = Sponsorship::whereNotNull('script_similarity_score')->count();

    $totalBrands = Brand::count();
    $brandsWithStats = Brand::whereHas('stats')->count();

    $this->info('=== Backfill Status ===');
    $this->newLine();

    $this->info("Videos:");
    $this->line("  Total:     {$totalVideos}");
    $this->line("  Scraped:   {$scrapedVideos} (" . ($totalVideos > 0 ? round($scrapedVideos / $totalVideos * 100, 1) : 0) . "%)");
    $this->line("  Pending:   {$pendingVideos}");
    $this->line("  Deleted:   {$deletedVideos}");
    $this->newLine();

    $this->info("Sponsorships:");
    $this->line("  Total:           {$totalSponsorships}");
    $this->line("  Classified:      {$classifiedSponsorships} (" . ($totalSponsorships > 0 ? round($classifiedSponsorships / $totalSponsorships * 100, 1) : 0) . "%)");
    $this->line("  With Transcript: {$withTranscripts}");
    $this->line("  With Similarity: {$withSimilarity}");
    $this->newLine();

    $this->info("Brands:");
    $this->line("  Total:      {$totalBrands}");
    $this->line("  With Stats: {$brandsWithStats}");

    return 0;
})->purpose('Show current backfill progress');

Artisan::command('scraper:dispatch {--limit=1000} {--priority} {--jitter=5} {--no-comments} {--no-subtitles}', function (int $limit = 1000, bool $priority = false, int $jitter = 5, bool $noComments = false, bool $noSubtitles = false) {
    $this->info('=== Scraper Dispatch ===');
    $this->info("Limit: {$limit} videos");
    $this->info("Priority mode: " . ($priority ? 'Yes (high-sponsorship videos first)' : 'No'));
    $this->info("Jitter: {$jitter} seconds max between jobs");
    $this->info("Queue: " . config('scraper.queue_name', 'scraper'));
    $this->newLine();

    // Check if VPS rotation is in progress
    if (\Illuminate\Support\Facades\Cache::get('scraper:rotating', false)) {
        $this->error('VPS rotation is in progress. Wait for it to complete before dispatching new jobs.');
        return 1;
    }

    // Build query for unscraped videos
    if ($priority) {
        // Priority mode: scrape videos with most sponsorships first
        // These are likely big tech channels with the most valuable data
        $videos = DB::table('videos')
            ->select('videos.id', DB::raw('COUNT(sponsorships.id) as sponsor_count'))
            ->leftJoin('sponsorships', 'videos.id', '=', 'sponsorships.video_id')
            ->whereNull('videos.scraped_at')
            ->where('videos.status', 'available')
            ->groupBy('videos.id')
            ->orderByDesc('sponsor_count')
            ->limit($limit)
            ->pluck('id');

        $this->info("Priority mode: dispatching videos with most sponsorships first");
    } else {
        $videos = Video::whereNull('scraped_at')
            ->where('status', 'available')
            ->limit($limit)
            ->pluck('id');
    }

    $this->info("Found {$videos->count()} videos to dispatch");
    $this->newLine();

    if ($videos->isEmpty()) {
        $this->warn('No videos to dispatch. All videos may already be scraped.');
        return 0;
    }

    $queueName = config('scraper.queue_name', 'scraper');
    $bar = $this->output->createProgressBar($videos->count());
    $bar->start();

    $totalDelay = 0;
    foreach ($videos as $index => $videoId) {
        // Calculate jittered delay for anti-detection
        // First job has no delay, subsequent jobs have random delays
        if ($index > 0 && $jitter > 0) {
            $delaySeconds = random_int(1, $jitter);
            $totalDelay += $delaySeconds;
        }

        $job = new EnrichVideoMetadataJob(
            videoId: $videoId,
            fetchComments: !$noComments,
            fetchSubtitles: !$noSubtitles
        );

        if ($totalDelay > 0) {
            $job->onQueue($queueName)->delay(now()->addSeconds($totalDelay));
        } else {
            $job->onQueue($queueName);
        }

        dispatch($job);
        $bar->advance();
    }

    $bar->finish();
    $this->newLine(2);

    $this->info("Dispatched {$videos->count()} jobs to '{$queueName}' queue");
    $this->info("Total jitter delay: " . gmdate('H:i:s', $totalDelay));
    $this->newLine();
    $this->line("Run the worker on the Mercenary VPS:");
    $this->line("  php artisan queue:work --queue={$queueName} --sleep=3 --tries=1 --max-jobs=1000");

    return 0;
})->purpose('Dispatch video enrichment jobs with jittered delays for anti-detection');

// Creator Stats Commands
Artisan::command('creators:calculate {--creator=} {--sync}', function (?int $creator, bool $sync) {
    $this->info('Calculating creator stats...');

    if ($creator) {
        $creatorModel = Creator::find($creator);
        if (!$creatorModel) {
            $this->error("Creator not found: {$creator}");
            return 1;
        }
        $this->info("Calculating for creator: {$creatorModel->name}");
    } else {
        $this->info("Calculating for all creators with sponsorships");
    }

    $job = new CalculateCreatorStatsJob($creator);

    if ($sync) {
        $job->handle();
    } else {
        dispatch($job);
        $this->info('Job dispatched to queue');
    }

    return 0;
})->purpose('Calculate stats for creator report cards');

// Canary Monitor Commands
Artisan::command('canary:check', function () {
    $this->info('Running canary health check...');

    $job = new CanaryMonitorJob();
    $job->handle();

    return 0;
})->purpose('Run scraper health check on canary video');

// yt-dlp Update Commands
Artisan::command('ytdlp:update', function () {
    $this->info('Updating yt-dlp...');

    $job = new UpdateYtDlpJob();
    $job->handle();

    return 0;
})->purpose('Update yt-dlp to latest version');

// Health Status Command
Artisan::command('health:status', function () {
    $this->info('=== Scraper Health Status ===');
    $this->newLine();

    // Check cache flag
    $isUnhealthy = Cache::get('scraper:unhealthy', false);
    if ($isUnhealthy) {
        $this->error('ALERT: Scraper is marked as UNHEALTHY');
    } else {
        $this->info('Scraper status: HEALTHY');
    }
    $this->newLine();

    // Canary status
    $canary = ScraperHealth::getLatest('canary');
    $this->info('Canary Check:');
    if ($canary) {
        $status = $canary->is_healthy ? '<fg=green>PASS</>' : '<fg=red>FAIL</>';
        $this->line("  Status:       {$status}");
        $this->line("  Message:      {$canary->status_message}");
        $this->line("  Checked at:   {$canary->checked_at}");
        if (!$canary->is_healthy && $canary->metadata) {
            $this->line("  Failure mode: " . ($canary->metadata['failure_mode'] ?? 'unknown'));
        }
    } else {
        $this->line("  No canary checks recorded yet");
    }
    $this->newLine();

    // yt-dlp version
    $ytdlp = ScraperHealth::getLatest('yt-dlp-version');
    $this->info('yt-dlp Status:');
    if ($ytdlp) {
        $version = $ytdlp->metadata['version'] ?? 'unknown';
        $this->line("  Version:    {$version}");
        $this->line("  Updated at: {$ytdlp->checked_at}");
    } else {
        $this->line("  No version info recorded yet");
    }
    $this->newLine();

    // Consecutive failures
    $failures = ScraperHealth::getConsecutiveFailures('canary');
    $this->info("Consecutive Failures: {$failures}");

    return 0;
})->purpose('Show current scraper health status');

// Scheduled Jobs
Schedule::job(new CanaryMonitorJob())->hourly();
Schedule::job(new UpdateYtDlpJob())->weekly()->sundays()->at('03:00');
Schedule::job(new CalculateCreatorStatsJob())->daily()->at('04:00');
Schedule::job(new CalculateForensicsJob())->daily()->at('04:30');
Schedule::command('horizon:snapshot')->everyFiveMinutes();
