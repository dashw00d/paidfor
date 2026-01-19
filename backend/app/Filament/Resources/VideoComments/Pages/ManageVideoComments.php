<?php

namespace App\Filament\Resources\VideoComments\Pages;

use App\Filament\Resources\VideoComments\VideoCommentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageVideoComments extends ManageRecords
{
    protected static string $resource = VideoCommentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
