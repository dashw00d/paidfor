<?php

namespace App\Filament\Resources\Sponsorships\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SponsorshipsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('video.title')
                    ->searchable(),
                TextColumn::make('start_time')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('end_time')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('votes')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('brand.name')
                    ->searchable(),
                TextColumn::make('creator.name')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('uuid')
                    ->label('UUID')
                    ->searchable(),
                TextColumn::make('sb_category')
                    ->searchable(),
                TextColumn::make('script_similarity_score')
                    ->label('SCRIPT %')
                    ->badge()
                    ->color(fn (?string $state): string => match (true) {
                        $state === null => 'gray',
                        (int) $state > 70 => 'danger',
                        (int) $state > 40 => 'warning',
                        default => 'success',
                    })
                    ->sortable(),
                TextColumn::make('transcript_segment')
                    ->label('TRANSCRIPT')
                    ->fontFamily(FontFamily::Mono)
                    ->limit(50)
                    ->copyable()
                    ->color('gray')
                    ->toggleable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
