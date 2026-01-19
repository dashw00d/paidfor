<?php

namespace App\Filament\Resources\ScraperHealths;

use App\Filament\Resources\ScraperHealths\Pages\ManageScraperHealths;
use App\Models\ScraperHealth;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ScraperHealthResource extends Resource
{
    protected static ?string $model = ScraperHealth::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static UnitEnum|string|null $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Scraper Health';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('check_type')
                    ->required(),
                Toggle::make('is_healthy')
                    ->required(),
                TextInput::make('status_message'),
                Textarea::make('metadata')
                    ->columnSpanFull(),
                DateTimePicker::make('checked_at')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('check_type')
                    ->searchable(),
                IconColumn::make('is_healthy')
                    ->boolean(),
                TextColumn::make('status_message')
                    ->searchable(),
                TextColumn::make('checked_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageScraperHealths::route('/'),
        ];
    }
}
