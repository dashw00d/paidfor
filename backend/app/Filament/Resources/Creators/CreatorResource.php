<?php

namespace App\Filament\Resources\Creators;

use App\Filament\Resources\Creators\Pages\CreateCreator;
use App\Filament\Resources\Creators\Pages\EditCreator;
use App\Filament\Resources\Creators\Pages\ListCreators;
use App\Filament\Resources\Creators\Pages\ViewCreator;
use App\Filament\Resources\Creators\RelationManagers\SponsorshipsRelationManager;
use App\Filament\Resources\Creators\RelationManagers\VideosRelationManager;
use App\Filament\Resources\Creators\Schemas\CreatorForm;
use App\Filament\Resources\Creators\Schemas\CreatorInfolist;
use App\Filament\Resources\Creators\Tables\CreatorsTable;
use App\Models\Creator;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class CreatorResource extends Resource
{
    protected static ?string $model = Creator::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static UnitEnum|string|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return [
            'Channel' => $record->channel_id ?? '-',
            'Videos' => $record->videos()->count(),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return CreatorForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CreatorInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CreatorsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            VideosRelationManager::class,
            SponsorshipsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCreators::route('/'),
            'create' => CreateCreator::route('/create'),
            'view' => ViewCreator::route('/{record}'),
            'edit' => EditCreator::route('/{record}/edit'),
        ];
    }
}
