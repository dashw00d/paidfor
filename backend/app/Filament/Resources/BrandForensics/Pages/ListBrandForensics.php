<?php

namespace App\Filament\Resources\BrandForensics\Pages;

use App\Filament\Resources\BrandForensics\BrandForensicsResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBrandForensics extends ListRecords
{
    protected static string $resource = BrandForensicsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
