<?php

namespace App\Filament\Resources\Creators\RelationManagers;

use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class VideosRelationManager extends RelationManager
{
    protected static string $relationship = 'videos';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->limit(50),
                TextColumn::make('upload_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('view_count')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('sponsorships_count')
                    ->counts('sponsorships')
                    ->label('Sponsors')
                    ->sortable(),
                IconColumn::make('is_official_paid_promotion')
                    ->label('Disclosed')
                    ->boolean(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'available' => 'success',
                        'deleted' => 'danger',
                        'private' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('upload_date', 'desc')
            ->recordActions([
                ViewAction::make()
                    ->url(fn ($record) => route('filament.admin.resources.videos.view', $record)),
            ]);
    }
}
