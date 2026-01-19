<?php

namespace App\Filament\Resources\ApiClients\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ApiClientForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->required(),
                TextInput::make('api_key')
                    ->required(),
                TextInput::make('api_secret'),
                TextInput::make('tier')
                    ->required()
                    ->default('free'),
                TextInput::make('balance')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('price_per_lookup')
                    ->required()
                    ->numeric()
                    ->default(0.01),
                TextInput::make('rate_limit_per_minute')
                    ->required()
                    ->numeric()
                    ->default(60),
                TextInput::make('monthly_quota')
                    ->required()
                    ->numeric()
                    ->default(1000),
                TextInput::make('monthly_usage')
                    ->required()
                    ->numeric()
                    ->default(0),
                Textarea::make('allowed_endpoints')
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->required(),
                DateTimePicker::make('last_used_at'),
            ]);
    }
}
