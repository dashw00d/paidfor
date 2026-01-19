<?php

namespace App\Filament\Resources\BrandForensics;

use App\Filament\Resources\BrandForensics\Pages\CreateBrandForensics;
use App\Filament\Resources\BrandForensics\Pages\EditBrandForensics;
use App\Filament\Resources\BrandForensics\Pages\ListBrandForensics;
use App\Filament\Resources\BrandForensics\Schemas\BrandForensicsForm;
use App\Filament\Resources\BrandForensics\Tables\BrandForensicsTable;
use App\Models\BrandForensics;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class BrandForensicsResource extends Resource
{
    protected static ?string $model = BrandForensics::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlass;

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return BrandForensicsForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BrandForensicsTable::configure($table);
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
            'index' => ListBrandForensics::route('/'),
            'create' => CreateBrandForensics::route('/create'),
            'edit' => EditBrandForensics::route('/{record}/edit'),
        ];
    }
}
