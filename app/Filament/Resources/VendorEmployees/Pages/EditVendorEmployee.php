<?php

namespace App\Filament\Resources\VendorEmployees\Pages;

use App\Filament\Resources\VendorEmployees\VendorEmployeeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditVendorEmployee extends EditRecord
{
    protected static string $resource = VendorEmployeeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
