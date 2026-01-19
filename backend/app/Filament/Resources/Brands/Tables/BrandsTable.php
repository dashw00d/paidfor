<?php

namespace App\Filament\Resources\Brands\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BrandsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('slug')
                    ->searchable(),
                TextColumn::make('shill_score')
                    ->label('RISK')
                    ->badge()
                    ->color(fn (string $state): string => match (true) {
                        (int) $state > 70 => 'danger',
                        (int) $state > 40 => 'warning',
                        default => 'success',
                    })
                    ->sortable(),
                TextColumn::make('total_sponsorships')
                    ->numeric()
                    ->sortable(),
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
                SelectFilter::make('risk_level')
                    ->label('Risk Level')
                    ->options([
                        'high' => 'High Risk (>70)',
                        'medium' => 'Medium Risk (40-70)',
                        'low' => 'Low Risk (<40)',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value']) {
                        'high' => $query->where('shill_score', '>', 70),
                        'medium' => $query->whereBetween('shill_score', [40, 70]),
                        'low' => $query->where('shill_score', '<', 40),
                        default => $query,
                    }),
                Filter::make('has_sponsorships')
                    ->label('Has Sponsorships')
                    ->query(fn (Builder $query): Builder => $query->where('total_sponsorships', '>', 0))
                    ->toggle(),
                Filter::make('has_forensics')
                    ->label('Has Forensics')
                    ->query(fn (Builder $query): Builder => $query->whereHas('forensics'))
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
