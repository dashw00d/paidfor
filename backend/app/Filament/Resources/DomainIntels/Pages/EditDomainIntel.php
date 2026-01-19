<?php

namespace App\Filament\Resources\DomainIntels\Pages;

use App\Filament\Resources\DomainIntels\DomainIntelResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDomainIntel extends EditRecord
{
    protected static string $resource = DomainIntelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
