<?php

namespace App\Filament\Resources\HostelInvoices\Pages;

use App\Filament\Resources\HostelInvoiceResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditHostelInvoice extends EditRecord
{
    protected static string $resource = HostelInvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
