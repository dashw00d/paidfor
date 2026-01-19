<?php

namespace App\Filament\Resources\Sponsorships\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class SponsorshipInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('video.title')
                    ->label('Video'),
                TextEntry::make('start_time')
                    ->numeric(),
                TextEntry::make('end_time')
                    ->numeric(),
                TextEntry::make('votes')
                    ->numeric(),
                TextEntry::make('brand.name')
                    ->label('Brand')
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
                TextEntry::make('uuid')
                    ->label('UUID')
                    ->placeholder('-'),
                TextEntry::make('sb_category')
                    ->placeholder('-'),
                TextEntry::make('transcript_segment')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('script_similarity_score')
                    ->numeric()
                    ->placeholder('-'),
            ]);
    }
}
