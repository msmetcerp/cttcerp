<?php

namespace App\Filament\Resources\BedAllocations\Pages;

use App\Filament\Resources\BedAllocationResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBedAllocation extends EditRecord
{
    protected static string $resource = BedAllocationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();
        if (in_array($record->status, ['vacated', 'transferred', 'cancelled'])) {
            $record->bed?->update(['status' => 'available']);
        } elseif ($record->status === 'active') {
            $record->bed?->update(['status' => 'occupied']);
        }
    }
}
