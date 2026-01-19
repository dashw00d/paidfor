<?php

namespace App\Filament\Widgets;

use App\Models\Brand;
use App\Models\Creator;
use App\Models\Sponsorship;
use App\Models\Video;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        return [
            Stat::make('Total Brands', Brand::count())
                ->icon(Heroicon::OutlinedBuildingStorefront)
                ->description('Tracked brands')
                ->color('primary'),
            Stat::make('Total Creators', Creator::count())
                ->icon(Heroicon::OutlinedUserCircle)
                ->description('YouTube channels')
                ->color('info'),
            Stat::make('Total Sponsorships', Sponsorship::count())
                ->icon(Heroicon::OutlinedBanknotes)
                ->description('Detected sponsorships')
                ->color('success'),
            Stat::make('Videos Scraped', Video::whereNotNull('scraped_at')->count())
                ->icon(Heroicon::OutlinedFilm)
                ->description('Fully processed videos')
                ->color('warning'),
        ];
    }
}
