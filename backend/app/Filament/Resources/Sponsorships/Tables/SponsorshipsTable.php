<?php

namespace App\Filament\Resources\Sponsorships\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SponsorshipsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('video.title')
                    ->searchable()
                    ->limit(40),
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
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('brand')
                    ->relationship('brand', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('creator')
                    ->relationship('creator', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('script_level')
                    ->label('Script Level')
                    ->options([
                        'high' => 'Likely Scripted (>70%)',
                        'medium' => 'Partially Scripted (40-70%)',
                        'low' => 'Authentic (<40%)',
                        'unknown' => 'Unknown',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value']) {
                        'high' => $query->where('script_similarity_score', '>', 70),
                        'medium' => $query->whereBetween('script_similarity_score', [40, 70]),
                        'low' => $query->where('script_similarity_score', '<', 40),
                        'unknown' => $query->whereNull('script_similarity_score'),
                        default => $query,
                    }),
                Filter::make('has_transcript')
                    ->label('Has Transcript')
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('transcript_segment'))
                    ->toggle(),
                SelectFilter::make('sb_category')
                    ->label('SponsorBlock Category')
                    ->options([
                        'sponsor' => 'Sponsor',
                        'selfpromo' => 'Self Promotion',
                        'interaction' => 'Interaction',
                        'intro' => 'Intro',
                        'outro' => 'Outro',
                        'preview' => 'Preview',
                        'music_offtopic' => 'Music/Offtopic',
                        'filler' => 'Filler',
                    ]),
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
