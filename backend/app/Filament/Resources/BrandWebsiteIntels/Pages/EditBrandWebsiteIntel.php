<?php

namespace App\Filament\Resources\BrandWebsiteIntels\Pages;

use App\Filament\Resources\BrandWebsiteIntels\BrandWebsiteIntelResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBrandWebsiteIntel extends EditRecord
{
    protected static string $resource = BrandWebsiteIntelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
