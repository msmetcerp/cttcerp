<?php

namespace App\Filament\Resources\StudentPermissions\Pages;

use App\Filament\Resources\StudentPermissionResource;
use Filament\Resources\Pages\CreateRecord;

class CreateStudentPermission extends CreateRecord
{
    protected static string $resource = StudentPermissionResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['approved_by_user_id'] = auth()->id();

        return $data;
    }
}
