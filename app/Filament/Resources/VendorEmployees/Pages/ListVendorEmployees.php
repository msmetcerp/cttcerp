<?php

namespace App\Filament\Resources\VendorEmployees\Pages;

use App\Exports\VendorEmployeeDomainMarksTemplateExport;
use App\Exports\VendorEmployeeIdUpdateResultExport;
use App\Exports\VendorEmployeeIdUpdateTemplateExport;
use App\Exports\VendorEmployeesTemplateExport;
use App\Filament\Resources\VendorEmployees\VendorEmployeeResource;
use App\Imports\VendorEmployeeDomainMarksImport;
use App\Imports\VendorEmployeeIdUpdateImport;
use App\Imports\VendorEmployeesImport;
use App\Models\JobRole;
use App\Models\Vendor;
use App\Support\JobRoleBulkMarksHelper;
use App\Support\SkillGapAuthorization;
use App\Support\VendorDomainMarksHelper;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Actions as SchemaActions;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class ListVendorEmployees extends ListRecords
{
    protected static string $resource = VendorEmployeeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                CreateAction::make()
                    ->label('New vendor employee'),

                Action::make('downloadTemplate')
                    ->label('Download Excel Template')
                    ->icon('heroicon-o-document-arrow-down')
                    ->visible(fn() => $this->canImportEmployees())
                    ->action(fn() => Excel::download(
                        new VendorEmployeesTemplateExport(),
                        'vendor-employees-template.xlsx'
                    )),

                Action::make('importExcel')
                    ->label('Bulk Excel Upload')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->visible(fn() => $this->canImportEmployees())
                    ->modalHeading('Bulk upload vendor employees')
                    ->modalDescription('Upload an Excel file (.xlsx, .xls, or .csv). Use the template for correct column headers. Employee ID and Name are required. Rows whose Employee ID is repeated in the file or already exists in the system are reported as duplicates and skipped.')
                    ->schema([
                        FileUpload::make('file')
                            ->label('Excel file')
                            ->disk('local')
                            ->directory('vendor-employee-imports')
                            ->acceptedFileTypes([
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'application/vnd.ms-excel',
                                'text/csv',
                                'text/plain',
                            ])
                            ->required()
                            ->maxSize(10240),
                    ])
                    ->action(function (array $data): void {
                        $path = Storage::disk('local')->path($data['file']);

                        $import = new VendorEmployeesImport();

                        try {
                            Excel::import($import, $path);
                        } catch (\Throwable $exception) {
                            Storage::disk('local')->delete($data['file']);

                            Notification::make()
                                ->title('Import failed')
                                ->body($exception->getMessage())
                                ->danger()
                                ->send();

                            return;
                        }

                        Storage::disk('local')->delete($data['file']);

                        $body = "Created: {$import->created}, Skipped: {$import->skipped}.";

                        if ($import->duplicates !== []) {
                            $count = count($import->duplicates);
                            $body .= "\n\n{$count} duplicate(s) found (not imported):\n"
                                . implode("\n", array_slice($import->duplicates, 0, 15));

                            if ($count > 15) {
                                $body .= "\n...and " . ($count - 15) . ' more.';
                            }
                        }

                        if ($import->errors !== []) {
                            $body .= "\n\nOther issues:\n" . implode("\n", array_slice($import->errors, 0, 10));

                            if (count($import->errors) > 10) {
                                $body .= "\n...and " . (count($import->errors) - 10) . ' more.';
                            }
                        }

                        $hasIssues = $import->duplicates !== [] || $import->errors !== [];

                        $notification = Notification::make()
                            ->title($import->duplicates !== [] ? 'Import completed — duplicates found' : 'Import completed')
                            ->body($body);

                        if ($hasIssues) {
                            $notification->warning()->persistent();
                        } else {
                            $notification->success();
                        }

                        $notification->send();
                    }),

                Action::make('bulkUploadDomainMarks')
                    ->label('Bulk Domain Marks Upload')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->visible(fn () => $this->canImportEmployees())
                    ->modalHeading('Bulk upload domain marks')
                    ->modalDescription('Select a vendor and download the domain marks Excel template. Each Assessment Criteria has Full Mark, Pass Mark, and a blank Secured Mark column to fill in. Upload the completed sheet to update each employee\'s latest skill gap assessment.')
                    ->modalSubmitActionLabel('Upload & Update Domain Marks')
                    ->schema([
                        Select::make('vendor_id')
                            ->label('Vendor')
                            ->options(fn () => Vendor::query()->orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->required()
                            ->live()
                            ->afterStateUpdated(fn ($set) => $set('job_role_id', null))
                            ->helperText(function ($get): string {
                                $vendorId = $get('vendor_id');

                                if (blank($vendorId)) {
                                    return 'Choose a vendor to auto-detect its Job Role and download the template.';
                                }

                                $selectedRoleId = filled($get('job_role_id')) ? (int) $get('job_role_id') : null;
                                $jobRole = $selectedRoleId
                                    ? JobRole::query()->find($selectedRoleId)
                                    : VendorDomainMarksHelper::resolveJobRoleForVendor((int) $vendorId);

                                if (! $jobRole) {
                                    return 'No job role could be detected for this vendor\'s employees or assessments.';
                                }

                                $criteriaCount = VendorDomainMarksHelper::orderedCriteriaForJobRole($jobRole)->count();

                                return $selectedRoleId
                                    ? "Selected Job Role: {$jobRole->name} ({$criteriaCount} assessment criteria)."
                                    : "Default template Job Role: {$jobRole->name} ({$criteriaCount} criteria). Columns map by category slot across all job roles.";
                            }),

                        Select::make('job_role_id')
                            ->label('Job Role (optional)')
                            ->options(function ($get): array {
                                $vendorId = $get('vendor_id');

                                if (blank($vendorId)) {
                                    return [];
                                }

                                return JobRoleBulkMarksHelper::resolveJobRolesForVendor((int) $vendorId)
                                    ->pluck('name', 'id')
                                    ->all();
                            })
                            ->placeholder('All job roles (map by 4x4 category slots)')
                            ->searchable()
                            ->live()
                            ->disabled(fn ($get): bool => blank($get('vendor_id')))
                            ->helperText('Leave blank to export all vendor employees (each 4-criteria block maps to the corresponding Skill Category on every employee\'s Job Role), or pick a specific Job Role.'),

                        SchemaActions::make([
                            Action::make('downloadDomainMarksTemplate')
                                ->label('Download Excel Template')
                                ->icon('heroicon-o-document-arrow-down')
                                ->color('info')
                                ->disabled(fn ($get): bool => blank($get('vendor_id')))
                                ->action(function ($get) {
                                    $vendorId = $get('vendor_id');

                                    if (blank($vendorId)) {
                                        Notification::make()
                                            ->title('Select a vendor first')
                                            ->warning()
                                            ->send();

                                        return null;
                                    }

                                    $vendor = Vendor::query()->find((int) $vendorId);

                                    if (! $vendor) {
                                        Notification::make()
                                            ->title('Selected vendor not found')
                                            ->danger()
                                            ->send();

                                        return null;
                                    }

                                    $selectedRoleId = filled($get('job_role_id')) ? (int) $get('job_role_id') : null;
                                    $jobRole = $selectedRoleId
                                        ? JobRole::query()->find($selectedRoleId)
                                        : VendorDomainMarksHelper::resolveJobRoleForVendor($vendor->id);

                                    if (! $jobRole) {
                                        Notification::make()
                                            ->title('No Job Role detected')
                                            ->body('Could not auto-detect a Job Role from this vendor\'s employees or assessments.')
                                            ->warning()
                                            ->send();

                                        return null;
                                    }

                                    if (VendorDomainMarksHelper::orderedCriteriaForJobRole($jobRole)->isEmpty()) {
                                        Notification::make()
                                            ->title('No assessment criteria found')
                                            ->body("The Job Role \"{$jobRole->name}\" has no assessment criteria attached.")
                                            ->warning()
                                            ->send();

                                        return null;
                                    }

                                    $suffix = $selectedRoleId ? '-' . Str::slug($jobRole->name) : '';

                                    return Excel::download(
                                        new VendorEmployeeDomainMarksTemplateExport($vendor, $jobRole, filterByJobRole: $selectedRoleId !== null),
                                        'domain-marks-template-' . Str::slug($vendor->name) . $suffix . '.xlsx'
                                    );
                                }),
                        ]),

                        FileUpload::make('file')
                            ->label('Completed Excel file')
                            ->disk('local')
                            ->directory('vendor-domain-marks-imports')
                            ->acceptedFileTypes([
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'application/vnd.ms-excel',
                                'text/csv',
                                'text/plain',
                            ])
                            ->required()
                            ->maxSize(10240),
                    ])
                    ->action(function (array $data): void {
                        $vendorId = (int) ($data['vendor_id'] ?? 0);
                        $path = Storage::disk('local')->path($data['file']);

                        $selectedRoleId = filled($data['job_role_id'] ?? null) ? (int) $data['job_role_id'] : null;
                        $selectedRole = $selectedRoleId ? JobRole::query()->find($selectedRoleId) : null;

                        $import = new VendorEmployeeDomainMarksImport(
                            vendorId: $vendorId,
                            defaultJobRole: $selectedRole,
                            actor: auth()->user(),
                        );

                        try {
                            Excel::import($import, $path);
                        } catch (\Throwable $exception) {
                            Storage::disk('local')->delete($data['file']);

                            Notification::make()
                                ->title('Domain marks import failed')
                                ->body($exception->getMessage())
                                ->danger()
                                ->send();

                            return;
                        }

                        Storage::disk('local')->delete($data['file']);

                        $body = "Updated: {$import->updated}, Unchanged: {$import->unchanged}, Skipped: {$import->skipped}.";

                        $sections = [
                            'Not found / No assessment' => $import->notFound,
                            'Issues' => $import->errors,
                        ];

                        foreach ($sections as $heading => $items) {
                            if ($items === []) {
                                continue;
                            }

                            $count = count($items);
                            $body .= "\n\n{$heading} ({$count}):\n" . implode("\n", array_slice($items, 0, 10));

                            if ($count > 10) {
                                $body .= "\n...and " . ($count - 10) . ' more.';
                            }
                        }

                        $hasIssues = $import->notFound !== [] || $import->errors !== [];

                        $notification = Notification::make()
                            ->title($hasIssues ? 'Domain marks import completed with issues' : 'Domain marks updated')
                            ->body($body);

                        if ($hasIssues) {
                            $notification->warning()->persistent();
                        } else {
                            $notification->success();
                        }

                        $notification->send();
                    }),

                Action::make('downloadIdUpdateTemplate')
                    ->label('Download ID Update Template')
                    ->icon('heroicon-o-document-arrow-down')
                    ->visible(fn() => $this->canImportEmployees())
                    ->action(fn() => Excel::download(
                        new VendorEmployeeIdUpdateTemplateExport(),
                        'employee-id-update-template.xlsx'
                    )),

                Action::make('bulkUpdateEmployeeIds')
                    ->label('Bulk Update Employee IDs')
                    ->icon('heroicon-o-identification')
                    ->visible(fn() => $this->canImportEmployees())
                    ->modalHeading('Bulk update Employee IDs')
                    ->modalDescription('Upload an Excel file with columns: name, employee_id. Employees are matched by name and their Employee ID is updated. Optionally choose a vendor below to update only that vendor\'s employees — any matched employee not under that vendor will be moved to it.')
                    ->schema([
                        Select::make('vendor_id')
                            ->label('Vendor (optional)')
                            ->options(fn() => Vendor::query()->orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->placeholder('All vendors')
                            ->helperText('When selected, only this vendor\'s employees are updated, and matched employees from other vendors are reassigned to it.'),

                        FileUpload::make('file')
                            ->label('Excel file')
                            ->disk('local')
                            ->directory('vendor-employee-imports')
                            ->acceptedFileTypes([
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'application/vnd.ms-excel',
                                'text/csv',
                                'text/plain',
                            ])
                            ->required()
                            ->maxSize(10240),
                    ])
                    ->action(function (array $data) {
                        $path = Storage::disk('local')->path($data['file']);

                        $import = new VendorEmployeeIdUpdateImport(
                            isset($data['vendor_id']) ? (int) $data['vendor_id'] : null
                        );

                        try {
                            Excel::import($import, $path);
                        } catch (\Throwable $exception) {
                            Storage::disk('local')->delete($data['file']);

                            Notification::make()
                                ->title('Update failed')
                                ->body($exception->getMessage())
                                ->danger()
                                ->send();

                            return null;
                        }

                        Storage::disk('local')->delete($data['file']);

                        $body = "Updated: {$import->updated}, Unchanged: {$import->unchanged}, Skipped: {$import->skipped}.";

                        if ($import->vendorReassigned > 0) {
                            $body .= " Reassigned to chosen vendor: {$import->vendorReassigned}.";
                        }

                        $sections = [
                            'Not found' => $import->notFound,
                            'Ambiguous names' => $import->ambiguous,
                            'ID conflicts' => $import->conflicts,
                            'Other issues' => $import->errors,
                        ];

                        foreach ($sections as $heading => $items) {
                            if ($items === []) {
                                continue;
                            }

                            $count = count($items);
                            $body .= "\n\n{$heading} ({$count}):\n" . implode("\n", array_slice($items, 0, 10));

                            if ($count > 10) {
                                $body .= "\n...and " . ($count - 10) . ' more.';
                            }
                        }

                        $hasIssues = $import->notFound !== []
                            || $import->ambiguous !== []
                            || $import->conflicts !== []
                            || $import->errors !== [];

                        $notification = Notification::make()
                            ->title($hasIssues ? 'Update completed with issues' : 'Employee IDs updated')
                            ->body($body);

                        if ($hasIssues) {
                            $notification->warning()->persistent();
                        } else {
                            $notification->success();
                        }

                        $notification->send();

                        return Excel::download(
                            new VendorEmployeeIdUpdateResultExport($import->results),
                            'employee-id-update-result-' . now()->format('Y-m-d_His') . '.xlsx'
                        );
                    }),

                Action::make('exportEmployeePdfModal')
                    ->label('Export Employee PDF')
                    ->icon('heroicon-o-document-arrow-down')
                    ->modalHeading('Export Employee PDF')
                    ->modalWidth('2xl')
                    ->modalSubmitAction(false)
                    ->modalCancelAction(false)
                    ->mountUsing(function (): void {
                        $exportId = session('vendor_employee_pdf_export_id');
                        if ($exportId) {
                            $export = \App\Models\VendorEmployeePdfExport::find($exportId);
                            if (! $export || ! in_array($export->status, ['pending', 'processing'])) {
                                session()->forget('vendor_employee_pdf_export_id');
                            }
                        }
                    })
                    ->modalContent(fn () => view('filament.resources.vendor-employees.pages.export-employee-pdf-modal')),
            ])
                ->label('Actions')
                ->icon('heroicon-m-chevron-down')
                ->iconPosition('after')
                ->button()
                ->color('primary'),
        ];
    }

    protected function canImportEmployees(): bool
    {
        return SkillGapAuthorization::canAccessSetupResource(
            auth()->user(),
            'VendorEmployee',
            'create'
        );
    }
}