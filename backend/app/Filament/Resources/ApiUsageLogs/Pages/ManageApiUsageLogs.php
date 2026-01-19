<?php

namespace App\Filament\Resources\ApiUsageLogs\Pages;

use App\Filament\Resources\ApiUsageLogs\ApiUsageLogResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageApiUsageLogs extends ManageRecords
{
    protected static string $resource = ApiUsageLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
