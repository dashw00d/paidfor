<?php

namespace App\Filament\Resources\BrandForensics\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BrandForensicsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('brand.name')
                    ->searchable(),
                TextColumn::make('ecosystem_risk_score')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('risky_cosponsor_count')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('total_cosponsor_count')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('avg_discount_percentage')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('max_discount_percentage')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('discount_aggressiveness_score')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('fomo_keyword_count')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('avg_domain_risk_score')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('high_risk_domain_count')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('dossier_completeness')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('overall_forensic_risk')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('calculated_at')
                    ->dateTime()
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
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
