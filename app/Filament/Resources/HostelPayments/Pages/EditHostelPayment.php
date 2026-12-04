<?php

namespace App\Filament\Resources\HostelPayments\Pages;

use App\Filament\Resources\HostelPaymentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditHostelPayment extends EditRecord
{
    protected static string $resource = HostelPaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
