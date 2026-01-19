<?php

namespace App\Filament\Resources\BrandStats\Pages;

use App\Filament\Resources\BrandStats\BrandStatsResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageBrandStats extends ManageRecords
{
    protected static string $resource = BrandStatsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
