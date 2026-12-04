<?php

namespace App\Filament\Resources\ApprovedLocations\Pages;

use App\Filament\Resources\ApprovedLocationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListApprovedLocations extends ListRecords
{
    protected static string $resource = ApprovedLocationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
