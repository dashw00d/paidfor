<?php

namespace App\Filament\Resources\ScraperHealths\Pages;

use App\Filament\Resources\ScraperHealths\ScraperHealthResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageScraperHealths extends ManageRecords
{
    protected static string $resource = ScraperHealthResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
