<?php

namespace App\Filament\Resources\BrandWebsiteIntels\Pages;

use App\Filament\Resources\BrandWebsiteIntels\BrandWebsiteIntelResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBrandWebsiteIntels extends ListRecords
{
    protected static string $resource = BrandWebsiteIntelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
