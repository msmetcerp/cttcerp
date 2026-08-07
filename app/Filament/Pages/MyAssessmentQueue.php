<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\ChoosesSkillGapVendorScope;
use App\Filament\Resources\SkillGapAssessments\SkillGapAssessmentResource;
use App\Models\VendorSkillGapAssignment;
use App\Support\SkillGapAuthorization;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

class MyAssessmentQueue extends Page implements HasTable
{
    use ChoosesSkillGapVendorScope;
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?string $navigationLabel = 'My Vendor Employees';

    protected static ?string $title = 'My Vendor Employees — Assessment Queue';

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

        // Roster queue is for assigned assessors (not pure admins browsing all assessments).
        return SkillGapAuthorization::hasAssignedAssessments($user)
            || (
                ! SkillGapAuthorization::isSuperAdmin($user)
                && SkillGapAuthorization::canAssess($user)
            );
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return SkillGapAuthorization::hasAssignedAssessments($user)
            || (
                ! SkillGapAuthorization::isSuperAdmin($user)
                && SkillGapAuthorization::canAssess($user)
            )
            || SkillGapAuthorization::isSuperAdmin($user);
    }

    public function mount(): void
    {
        // Always re-prompt vendor on full page load.
        $this->resetVendorScopeSelection();
        $this->openVendorScopeModalOnMount();
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->chooseVendorHeaderAction(),
            Action::make('createBlankAssessment')
                ->label('New blank assessment')
                ->icon('heroicon-o-plus')
                ->color('primary')
                ->url(SkillGapAssessmentResource::getUrl('create'))
                ->visible(fn (): bool => SkillGapAuthorization::canCreateAssessment(auth()->user())),
            Action::make('openAssessments')
                ->label('My Assessments list')
                ->icon('heroicon-o-rectangle-stack')
                ->color('gray')
                ->url(SkillGapAssessmentResource::getUrl('index'))
                ->visible(fn (): bool => SkillGapAuthorization::isSuperAdmin(auth()->user())
                    || SkillGapAuthorization::canAssess(auth()->user())),
        ];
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

    public function getDraftCount(): int
    {
        return $this->draftAssignmentQuery($this->baseAssignmentQuery())->count();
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
                'draft' => 'Draft assessments',
                'assessed' => 'Assessed vendor employees',
                default => 'All assigned vendor employees',
            })
            ->description(match ($this->activeTab) {
                'pending' => 'Vendor employees released by admin for you to assess. Click Start assessment to begin.',
                'draft' => 'Assessments you started but not submitted yet. Click Continue assessment to resume.',
                'assessed' => 'Vendor employees you have already assessed. Click Review to view or update the assessment.',
                default => 'Every vendor employee assigned to you for skill gap assessment.',
            })
            ->columns([
                TextColumn::make('vendorEmployee.name')
                    ->label('Vendor Employee')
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
                    ->visible(fn (): bool => in_array($this->activeTab, ['draft', 'assessed', 'all'], true)),
                IconColumn::make('skillGapAssessment.training_recommended')
                    ->label('Training recommended')
                    ->boolean()
                    ->placeholder('—')
                    ->visible(fn (): bool => in_array($this->activeTab, ['draft', 'assessed', 'all'], true)),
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
                    ->visible(fn (): bool => in_array($this->activeTab, ['draft', 'assessed', 'all'], true)),
                TextColumn::make('skillGapAssessment.id')
                    ->label('Assessment #')
                    ->placeholder('—')
                    ->visible(fn (): bool => in_array($this->activeTab, ['draft', 'assessed', 'all'], true)),
            ])
            ->filters([
                SelectFilter::make('job_role_id')
                    ->label('Job role')
                    ->relationship('vendorEmployee.jobRole', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('assessment_status')
                    ->label('Assessment status')
                    ->options([
                        'none' => 'Not started',
                        'draft' => 'Draft',
                        'submitted' => 'Submitted',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'none' => $query->whereNull('skill_gap_assessment_id'),
                            'draft' => $query->whereHas('skillGapAssessment', fn (Builder $assessment) => $assessment->where('status', 'draft')),
                            'submitted' => $query->whereHas('skillGapAssessment', fn (Builder $assessment) => $assessment->where('status', 'submitted')),
                            default => $query,
                        };
                    }),
                SelectFilter::make('overall_competency')
                    ->label('Overall competency')
                    ->options([
                        'Highly Competent' => 'Highly Competent',
                        'Competent' => 'Competent',
                        'Satisfactorily Competent' => 'Satisfactorily Competent',
                        'Developing Competency' => 'Developing Competency',
                        'Needs Significant Improvement' => 'Needs Significant Improvement',
                        'NA' => 'NA',
                        'EXCELLENT' => 'EXCELLENT (legacy)',
                        'VERY GOOD' => 'VERY GOOD (legacy)',
                        'GOOD' => 'GOOD (legacy)',
                        'AVERAGE' => 'AVERAGE (legacy)',
                        'BELOW AVERAGE' => 'BELOW AVERAGE (legacy)',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['value'] ?? null),
                        fn (Builder $query): Builder => $query->whereHas(
                            'skillGapAssessment',
                            fn (Builder $assessment): Builder => $assessment->where('overall_competency', $data['value']),
                        ),
                    )),
                TernaryFilter::make('training_recommended')
                    ->label('Training recommended')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereHas(
                            'skillGapAssessment',
                            fn (Builder $assessment): Builder => $assessment->where('training_recommended', true),
                        ),
                        false: fn (Builder $query): Builder => $query->whereHas(
                            'skillGapAssessment',
                            fn (Builder $assessment): Builder => $assessment->where('training_recommended', false),
                        ),
                        blank: fn (Builder $query): Builder => $query,
                    ),
                Filter::make('assessment_date_range')
                    ->label('Assessment date')
                    ->form([
                        DatePicker::make('from')->label('From'),
                        DatePicker::make('until')->label('Until'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(
                            filled($data['from'] ?? null),
                            fn (Builder $query): Builder => $query->whereHas(
                                'skillGapAssessment',
                                fn (Builder $assessment): Builder => $assessment->whereDate('assessment_date', '>=', $data['from']),
                            ),
                        )
                        ->when(
                            filled($data['until'] ?? null),
                            fn (Builder $query): Builder => $query->whereHas(
                                'skillGapAssessment',
                                fn (Builder $assessment): Builder => $assessment->whereDate('assessment_date', '<=', $data['until']),
                            ),
                        )),
                Filter::make('submitted_date_range')
                    ->label('Submitted date')
                    ->form([
                        DatePicker::make('from')->label('From'),
                        DatePicker::make('until')->label('Until'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when(
                            filled($data['from'] ?? null),
                            fn (Builder $query): Builder => $query->whereHas(
                                'skillGapAssessment',
                                fn (Builder $assessment): Builder => $assessment->whereDate('submitted_at', '>=', $data['from']),
                            ),
                        )
                        ->when(
                            filled($data['until'] ?? null),
                            fn (Builder $query): Builder => $query->whereHas(
                                'skillGapAssessment',
                                fn (Builder $assessment): Builder => $assessment->whereDate('submitted_at', '<=', $data['until']),
                            ),
                        )),
            ])
            ->defaultSort('signed_at', 'desc')
            ->recordActions([
                Action::make('review')
                    ->label(fn (VendorSkillGapAssignment $record): string => match (true) {
                        ! $record->skill_gap_assessment_id => 'Start assessment',
                        $record->skillGapAssessment?->isSubmitted() => 'View assessment',
                        default => 'Continue assessment',
                    })
                    ->icon(fn (VendorSkillGapAssignment $record): string => $record->skillGapAssessment?->isSubmitted()
                        ? 'heroicon-o-eye'
                        : 'heroicon-o-pencil-square')
                    ->color('primary')
                    ->url(fn (VendorSkillGapAssignment $record): string => $record->skill_gap_assessment_id
                        ? SkillGapAssessmentResource::getUrl('edit', ['record' => $record->skill_gap_assessment_id])
                        : SkillGapAssessmentResource::getUrl('create').'?assignment='.$record->id)
                    ->visible(fn (VendorSkillGapAssignment $record): bool => $record->status !== 'draft'),
            ])
            ->emptyStateHeading(match (true) {
                ! $this->vendorScopeConfirmed => 'Select vendor(s) to continue',
                $this->activeTab === 'pending' => 'No vendor employees pending for assessment',
                $this->activeTab === 'draft' => 'No draft assessments yet',
                $this->activeTab === 'assessed' => 'No assessed vendor employees yet',
                default => 'No vendor employees assigned yet',
            })
            ->emptyStateDescription(match (true) {
                ! $this->vendorScopeConfirmed => 'Use Select vendors to choose All vendors or one or more companies.',
                $this->activeTab === 'pending' => 'When an admin signs and releases employees for you, they will appear here.',
                $this->activeTab === 'draft' => 'Start an assessment and save it as draft to see it here.',
                $this->activeTab === 'assessed' => 'Submitted assessments appear here. Drafts stay in Pending until you submit.',
                default => 'When an admin assigns you as assessor on a vendor roster, vendor employees will appear here.',
            });
    }

    protected function getTableQuery(): Builder
    {
        $query = $this->baseAssignmentQuery();

        if ($this->activeTab === 'assessed') {
            return $this->assessedAssignmentQuery($query);
        }

        if ($this->activeTab === 'draft') {
            return $this->draftAssignmentQuery($query);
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
            ->whereNull('skill_gap_assessment_id');
    }

    protected function draftAssignmentQuery(Builder $query): Builder
    {
        return $query
            ->where('status', 'released')
            ->whereHas('skillGapAssessment', fn (Builder $assessment) => $assessment->where('status', 'draft'));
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
        $query = VendorSkillGapAssignment::query()
            ->with(['vendor', 'vendorEmployee.jobRole', 'signedBy', 'skillGapAssessment']);

        $user = auth()->user();

        if (SkillGapAuthorization::isSuperAdmin($user)) {
            // Admin can inspect any roster; still vendor-scoped via modal.
        } else {
            $query->where('assessor_id', $user->id);
        }

        return $this->applyVendorScopeToAssignmentQuery($query);
    }
}
