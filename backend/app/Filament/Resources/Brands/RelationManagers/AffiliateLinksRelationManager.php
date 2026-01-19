<?php

namespace App\Filament\Resources\Brands\RelationManagers;

use App\Models\AffiliateLink;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AffiliateLinksRelationManager extends RelationManager
{
    protected static string $relationship = 'affiliateLinks';

    protected static ?string $title = 'Affiliate Links';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('url')
                    ->icon(Heroicon::ArrowTopRightOnSquare)
                    ->url(fn (AffiliateLink $record): string => $record->url, shouldOpenInNewTab: true)
                    ->limit(30)
                    ->searchable(),
                TextColumn::make('domain')
                    ->searchable(),
                TextColumn::make('video.title')
                    ->label('Video')
                    ->limit(30)
                    ->searchable(),
                TextColumn::make('discount_code')
                    ->searchable(),
                IconColumn::make('is_hidden_redirect')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
