<?php

namespace App\Filament\Resources\Brands\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class BrandForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('slug')
                    ->required(),
                TextInput::make('shill_score')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('total_sponsorships')
                    ->required()
                    ->numeric()
                    ->default(0),
                Textarea::make('monthly_history')
                    ->columnSpanFull(),
                Textarea::make('fingerprints')
                    ->columnSpanFull(),
            ]);
    }
}
