<?php

namespace App\Jobs;

use App\Models\Brand;
use App\Models\Sponsorship;
use App\Models\Video;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class ClassifySponsorJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ?string $videoId = null,
    ) {}

    public function handle(): void
    {
        $brands = Brand::whereNotNull('fingerprints')->get();

        if ($brands->isEmpty()) {
            $this->info('No brands with fingerprints found');
            return;
        }

        $query = Video::whereNotNull('description')
            ->whereNotNull('scraped_at');

        if ($this->videoId) {
            $query->where('id', $this->videoId);
        }

        $classified = 0;
        $total = 0;

        $query->with('sponsorships')
            ->lazy()
            ->each(function (Video $video) use ($brands, &$classified, &$total) {
                $description = $video->description;

                foreach ($video->sponsorships as $sponsorship) {
                    $total++;

                    // Skip if already classified
                    if ($sponsorship->brand_id) {
                        continue;
                    }

                    // Try to match against each brand's fingerprints
                    foreach ($brands as $brand) {
                        if ($brand->matchesFingerprints($description)) {
                            $sponsorship->update(['brand_id' => $brand->id]);
                            $classified++;
                            break; // Only assign first matching brand
                        }
                    }
                }
            });

        // Recalculate brand sponsorship counts
        $this->recalculateBrandCounts();

        $this->info("Classified {$classified} of {$total} sponsorships");
    }

    private function recalculateBrandCounts(): void
    {
        $this->info('Recalculating brand sponsorship counts...');

        $counts = Sponsorship::select('brand_id', DB::raw('COUNT(*) as count'))
            ->whereNotNull('brand_id')
            ->groupBy('brand_id')
            ->pluck('count', 'brand_id');

        foreach ($counts as $brandId => $count) {
            Brand::where('id', $brandId)->update(['total_sponsorships' => $count]);
        }

        // Reset counts for brands with no sponsorships
        Brand::whereNotIn('id', $counts->keys())->update(['total_sponsorships' => 0]);
    }

    private function info(string $message): void
    {
        if (app()->runningInConsole()) {
            echo "[ClassifySponsor] {$message}\n";
        }
    }
}
