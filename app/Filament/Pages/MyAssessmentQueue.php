<?php

namespace App\Filament\Pages;

use App\Filament\Resources\SkillGapAssessments\SkillGapAssessmentResource;
use App\Models\VendorSkillGapAssignment;
use App\Support\SkillGapAuthorization;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

class MyAssessmentQueue extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?string $navigationLabel = 'My Students';

    protected static ?string $title = 'My Students — Assessment Queue';

    protected static ?string $slug = 'assessor';

    protected static ?int $navigationSort = -10;

    protected string $view = 'filament.pages.my-assessment-queue';

    #[Url]
    public string $activeTab = 'all';

    public static function getNavigationGroup(): ?string
    {
        return 'Skill Gap Analysis';
    }

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        return SkillGapAuthorization::hasAssignedAssessments($user)
            || SkillGapAuthorization::canAssess($user);
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return SkillGapAuthorization::hasAssignedAssessments($user)
            || SkillGapAuthorization::canAssess($user);
    }

    public function setActiveTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->resetTable();
    }

    public function getPendingCount(): int
    {
        return $this->pendingAssignmentQuery($this->baseAssignmentQuery())->count();
    }

    public function getAssessedCount(): int
    {
        return $this->assessedAssignmentQuery($this->baseAssignmentQuery())->count();
    }

    public function getAllCount(): int
    {
        return $this->baseAssignmentQuery()->count();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getTableQuery())
            ->heading(match ($this->activeTab) {
                'pending' => 'Pending for assessment',
                'assessed' => 'Assessed students',
                default => 'All assigned students',
            })
            ->description(match ($this->activeTab) {
                'pending' => 'Students released by admin for you to assess. Click Review to open the assessment form.',
                'assessed' => 'Students you have already assessed. Click Review to view or update the assessment.',
                default => 'Every student assigned to you for skill gap assessment.',
            })
            ->columns([
                TextColumn::make('vendorEmployee.name')
                    ->label('Student / Employee')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('vendorEmployee.employee_ref_no')
                    ->label('Ref. no')
                    ->searchable(),
                TextColumn::make('vendor.name')
                    ->label('Vendor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('vendorEmployee.jobRole.name')
                    ->label('Job role')
                    ->placeholder('—'),
                TextColumn::make('vendorEmployee.gate_pass_no')
                    ->label('Gate pass')
                    ->placeholder('—')
                    ->toggleable(),
                IconColumn::make('skill_gap_assessment_id')
                    ->label('Assessed by you')
                    ->boolean()
                    ->getStateUsing(fn (VendorSkillGapAssignment $record): bool => $record->isAssessedByThisAssessor())
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-clock')
                    ->trueColor('success')
                    ->falseColor('gray'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'released' => 'warning',
                        'completed' => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'draft' => 'Awaiting release',
                        'released' => 'Pending assessment',
                        'completed' => 'Completed',
                        default => $state,
                    })
                    ->visible(fn (): bool => $this->activeTab === 'all'),
                TextColumn::make('signed_at')
                    ->label('Released on')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('signedBy.name')
                    ->label('Signed by')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('skillGapAssessment.assessment_date')
                    ->label('Assessed on')
                    ->date()
                    ->placeholder('—'),
                TextColumn::make('skillGapAssessment.overall_competency')
                    ->label('Overall competency')
                    ->placeholder('—')
                    ->visible(fn (): bool => in_array($this->activeTab, ['assessed', 'all'], true)),
                IconColumn::make('skillGapAssessment.training_recommended')
                    ->label('Training recommended')
                    ->boolean()
                    ->placeholder('—')
                    ->visible(fn (): bool => in_array($this->activeTab, ['assessed', 'all'], true)),
                TextColumn::make('skillGapAssessment.status')
                    ->label('Assessment status')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'draft' => 'warning',
                        'submitted' => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'draft' => 'Draft',
                        'submitted' => 'Submitted',
                        default => '—',
                    })
                    ->placeholder('—')
                    ->visible(fn (): bool => in_array($this->activeTab, ['assessed', 'all'], true)),
                TextColumn::make('skillGapAssessment.id')
                    ->label('Assessment #')
                    ->placeholder('—')
                    ->visible(fn (): bool => in_array($this->activeTab, ['assessed', 'all'], true)),
            ])
            ->defaultSort('signed_at', 'desc')
            ->recordActions([
                Action::make('review')
                    ->label(fn (VendorSkillGapAssignment $record): string => match (true) {
                        !$record->skill_gap_assessment_id => 'Start assessment',
                        $record->skillGapAssessment?->isSubmitted() => 'View assessment',
                        default => 'Continue assessment',
                    })
                    ->icon(fn (VendorSkillGapAssignment $record): string => $record->skillGapAssessment?->isSubmitted()
                        ? 'heroicon-o-eye'
                        : 'heroicon-o-pencil-square')
                    ->color('primary')
                    ->url(fn (VendorSkillGapAssignment $record): string => $record->skill_gap_assessment_id
                        ? SkillGapAssessmentResource::getUrl('edit', ['record' => $record->skill_gap_assessment_id])
                        : SkillGapAssessmentResource::getUrl('create') . '?assignment=' . $record->id)
                    ->visible(fn (VendorSkillGapAssignment $record): bool => $record->status !== 'draft'),
            ])
            ->emptyStateHeading(match ($this->activeTab) {
                'pending' => 'No students pending for assessment',
                'assessed' => 'No assessed students yet',
                default => 'No students assigned yet',
            })
            ->emptyStateDescription(match ($this->activeTab) {
                'pending' => 'When an admin signs and releases employees for you, they will appear here.',
                'assessed' => 'Submitted assessments appear here. Drafts stay in Pending until you submit.',
                default => 'When an admin assigns you as assessor on a vendor roster, students will appear here.',
            });
    }

    protected function getTableQuery(): Builder
    {
        $query = $this->baseAssignmentQuery();

        if ($this->activeTab === 'assessed') {
            return $this->assessedAssignmentQuery($query);
        }

        if ($this->activeTab === 'pending') {
            return $this->pendingAssignmentQuery($query);
        }

        return $query;
    }

    protected function pendingAssignmentQuery(Builder $query): Builder
    {
        return $query
            ->where('status', 'released')
            ->where(function (Builder $pending): void {
                $pending
                    ->whereNull('skill_gap_assessment_id')
                    ->orWhereHas('skillGapAssessment', fn (Builder $assessment) => $assessment->where('status', 'draft'));
            });
    }

    protected function assessedAssignmentQuery(Builder $query): Builder
    {
        return $query->where(function (Builder $assessed): void {
            $assessed
                ->where('status', 'completed')
                ->orWhereHas('skillGapAssessment', fn (Builder $assessment) => $assessment->where('status', 'submitted'));
        });
    }

    protected function baseAssignmentQuery(): Builder
    {
        return VendorSkillGapAssignment::query()
            ->with(['vendor', 'vendorEmployee.jobRole', 'signedBy', 'skillGapAssessment'])
            ->where('assessor_id', auth()->id());
    }
}
