<?php

namespace App\Filament\Resources\Vendors\RelationManagers;

use App\Models\User;
use App\Models\VendorEmployee;
use App\Models\VendorSkillGapAssignment;
use App\Support\SkillGapAuthorization;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SkillGapAssignmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'skillGapAssignments';

    protected static ?string $title = 'Assessment Roster';

    protected static ?string $modelLabel = 'assignment';

    public static function canViewForRecord($ownerRecord, string $pageClass): bool
    {
        return SkillGapAuthorization::canManageAssignments(auth()->user());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('vendor_employee_id')
                    ->label('Employee')
                    ->options(fn () => $this->getVendorEmployeeOptions())
                    ->searchable()
                    ->required()
                    ->disabled(fn (?VendorSkillGapAssignment $record) => $record !== null),
                Select::make('assessor_id')
                    ->label('Assessor')
                    ->options(function (?VendorSkillGapAssignment $record): array {
                        $options = SkillGapAuthorization::assessorUserOptions();

                        if ($record?->assessor_id && ! array_key_exists($record->assessor_id, $options)) {
                            $options[$record->assessor_id] = $record->assessor?->name ?? "User #{$record->assessor_id}";
                        }

                        return $options;
                    })
                    ->searchable()
                    ->required()
                    ->rule(function (?VendorSkillGapAssignment $record) {
                        return function (string $attribute, mixed $value, \Closure $fail) use ($record): void {
                            if (!$record) {
                                return;
                            }

                            $duplicate = VendorSkillGapAssignment::query()
                                ->where('vendor_employee_id', $record->vendor_employee_id)
                                ->where('assessor_id', $value)
                                ->whereKeyNot($record->getKey())
                                ->exists();

                            if ($duplicate) {
                                $fail('This employee is already assigned to the selected assessor.');
                            }
                        };
                    }),
                Textarea::make('admin_notes')
                    ->label('Admin notes')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('vendorEmployee.name')
                    ->label('Employee')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('vendorEmployee.employee_ref_no')
                    ->label('Ref. No')
                    ->toggleable(),
                TextColumn::make('vendorEmployee.jobRole.name')
                    ->label('Job role')
                    ->toggleable(),
                TextColumn::make('assessor.name')
                    ->label('Assessor')
                    ->searchable(),
                IconColumn::make('skill_gap_assessment_id')
                    ->label('Assessed by this assessor')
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
                        'draft' => 'Draft',
                        'released' => 'Released',
                        'completed' => 'Completed',
                        default => $state,
                    }),
                TextColumn::make('signedBy.name')
                    ->label('Signed by')
                    ->placeholder('—'),
                TextColumn::make('signed_at')
                    ->label('Signed at')
                    ->dateTime()
                    ->placeholder('—'),
                TextColumn::make('skillGapAssessment.id')
                    ->label('Assessment #')
                    ->placeholder('—'),
            ])
            ->defaultSort('vendorEmployee.name')
            ->headerActions([
                Action::make('createAssignments')
                    ->label('Add employees to roster')
                    ->icon('heroicon-o-user-plus')
                    ->modalHeading('Create assignments')
                    ->modalDescription('Filter the lists below, tick employees and assessors, and use Select all for bulk batches. Each employee × assessor creates one roster row.')
                    ->modalWidth('5xl')
                    ->schema([
                        View::make('filament.resources.vendors.components.roster-picker-styles'),
                        Section::make('Employees to assign')
                            ->description('All vendor employees appear below. Narrow with filters, then check names or use Select all on the visible batch.')
                            ->schema([
                                Grid::make(3)
                                    ->schema([
                                        TextInput::make('employee_filter_search')
                                            ->label('Search')
                                            ->placeholder('Name or ref. no.')
                                            ->live(debounce: 300)
                                            ->dehydrated(false),
                                        Select::make('employee_filter_job_role_id')
                                            ->label('Job role')
                                            ->placeholder('All job roles')
                                            ->options(fn (): array => $this->getVendorEmployeeJobRoleOptions())
                                            ->live()
                                            ->dehydrated(false),
                                        Select::make('employee_filter_roster')
                                            ->label('Roster status')
                                            ->options([
                                                'all' => 'All employees',
                                                'unassigned' => 'Not on any roster',
                                                'assigned' => 'Already on a roster',
                                            ])
                                            ->default('all')
                                            ->live()
                                            ->dehydrated(false),
                                    ])
                                    ->extraAttributes(['class' => 'sga-roster-filter-grid']),
                                Text::make(function (Get $get): string {
                                    return $this->formatSelectionSummary(
                                        ids: $get('vendor_employee_ids') ?? [],
                                        labelResolver: fn (array $ids): array => $this->labelVendorEmployees($ids),
                                        emptyText: 'No employees selected yet. Check names in the list below or use Select all.',
                                    );
                                })
                                    ->extraAttributes(fn (Get $get): array => [
                                        'class' => ($get('vendor_employee_ids') ?? []) === []
                                            ? 'sga-roster-summary sga-roster-summary--muted'
                                            : 'sga-roster-summary',
                                    ]),
                                CheckboxList::make('vendor_employee_ids')
                                    ->label('Available employees')
                                    ->options(function (Get $get): array {
                                        return $this->getFilteredVendorEmployeeCheckboxOptions(
                                            search: (string) ($get('employee_filter_search') ?? ''),
                                            jobRoleId: $get('employee_filter_job_role_id'),
                                            rosterFilter: (string) ($get('employee_filter_roster') ?? 'all'),
                                        );
                                    })
                                    ->searchable()
                                    ->bulkToggleable()
                                    ->columns(1)
                                    ->live()
                                    ->extraAttributes(['class' => 'sga-roster-checkbox-scroll sga-roster-checkbox-scroll--employees'])
                                    ->noSearchResultsMessage('No employees match the current filters.')
                                    ->helperText('Scroll inside the list for more rows. Select all applies to the employees currently visible after filters/search.')
                                    ->required(),
                            ]),
                        Section::make('Assessors')
                            ->description('Nominated assessors and faculty only. Use search and Select all to pick a batch at once.')
                            ->schema([
                                TextInput::make('assessor_filter_search')
                                    ->label('Search assessor')
                                    ->placeholder('Filter by name')
                                    ->live(debounce: 300)
                                    ->dehydrated(false),
                                Text::make(function (Get $get): string {
                                    return $this->formatSelectionSummary(
                                        ids: $get('assessor_ids') ?? [],
                                        labelResolver: fn (array $ids): array => $this->labelAssessors($ids),
                                        emptyText: 'No assessors selected yet. Check names below or use Select all.',
                                    );
                                })
                                    ->extraAttributes(fn (Get $get): array => [
                                        'class' => ($get('assessor_ids') ?? []) === []
                                            ? 'sga-roster-summary sga-roster-summary--muted'
                                            : 'sga-roster-summary',
                                    ]),
                                CheckboxList::make('assessor_ids')
                                    ->label('Available assessors')
                                    ->options(function (Get $get): array {
                                        return $this->getFilteredAssessorOptions(
                                            search: (string) ($get('assessor_filter_search') ?? ''),
                                        );
                                    })
                                    ->searchable()
                                    ->bulkToggleable()
                                    ->columns(2)
                                    ->live()
                                    ->extraAttributes(['class' => 'sga-roster-checkbox-scroll sga-roster-checkbox-scroll--assessors'])
                                    ->noSearchResultsMessage('No assessors match the current search.')
                                    ->helperText('Selected assessors stay checked here. Select all applies to the visible assessor list.')
                                    ->required(),
                            ]),
                        Text::make(function (Get $get): string {
                            $employeeCount = count($get('vendor_employee_ids') ?? []);
                            $assessorCount = count($get('assessor_ids') ?? []);

                            if ($employeeCount === 0 || $assessorCount === 0) {
                                return 'Choose at least one employee and one assessor to preview how many roster rows will be created.';
                            }

                            return sprintf(
                                'Ready to create up to %d roster row(s) (%d employee(s) × %d assessor(s)). Existing pairs are skipped automatically.',
                                $employeeCount * $assessorCount,
                                $employeeCount,
                                $assessorCount,
                            );
                        })
                            ->extraAttributes(['class' => 'sga-roster-summary sga-roster-summary--success']),
                        Textarea::make('admin_notes')
                            ->label('Admin notes')
                            ->rows(2)
                            ->columnSpanFull(),
                    ])
                    ->action(function (array $data): void {
                        $vendorId = $this->getOwnerRecord()->getKey();
                        $created = 0;
                        $skipped = 0;
                        $assessorIds = array_unique($data['assessor_ids'] ?? []);

                        foreach ($data['vendor_employee_ids'] as $employeeId) {
                            foreach ($assessorIds as $assessorId) {
                                if (VendorSkillGapAssignment::query()
                                    ->where('vendor_employee_id', $employeeId)
                                    ->where('assessor_id', $assessorId)
                                    ->exists()
                                ) {
                                    $skipped++;
                                    continue;
                                }

                                VendorSkillGapAssignment::create([
                                    'vendor_id' => $vendorId,
                                    'vendor_employee_id' => $employeeId,
                                    'assessor_id' => $assessorId,
                                    'assigned_by' => auth()->id(),
                                    'status' => 'draft',
                                    'admin_notes' => $data['admin_notes'] ?? null,
                                ]);

                                $created++;
                            }
                        }

                        if ($created > 0 && $assessorIds !== []) {
                            User::query()
                                ->whereIn('id', $assessorIds)
                                ->each(fn (User $assessor) => SkillGapAuthorization::ensureAssessorPanelAccess($assessor));
                        }

                        if ($created === 0) {
                            Notification::make()
                                ->title('No assignments created')
                                ->body($skipped > 0
                                    ? 'All selected employee–assessor pairs already exist on the roster.'
                                    : 'Please select at least one employee and one assessor.')
                                ->warning()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->title("Created {$created} assignment(s)")
                            ->body($skipped > 0 ? "{$skipped} skipped (employee already assigned to that assessor)." : null)
                            ->success()
                            ->send();
                    }),
                Action::make('releaseAll')
                    ->label('Sign & release all')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Sign and release roster to assessors?')
                    ->modalDescription('Assessors will see these employees in their assessment queue.')
                    ->action(fn () => $this->releaseAssignments(
                        VendorSkillGapAssignment::query()
                            ->where('vendor_id', $this->getOwnerRecord()->getKey())
                            ->where('status', 'draft')
                            ->pluck('id')
                            ->all()
                    )),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (VendorSkillGapAssignment $record) => $record->status === 'draft'),
                Action::make('release')
                    ->label('Sign & release')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (VendorSkillGapAssignment $record) => $record->status === 'draft')
                    ->action(fn (VendorSkillGapAssignment $record) => $this->releaseAssignments([$record->id])),
                DeleteAction::make()
                    ->visible(fn (VendorSkillGapAssignment $record) => in_array($record->status, ['draft', 'released'], true) && $record->skill_gap_assessment_id === null),
            ])
            ->toolbarActions([
                BulkAction::make('releaseSelected')
                    ->label('Sign & release selected')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(fn ($records) => $this->releaseAssignments($records->pluck('id')->all())),
                DeleteBulkAction::make()
                    ->visible(fn () => SkillGapAuthorization::isSuperAdmin(auth()->user())),
            ]);
    }

    protected function getVendorEmployees(): \Illuminate\Support\Collection
    {
        $vendorId = $this->getOwnerRecord()->getKey();

        return VendorEmployee::query()
            ->with(['jobRole', 'skillGapAssignments.assessor'])
            ->where('vendor_id', $vendorId)
            ->orderBy('name')
            ->get();
    }

    protected function getVendorEmployeeOptions(): array
    {
        return $this->getVendorEmployees()
            ->pluck('name', 'id')
            ->all();
    }

    protected function formatVendorEmployeeLabel(VendorEmployee $employee): string
    {
        $label = $employee->name;

        if ($employee->employee_ref_no) {
            $label .= ' (' . $employee->employee_ref_no . ')';
        }

        if ($employee->jobRole?->name) {
            $label .= ' — ' . $employee->jobRole->name;
        }

        $activeAssessors = $employee->skillGapAssignments
            ->whereIn('status', ['draft', 'released'])
            ->pluck('assessor.name')
            ->filter()
            ->unique()
            ->values();

        if ($activeAssessors->isNotEmpty()) {
            $label .= ' · active: ' . $activeAssessors->implode(', ');
        }

        return $label;
    }

    protected function getVendorEmployeeJobRoleOptions(): array
    {
        return $this->getVendorEmployees()
            ->filter(fn (VendorEmployee $employee): bool => filled($employee->job_role_id) && filled($employee->jobRole?->name))
            ->mapWithKeys(fn (VendorEmployee $employee): array => [
                $employee->job_role_id => $employee->jobRole->name,
            ])
            ->sort()
            ->all();
    }

    protected function getFilteredVendorEmployeeCheckboxOptions(
        string $search = '',
        mixed $jobRoleId = null,
        string $rosterFilter = 'all',
    ): array {
        $search = mb_strtolower(trim($search));
        $jobRoleId = filled($jobRoleId) ? (int) $jobRoleId : null;

        return $this->getVendorEmployees()
            ->filter(function (VendorEmployee $employee) use ($search, $jobRoleId, $rosterFilter): bool {
                if ($jobRoleId && (int) $employee->job_role_id !== $jobRoleId) {
                    return false;
                }

                if ($search !== '') {
                    $haystack = mb_strtolower(trim($employee->name . ' ' . ($employee->employee_ref_no ?? '')));

                    if (! str_contains($haystack, $search)) {
                        return false;
                    }
                }

                $activeAssignments = $employee->skillGapAssignments
                    ->whereIn('status', ['draft', 'released']);

                return match ($rosterFilter) {
                    'unassigned' => $activeAssignments->isEmpty(),
                    'assigned' => $activeAssignments->isNotEmpty(),
                    default => true,
                };
            })
            ->mapWithKeys(fn (VendorEmployee $employee): array => [
                $employee->id => $this->formatVendorEmployeeLabel($employee),
            ])
            ->all();
    }

    protected function getFilteredAssessorOptions(string $search = ''): array
    {
        $search = mb_strtolower(trim($search));
        $options = SkillGapAuthorization::assessorUserOptions();

        if ($search === '') {
            return $options;
        }

        return array_filter(
            $options,
            fn (string $label): bool => str_contains(mb_strtolower($label), $search),
        );
    }

    /** @param  list<int|string>  $ids */
    protected function labelAssessors(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return User::query()
            ->whereIn('id', $ids)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * @param  list<int|string>  $ids
     * @param  callable(list<int|string>): array<int|string, string>  $labelResolver
     */
    protected function formatSelectionSummary(array $ids, callable $labelResolver, string $emptyText): string
    {
        $ids = array_values(array_filter($ids, fn ($id): bool => filled($id)));

        if ($ids === []) {
            return $emptyText;
        }

        $labels = array_values($labelResolver($ids));
        $count = count($labels);
        $preview = array_slice($labels, 0, 8);
        $summary = implode('; ', $preview);

        if ($count > 8) {
            $summary .= '; +' . ($count - 8) . ' more';
        }

        return "{$count} selected: {$summary}";
    }

    /** @param  list<int|string>  $values */
    protected function labelVendorEmployees(array $values): array
    {
        if ($values === []) {
            return [];
        }

        return VendorEmployee::query()
            ->with(['jobRole', 'skillGapAssignments.assessor'])
            ->where('vendor_id', $this->getOwnerRecord()->getKey())
            ->whereIn('id', $values)
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (VendorEmployee $employee): array => [
                $employee->id => $this->formatVendorEmployeeLabel($employee),
            ])
            ->all();
    }

    protected function releaseAssignments(array $ids): void
    {
        if ($ids === []) {
            Notification::make()
                ->title('No draft assignments to release')
                ->warning()
                ->send();

            return;
        }

        $assignments = VendorSkillGapAssignment::query()
            ->whereIn('id', $ids)
            ->where('status', 'draft')
            ->get();

        $count = $assignments->count();

        if ($count === 0) {
            Notification::make()
                ->title('No draft assignments to release')
                ->warning()
                ->send();

            return;
        }

        VendorSkillGapAssignment::query()
            ->whereIn('id', $assignments->pluck('id'))
            ->update([
                'status' => 'released',
                'signed_by' => auth()->id(),
                'signed_at' => now(),
            ]);

        User::query()
            ->whereIn('id', $assignments->pluck('assessor_id')->unique())
            ->each(fn (User $assessor) => SkillGapAuthorization::ensureAssessorPanelAccess($assessor));

        Notification::make()
            ->title("Released {$count} assignment(s) to assessors")
            ->success()
            ->send();
    }
}
