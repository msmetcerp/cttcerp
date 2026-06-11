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
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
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
                    ->options(fn () => SkillGapAuthorization::assessorUserOptions())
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
                    ->modalDescription('Select employees and one or more assessors. The same employee can be assigned to different assessors; each assessor assesses independently.')
                    ->schema([
                        CheckboxList::make('vendor_employee_ids')
                            ->label('Employees')
                            ->options(fn () => $this->getVendorEmployeeCheckboxOptions())
                            ->searchable()
                            ->bulkToggleable()
                            ->columns(2)
                            ->required()
                            ->minItems(1)
                            ->noSearchResultsMessage('No employees found for this vendor.'),
                        CheckboxList::make('assessor_ids')
                            ->label('Assessors')
                            ->options(fn () => SkillGapAuthorization::assessorUserOptions())
                            ->searchable()
                            ->bulkToggleable()
                            ->columns(2)
                            ->required()
                            ->minItems(1),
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

    protected function getVendorEmployeeCheckboxOptions(): array
    {
        return $this->getVendorEmployees()
            ->mapWithKeys(function (VendorEmployee $employee): array {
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

                return [$employee->id => $label];
            })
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
