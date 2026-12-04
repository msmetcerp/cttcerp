<?php

namespace App\Filament\Resources\HostelPayments\Pages;

use App\Filament\Resources\HostelPaymentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListHostelPayments extends ListRecords
{
    protected static string $resource = HostelPaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
