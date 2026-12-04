<?php

namespace App\Filament\Resources\HostelGatePasses\Pages;

use App\Filament\Resources\HostelGatePassResource;
use Filament\Resources\Pages\CreateRecord;

class CreateHostelGatePass extends CreateRecord
{
    protected static string $resource = HostelGatePassResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['student_id']) && auth()->user()?->student) {
            $data['student_id'] = auth()->user()->student->id;
        }
        return $data;
    }
}
