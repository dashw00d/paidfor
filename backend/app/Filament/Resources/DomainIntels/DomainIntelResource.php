<?php

namespace App\Filament\Resources\DomainIntels;

use App\Filament\Resources\DomainIntels\Pages\CreateDomainIntel;
use App\Filament\Resources\DomainIntels\Pages\EditDomainIntel;
use App\Filament\Resources\DomainIntels\Pages\ListDomainIntels;
use App\Filament\Resources\DomainIntels\Schemas\DomainIntelForm;
use App\Filament\Resources\DomainIntels\Tables\DomainIntelsTable;
use App\Models\DomainIntel;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class DomainIntelResource extends Resource
{
    protected static ?string $model = DomainIntel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static UnitEnum|string|null $navigationGroup = 'Intelligence';

    protected static ?string $navigationLabel = 'Domains';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return DomainIntelForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DomainIntelsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDomainIntels::route('/'),
            'create' => CreateDomainIntel::route('/create'),
            'edit' => EditDomainIntel::route('/{record}/edit'),
        ];
    }
}
