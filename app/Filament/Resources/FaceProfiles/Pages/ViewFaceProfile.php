<?php

namespace App\Filament\Resources\FaceProfiles\Pages;

use App\Filament\Pages\FaceEnrollmentStation;
use App\Filament\Resources\FaceProfileResource;
use App\Models\FaceProfile;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

class ViewFaceProfile extends ViewRecord
{
    protected static string $resource = FaceProfileResource::class;

    protected function getHeaderActions(): array
    {
        $record = $this->getRecord();
        $studentId = $record->student_id;
        $activeProfile = FaceProfile::where('student_id', $studentId)
            ->where('status', 'active')
            ->first();

        $actions = [];

        if ($activeProfile && $activeProfile->id !== $record->id) {
            $actions[] = Action::make('viewActive')
                ->label("View Active Version (v{$activeProfile->version})")
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->url(fn (): string => FaceProfileResource::getUrl('view', ['record' => $activeProfile->id]));
        }

        $actions[] = Action::make('reEnroll')
            ->label('Update / Re-Enroll Profile')
            ->icon('heroicon-o-camera')
            ->color('warning')
            ->url(fn (): string => FaceEnrollmentStation::getUrl(['student_id' => $studentId]));

        return $actions;
    }
}
