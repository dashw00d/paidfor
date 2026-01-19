<?php

namespace App\Filament\Resources\BrandWebsiteIntels;

use App\Filament\Resources\BrandWebsiteIntels\Pages\CreateBrandWebsiteIntel;
use App\Filament\Resources\BrandWebsiteIntels\Pages\EditBrandWebsiteIntel;
use App\Filament\Resources\BrandWebsiteIntels\Pages\ListBrandWebsiteIntels;
use App\Filament\Resources\BrandWebsiteIntels\Schemas\BrandWebsiteIntelForm;
use App\Filament\Resources\BrandWebsiteIntels\Tables\BrandWebsiteIntelsTable;
use App\Models\BrandWebsiteIntel;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class BrandWebsiteIntelResource extends Resource
{
    protected static ?string $model = BrandWebsiteIntel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return BrandWebsiteIntelForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BrandWebsiteIntelsTable::configure($table);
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
            'index' => ListBrandWebsiteIntels::route('/'),
            'create' => CreateBrandWebsiteIntel::route('/create'),
            'edit' => EditBrandWebsiteIntel::route('/{record}/edit'),
        ];
    }
}
