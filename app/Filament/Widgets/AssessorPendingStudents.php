<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\MyAssessmentQueue;
use App\Filament\Resources\SkillGapAssessments\SkillGapAssessmentResource;
use App\Models\VendorSkillGapAssignment;
use App\Support\SkillGapAuthorization;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class AssessorPendingStudents extends TableWidget
{
    protected static ?int $sort = -9;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Students waiting for your assessment';

    public static function canView(): bool
    {
        $user = auth()->user();

        if (!$user || SkillGapAuthorization::isSuperAdmin($user)) {
            return false;
        }

        return VendorSkillGapAssignment::query()
            ->where('assessor_id', $user->id)
            ->where('status', 'released')
            ->whereNull('skill_gap_assessment_id')
            ->exists();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                VendorSkillGapAssignment::query()
                    ->with(['vendor', 'vendorEmployee.jobRole'])
                    ->where('assessor_id', auth()->id())
                    ->where('status', 'released')
                    ->whereNull('skill_gap_assessment_id')
                    ->orderByDesc('signed_at')
            )
            ->columns([
                TextColumn::make('vendorEmployee.name')
                    ->label('Student / Employee')
                    ->weight('bold'),
                TextColumn::make('vendorEmployee.employee_ref_no')
                    ->label('Ref. no'),
                TextColumn::make('vendor.name')
                    ->label('Vendor'),
                TextColumn::make('vendorEmployee.jobRole.name')
                    ->label('Job role')
                    ->placeholder('—'),
                TextColumn::make('signed_at')
                    ->label('Released on')
                    ->dateTime(),
            ])
            ->recordActions([
                Action::make('start')
                    ->label('Start assessment')
                    ->icon('heroicon-o-pencil-square')
                    ->color('primary')
                    ->url(fn (VendorSkillGapAssignment $record): string => SkillGapAssessmentResource::getUrl('create') . '?assignment=' . $record->id),
            ])
            ->paginated(false)
            ->headerActions([
                Action::make('viewAll')
                    ->label('Open full queue')
                    ->url(MyAssessmentQueue::getUrl(['activeTab' => 'pending'])),
            ]);
    }
}
