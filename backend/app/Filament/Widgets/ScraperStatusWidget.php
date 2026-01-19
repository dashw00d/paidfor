<?php

namespace App\Filament\Widgets;

use App\Models\ScraperHealth;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ScraperStatusWidget extends BaseWidget
{
    protected static ?int $sort = 3;

    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $latestHealth = ScraperHealth::latest('checked_at')->first();

        $isHealthy = $latestHealth?->is_healthy ?? false;
        $lastCheck = $latestHealth?->checked_at;
        $statusMessage = $latestHealth?->status_message ?? 'No health checks recorded';

        $recentFailures = ScraperHealth::query()
            ->where('checked_at', '>=', now()->subDay())
            ->where('is_healthy', false)
            ->count();

        return [
            Stat::make('Scraper Status', $isHealthy ? 'Healthy' : 'Unhealthy')
                ->icon($isHealthy ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedExclamationCircle)
                ->description($statusMessage)
                ->color($isHealthy ? 'success' : 'danger'),
            Stat::make('Last Health Check', $lastCheck ? $lastCheck->diffForHumans() : 'Never')
                ->icon(Heroicon::OutlinedClock)
                ->description($lastCheck ? $lastCheck->format('M j, Y g:i A') : 'No checks recorded')
                ->color('info'),
            Stat::make('Failures (24h)', $recentFailures)
                ->icon(Heroicon::OutlinedExclamationTriangle)
                ->description('Failed health checks in last 24 hours')
                ->color($recentFailures > 0 ? 'danger' : 'success'),
        ];
    }
}
