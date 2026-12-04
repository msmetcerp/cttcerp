<?php

namespace App\Filament\Resources\FaceProfiles\Pages;

use App\Filament\Pages\FaceEnrollmentStation;
use App\Filament\Resources\FaceProfileResource;
use App\Models\FaceProfile;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ListFaceProfiles extends ListRecords
{
    protected static string $resource = FaceProfileResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('openEnrollmentStation')
                ->label('New Face Enrollment')
                ->icon('heroicon-o-camera')
                ->url(fn (): string => FaceEnrollmentStation::getUrl()),
        ];
    }

    public function getDefaultActiveTab(): string | int | null
    {
        return 'latest';
    }

    public function getTabs(): array
    {
        return [
            'latest' => Tab::make('Latest Per Student')
                ->badge(FaceProfile::distinct('student_id')->count('student_id'))
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('face_profiles.id', function ($sub) {
                    $sub->select(DB::raw('MAX(id)'))
                        ->from('face_profiles')
                        ->groupBy('student_id');
                })),

            'active' => Tab::make('Active Only')
                ->badge(FaceProfile::where('status', 'active')->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('face_profiles.status', 'active')),

            'all' => Tab::make('All Historical Versions')
                ->badge(FaceProfile::count()),
        ];
    }
}
