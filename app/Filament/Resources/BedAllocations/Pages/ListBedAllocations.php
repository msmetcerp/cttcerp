<?php

namespace App\Filament\Resources\BedAllocations\Pages;

use App\Filament\Resources\BedAllocationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBedAllocations extends ListRecords
{
    protected static string $resource = BedAllocationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
