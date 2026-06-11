<?php

namespace App\Filament\Resources\VendorEmployees\Pages;

use App\Filament\Resources\VendorEmployees\VendorEmployeeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateVendorEmployee extends CreateRecord
{
    protected static string $resource = VendorEmployeeResource::class;
}
