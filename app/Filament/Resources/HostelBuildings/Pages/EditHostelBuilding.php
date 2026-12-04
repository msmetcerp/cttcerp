<?php

namespace App\Filament\Resources\HostelBuildings\Pages;

use App\Filament\Resources\HostelBuildingResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditHostelBuilding extends EditRecord
{
    protected static string $resource = HostelBuildingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
