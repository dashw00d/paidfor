<?php

namespace App\Filament\Resources\CreatorStats\Pages;

use App\Filament\Resources\CreatorStats\CreatorStatsResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCreatorStats extends ManageRecords
{
    protected static string $resource = CreatorStatsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
