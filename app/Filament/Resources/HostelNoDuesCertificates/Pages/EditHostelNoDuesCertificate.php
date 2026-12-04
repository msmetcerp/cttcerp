<?php

namespace App\Filament\Resources\HostelNoDuesCertificates\Pages;

use App\Filament\Resources\HostelNoDuesCertificateResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditHostelNoDuesCertificate extends EditRecord
{
    protected static string $resource = HostelNoDuesCertificateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
