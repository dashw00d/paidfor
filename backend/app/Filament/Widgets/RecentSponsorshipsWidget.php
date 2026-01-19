<?php

namespace App\Filament\Widgets;

use App\Models\Sponsorship;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class RecentSponsorshipsWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Recent Sponsorships';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Sponsorship::query()
                    ->with(['brand', 'creator', 'video'])
                    ->latest()
                    ->limit(10)
            )
            ->columns([
                TextColumn::make('brand.name')
                    ->label('Brand')
                    ->searchable()
                    ->url(fn ($record) => $record->brand ? route('filament.admin.resources.brands.view', $record->brand) : null),
                TextColumn::make('creator.name')
                    ->label('Creator')
                    ->searchable()
                    ->url(fn ($record) => $record->creator ? route('filament.admin.resources.creators.view', $record->creator) : null),
                TextColumn::make('video.title')
                    ->label('Video')
                    ->limit(30)
                    ->url(fn ($record) => $record->video ? route('filament.admin.resources.videos.view', $record->video) : null),
                TextColumn::make('script_similarity_score')
                    ->label('Script %')
                    ->badge()
                    ->color(fn (?string $state): string => match (true) {
                        $state === null => 'gray',
                        (int) $state > 70 => 'danger',
                        (int) $state > 40 => 'warning',
                        default => 'success',
                    }),
                TextColumn::make('created_at')
                    ->label('Detected')
                    ->dateTime()
                    ->sortable(),
            ])
            ->paginated(false);
    }
}
