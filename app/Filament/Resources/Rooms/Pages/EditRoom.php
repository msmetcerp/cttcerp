<?php

namespace App\Filament\Resources\Rooms\Pages;

use App\Filament\Resources\Rooms\RoomResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRoom extends EditRecord
{
    protected static string $resource = RoomResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Pre-fill the virtual staff fields from the pivot table
        $room = $this->record;
        $data['lab_incharge_ids']       = $room->labIncharges()->pluck('employees.id')->toArray();
        $data['main_faculty_ids']       = $room->mainFaculties()->pluck('employees.id')->toArray();
        $data['assistant_faculty_ids']  = $room->assistantFaculties()->pluck('employees.id')->toArray();
        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Remove virtual staff fields before saving the room record
        unset($data['lab_incharge_ids'], $data['main_faculty_ids'], $data['assistant_faculty_ids']);
        return $data;
    }

    protected function afterSave(): void
    {
        $this->syncRoomStaff($this->record);
    }

    private function syncRoomStaff($room): void
    {
        $data = $this->form->getState();

        // Clear all existing staff
        $room->allStaff()->detach();

        foreach ($data['lab_incharge_ids'] ?? [] as $employeeId) {
            $room->allStaff()->attach($employeeId, ['role' => 'lab_incharge']);
        }
        foreach ($data['main_faculty_ids'] ?? [] as $employeeId) {
            $room->allStaff()->attach($employeeId, ['role' => 'main_faculty']);
        }
        foreach ($data['assistant_faculty_ids'] ?? [] as $employeeId) {
            $room->allStaff()->attach($employeeId, ['role' => 'assistant_faculty']);
        }
    }
}
