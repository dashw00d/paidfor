<?php

namespace App\Filament\Resources\Sponsorships\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class SponsorshipForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('video_id')
                    ->relationship('video', 'title')
                    ->required(),
                TextInput::make('start_time')
                    ->required()
                    ->numeric(),
                TextInput::make('end_time')
                    ->required()
                    ->numeric(),
                TextInput::make('votes')
                    ->required()
                    ->numeric()
                    ->default(0),
                Select::make('brand_id')
                    ->relationship('brand', 'name'),
                Select::make('creator_id')
                    ->relationship('creator', 'name'),
                TextInput::make('uuid')
                    ->label('UUID'),
                TextInput::make('sb_category'),
                Textarea::make('transcript_segment')
                    ->columnSpanFull(),
                TextInput::make('script_similarity_score')
                    ->numeric(),
            ]);
    }
}
