<?php

namespace App\Filament\Resources\Videos\RelationManagers;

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
                TextColumn::make('brand.name')
                    ->label('Brand')
                    ->searchable(),
                TextColumn::make('start_time')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('end_time')
                    ->numeric()
                    ->sortable(),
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
                TextColumn::make('sb_category')
                    ->label('Category'),
                TextColumn::make('votes')
                    ->numeric()
                    ->sortable(),
            ])
            ->defaultSort('start_time', 'asc')
            ->recordActions([
                ViewAction::make()
                    ->url(fn ($record) => route('filament.admin.resources.sponsorships.view', $record)),
            ]);
    }
}
