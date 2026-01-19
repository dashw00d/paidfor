<?php

namespace App\Filament\Resources\DomainIntels\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DomainIntelsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('domain')
                    ->searchable(),
                TextColumn::make('registrar')
                    ->searchable(),
                TextColumn::make('creation_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('domain_age_days')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('is_privacy_protected')
                    ->boolean(),
                IconColumn::make('is_new_domain')
                    ->boolean(),
                TextColumn::make('hosting_provider')
                    ->searchable(),
                TextColumn::make('server_country')
                    ->searchable(),
                IconColumn::make('is_offshore_hosted')
                    ->boolean(),
                TextColumn::make('domain_risk_score')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('whois_fetched_at')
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
