<?php

namespace App\Filament\Resources\DomainIntels\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class DomainIntelForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('domain')
                    ->required(),
                TextInput::make('registrar'),
                DatePicker::make('creation_date'),
                TextInput::make('domain_age_days')
                    ->numeric(),
                Toggle::make('is_privacy_protected')
                    ->required(),
                Toggle::make('is_new_domain')
                    ->required(),
                TextInput::make('hosting_provider'),
                TextInput::make('server_country'),
                Toggle::make('is_offshore_hosted')
                    ->required(),
                TextInput::make('domain_risk_score')
                    ->required()
                    ->numeric()
                    ->default(0),
                Textarea::make('risk_flags')
                    ->columnSpanFull(),
                DateTimePicker::make('whois_fetched_at'),
            ]);
    }
}
