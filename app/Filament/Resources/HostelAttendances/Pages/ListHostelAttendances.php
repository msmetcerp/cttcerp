<?php

namespace App\Filament\Resources\HostelAttendances\Pages;

use App\Filament\Resources\HostelAttendanceResource;
use App\Models\BedAllocation;
use App\Models\HostelAttendance;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListHostelAttendances extends ListRecords
{
    protected static string $resource = HostelAttendanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('markAllPresentToday')
                ->label('Mark Active Residents Present Today')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->action(function () {
                    $user = auth()->user();
                    $today = today()->toDateString();

                    $allocQuery = BedAllocation::where('status', 'active');
                    if ($user && $user->hasRole('hostel_warden')) {
                        $allocQuery->whereHas('bed.room.floor.building', fn ($b) => $b->where('warden_id', $user->id));
                    }

                    $allocations = $allocQuery->get();
                    $created = 0;

                    foreach ($allocations as $alloc) {
                        $exists = HostelAttendance::where('bed_allocation_id', $alloc->id)
                            ->where('date', $today)
                            ->exists();

                        if (! $exists) {
                            HostelAttendance::create([
                                'bed_allocation_id' => $alloc->id,
                                'student_id' => $alloc->student_id,
                                'date' => $today,
                                'status' => 'present',
                                'verified_by_warden_id' => $user?->id,
                                'remarks' => 'Bulk roll call marked present',
                            ]);
                            $created++;
                        }
                    }

                    Notification::make()
                        ->title("Recorded attendance for {$created} residents for today.")
                        ->success()
                        ->send();
                }),
        ];
    }
}
