<?php

namespace App\Filament\Resources\HostelBuildings\Pages;

use App\Filament\Resources\HostelBuildingResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListHostelBuildings extends ListRecords
{
    protected static string $resource = HostelBuildingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
