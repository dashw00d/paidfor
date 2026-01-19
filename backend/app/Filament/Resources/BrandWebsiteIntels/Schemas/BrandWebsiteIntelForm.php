<?php

namespace App\Filament\Resources\BrandWebsiteIntels\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class BrandWebsiteIntelForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('brand_id')
                    ->relationship('brand', 'name')
                    ->required(),
                TextInput::make('homepage_url')
                    ->url(),
                TextInput::make('platform_detected'),
                Toggle::make('is_dropshipper')
                    ->required(),
                Toggle::make('has_broken_social_links')
                    ->required(),
                Textarea::make('social_links_checked')
                    ->columnSpanFull(),
                TextInput::make('website_risk_score')
                    ->required()
                    ->numeric()
                    ->default(0),
                DateTimePicker::make('last_scraped_at'),
            ]);
    }
}
