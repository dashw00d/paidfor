<?php

namespace App\Filament\Resources\ApiUsageLogs;

use App\Filament\Resources\ApiUsageLogs\Pages\ManageApiUsageLogs;
use App\Models\ApiUsageLog;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ApiUsageLogResource extends Resource
{
    protected static ?string $model = ApiUsageLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static UnitEnum|string|null $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'API Logs';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('api_client_id')
                    ->relationship('apiClient', 'name')
                    ->required(),
                TextInput::make('endpoint')
                    ->required(),
                TextInput::make('resource_type')
                    ->required(),
                TextInput::make('resource_slug'),
                TextInput::make('response_code')
                    ->required()
                    ->numeric(),
                TextInput::make('response_time_ms')
                    ->required()
                    ->numeric(),
                TextInput::make('cost')
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->prefix('$'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('apiClient.name')
                    ->searchable(),
                TextColumn::make('endpoint')
                    ->searchable(),
                TextColumn::make('resource_type')
                    ->searchable(),
                TextColumn::make('resource_slug')
                    ->searchable(),
                TextColumn::make('response_code')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('response_time_ms')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('cost')
                    ->money()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
            'index' => ManageApiUsageLogs::route('/'),
        ];
    }
}
