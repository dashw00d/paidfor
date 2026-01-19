<?php

namespace App\Filament\Resources\Brands\RelationManagers;

use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SponsorshipsRelationManager extends RelationManager
{
    protected static string $relationship = 'sponsorships';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('video.title')
                    ->label('Video')
                    ->searchable()
                    ->limit(40),
                TextColumn::make('creator.name')
                    ->label('Creator')
                    ->searchable(),
                TextColumn::make('script_similarity_score')
                    ->label('Script %')
                    ->badge()
                    ->color(fn (?string $state): string => match (true) {
                        $state === null => 'gray',
                        (int) $state > 70 => 'danger',
                        (int) $state > 40 => 'warning',
                        default => 'success',
                    })
                    ->sortable(),
                TextColumn::make('start_time')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                ViewAction::make()
                    ->url(fn ($record) => route('filament.admin.resources.sponsorships.view', $record)),
            ]);
    }
}
