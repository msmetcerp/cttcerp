<?php

namespace App\Filament\Resources\HostelGatePasses\Pages;

use App\Filament\Resources\HostelGatePassResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListHostelGatePasses extends ListRecords
{
    protected static string $resource = HostelGatePassResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
