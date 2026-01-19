<?php

namespace App\Filament\Resources\BrandForensics\Pages;

use App\Filament\Resources\BrandForensics\BrandForensicsResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBrandForensics extends EditRecord
{
    protected static string $resource = BrandForensicsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
