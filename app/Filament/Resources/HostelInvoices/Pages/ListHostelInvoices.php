<?php

namespace App\Filament\Resources\HostelInvoices\Pages;

use App\Filament\Resources\HostelInvoiceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListHostelInvoices extends ListRecords
{
    protected static string $resource = HostelInvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
