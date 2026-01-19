<?php

namespace App\Filament\Resources\Creators\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CreatorForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('channel_id')
                    ->required(),
                TextInput::make('name')
                    ->required(),
                TextInput::make('slug')
                    ->required(),
            ]);
    }
}
