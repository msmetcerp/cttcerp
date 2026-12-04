<?php

namespace App\Filament\Resources\HostelAttendances\Pages;

use App\Filament\Resources\HostelAttendanceResource;
use Filament\Resources\Pages\CreateRecord;

class CreateHostelAttendance extends CreateRecord
{
    protected static string $resource = HostelAttendanceResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['verified_by_warden_id'] = auth()->id();
        return $data;
    }
}
