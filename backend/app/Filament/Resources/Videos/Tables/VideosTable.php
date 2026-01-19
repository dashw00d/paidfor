<?php

namespace App\Filament\Resources\Videos\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class VideosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('title')
                    ->searchable()
                    ->limit(50),
                TextColumn::make('upload_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('creator.name')
                    ->searchable(),
                TextColumn::make('view_count')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'available' => 'success',
                        'deleted' => 'danger',
                        'private' => 'warning',
                        default => 'gray',
                    }),
                IconColumn::make('is_official_paid_promotion')
                    ->label('Disclosed')
                    ->boolean(),
                TextColumn::make('scraped_at')
                    ->label('Scraped')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('like_count')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('duration_seconds')
                    ->label('Duration')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('category')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('creator')
                    ->relationship('creator', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('status')
                    ->options([
                        'available' => 'Available',
                        'deleted' => 'Deleted',
                        'private' => 'Private',
                    ]),
                Filter::make('scraped')
                    ->label('Scraped')
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('scraped_at'))
                    ->toggle(),
                Filter::make('not_scraped')
                    ->label('Not Scraped')
                    ->query(fn (Builder $query): Builder => $query->whereNull('scraped_at'))
                    ->toggle(),
                Filter::make('paid_promotion')
                    ->label('Official Disclosure')
                    ->query(fn (Builder $query): Builder => $query->where('is_official_paid_promotion', true))
                    ->toggle(),
                Filter::make('has_sponsorships')
                    ->label('Has Sponsorships')
                    ->query(fn (Builder $query): Builder => $query->whereHas('sponsorships'))
                    ->toggle(),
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
