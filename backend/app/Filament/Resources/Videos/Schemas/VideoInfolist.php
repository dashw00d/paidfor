<?php

namespace App\Filament\Resources\Videos\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class VideoInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('id')
                    ->label('ID'),
                TextEntry::make('title')
                    ->placeholder('-'),
                TextEntry::make('description')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('upload_date')
                    ->date()
                    ->placeholder('-'),
                TextEntry::make('scraped_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('creator.name')
                    ->label('Creator')
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('view_count')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('like_count')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('duration_seconds')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('category')
                    ->placeholder('-'),
                TextEntry::make('tags')
                    ->listWithLineBreaks()
                    ->bulleted()
                    ->placeholder('-')
                    ->columnSpanFull(),
                IconEntry::make('is_official_paid_promotion')
                    ->boolean(),
                TextEntry::make('status'),
                TextEntry::make('raw_json')
                    ->formatStateUsing(fn ($state) => $state ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : null)
                    ->prose()
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('raw_subtitles')
                    ->placeholder('-')
                    ->columnSpanFull(),
            ]);
    }
}
