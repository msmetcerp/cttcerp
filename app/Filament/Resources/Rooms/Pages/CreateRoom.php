<?php

namespace App\Filament\Resources\Rooms\Pages;

use App\Filament\Resources\Rooms\RoomResource;
use Filament\Resources\Pages\CreateRecord;

class CreateRoom extends CreateRecord
{
    protected static string $resource = RoomResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Remove virtual staff fields before creating the room record
        unset($data['lab_incharge_ids'], $data['main_faculty_ids'], $data['assistant_faculty_ids']);
        return $data;
    }

    protected function afterCreate(): void
    {
        $this->syncRoomStaff($this->record);
    }

    private function syncRoomStaff($room): void
    {
        $data = $this->form->getState();

        $syncData = [];

        foreach ($data['lab_incharge_ids'] ?? [] as $employeeId) {
            $syncData[] = ['employee_id' => $employeeId, 'role' => 'lab_incharge'];
        }
        foreach ($data['main_faculty_ids'] ?? [] as $employeeId) {
            $syncData[] = ['employee_id' => $employeeId, 'role' => 'main_faculty'];
        }
        foreach ($data['assistant_faculty_ids'] ?? [] as $employeeId) {
            $syncData[] = ['employee_id' => $employeeId, 'role' => 'assistant_faculty'];
        }

        // Delete all existing staff and re-insert
        $room->allStaff()->detach();

        foreach ($syncData as $row) {
            $room->allStaff()->attach($row['employee_id'], ['role' => $row['role']]);
        }
    }
}
