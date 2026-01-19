<?php

namespace App\Filament\Resources\DomainIntels\Pages;

use App\Filament\Resources\DomainIntels\DomainIntelResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDomainIntels extends ListRecords
{
    protected static string $resource = DomainIntelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
