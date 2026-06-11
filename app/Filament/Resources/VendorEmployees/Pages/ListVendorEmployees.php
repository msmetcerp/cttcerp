<?php

namespace App\Filament\Resources\VendorEmployees\Pages;

use App\Filament\Resources\VendorEmployees\VendorEmployeeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListVendorEmployees extends ListRecords
{
    protected static string $resource = VendorEmployeeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
