<?php

namespace App\Filament\Resources\HostelNoDuesCertificates\Pages;

use App\Filament\Resources\HostelNoDuesCertificateResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListHostelNoDuesCertificates extends ListRecords
{
    protected static string $resource = HostelNoDuesCertificateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
