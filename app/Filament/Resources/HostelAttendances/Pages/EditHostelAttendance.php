<?php

namespace App\Filament\Resources\HostelAttendances\Pages;

use App\Filament\Resources\HostelAttendanceResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditHostelAttendance extends EditRecord
{
    protected static string $resource = HostelAttendanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
