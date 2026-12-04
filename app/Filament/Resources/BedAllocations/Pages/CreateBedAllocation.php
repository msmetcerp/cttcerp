<?php

namespace App\Filament\Resources\BedAllocations\Pages;

use App\Filament\Resources\BedAllocationResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBedAllocation extends CreateRecord
{
    protected static string $resource = BedAllocationResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['allocated_by'] = auth()->id();
        return $data;
    }

    protected function afterCreate(): void
    {
        $record = $this->getRecord();
        if ($record->status === 'active') {
            $record->bed?->update(['status' => 'occupied']);
        }
    }
}
