<?php

namespace App\Filament\Resources\Videos\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class VideoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title'),
                Textarea::make('description')
                    ->columnSpanFull(),
                DatePicker::make('upload_date'),
                DateTimePicker::make('scraped_at'),
                Select::make('creator_id')
                    ->relationship('creator', 'name'),
                TextInput::make('view_count')
                    ->numeric(),
                TextInput::make('like_count')
                    ->numeric(),
                TextInput::make('duration_seconds')
                    ->numeric(),
                TextInput::make('category'),
                Textarea::make('tags')
                    ->columnSpanFull(),
                Toggle::make('is_official_paid_promotion')
                    ->required(),
                TextInput::make('status')
                    ->required()
                    ->default('available'),
                Textarea::make('raw_json')
                    ->columnSpanFull(),
                Textarea::make('raw_subtitles')
                    ->columnSpanFull(),
            ]);
    }
}
