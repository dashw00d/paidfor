<?php

namespace App\Filament\Resources\BrandForensics\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class BrandForensicsForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('brand_id')
                    ->relationship('brand', 'name')
                    ->required(),
                TextInput::make('ecosystem_risk_score')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('risky_cosponsor_count')
                    ->required()
                    ->numeric()
                    ->default(0),
                Textarea::make('risky_cosponsor_brands')
                    ->columnSpanFull(),
                TextInput::make('total_cosponsor_count')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('avg_discount_percentage')
                    ->numeric(),
                TextInput::make('max_discount_percentage')
                    ->numeric(),
                TextInput::make('discount_aggressiveness_score')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('fomo_keyword_count')
                    ->required()
                    ->numeric()
                    ->default(0),
                Textarea::make('fomo_keywords_found')
                    ->columnSpanFull(),
                TextInput::make('avg_domain_risk_score')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('high_risk_domain_count')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('dossier_completeness')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('overall_forensic_risk')
                    ->required()
                    ->numeric()
                    ->default(0),
                DateTimePicker::make('calculated_at'),
            ]);
    }
}
