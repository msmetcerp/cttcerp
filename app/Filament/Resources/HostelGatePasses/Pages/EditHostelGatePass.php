<?php

namespace App\Filament\Resources\HostelGatePasses\Pages;

use App\Filament\Resources\HostelGatePassResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditHostelGatePass extends EditRecord
{
    protected static string $resource = HostelGatePassResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
