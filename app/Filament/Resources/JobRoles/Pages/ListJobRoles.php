<?php

namespace App\Filament\Resources\JobRoles\Pages;

use App\Exports\JobRoleMarksTemplateExport;
use App\Filament\Resources\JobRoles\JobRoleResource;
use App\Imports\JobRoleMarksImport;
use App\Models\Vendor;
use App\Support\JobRoleBulkMarksHelper;
use App\Support\SkillGapAuthorization;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Actions as SchemaActions;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class ListJobRoles extends ListRecords
{
    protected static string $resource = JobRoleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                CreateAction::make()
                    ->label('New job role'),

                Action::make('bulkJobRoleMarksUpload')
                    ->label('Bulk Job Role Marks Upload')
                    ->icon('heroicon-o-clipboard-document-list')
                    ->visible(fn (): bool => $this->canManageJobRoleMarks())
                    ->modalHeading('Bulk job role marks upload')
                    ->modalDescription('Choose a vendor (or leave blank for all job roles) and download the multi-sheet Excel template. Each Job Role has its own sheet listing its Assessment Criteria down Column A with Operational Competency (Full Mark, Pass Mark) and Domain Knowledge (Full Mark, Pass Mark) columns. Edit the marks and upload the completed Excel file.')
                    ->modalSubmitActionLabel('Upload & Update Job Role Marks')
                    ->schema([
                        Select::make('vendor_id')
                            ->label('Vendor (optional)')
                            ->options(fn () => Vendor::query()->orderBy('name')->pluck('name', 'id'))
                            ->placeholder('All vendors (all job roles)')
                            ->searchable()
                            ->live()
                            ->helperText(function ($get): string {
                                $vendorId = filled($get('vendor_id')) ? (int) $get('vendor_id') : null;
                                $roles = JobRoleBulkMarksHelper::resolveJobRolesForVendor($vendorId);

                                if ($roles->isEmpty()) {
                                    return $vendorId !== null
                                        ? 'No job roles with criteria are linked to this vendor yet.'
                                        : 'No job roles with criteria found.';
                                }

                                $count = $roles->count();

                                return $vendorId !== null
                                    ? "{$count} job role(s) found for this vendor (exported as {$count} sheets)."
                                    : "{$count} job role(s) will be exported as separate sheets.";
                            }),

                        SchemaActions::make([
                            Action::make('downloadJobRoleMarksTemplate')
                                ->label('Download Excel Template')
                                ->icon('heroicon-o-document-arrow-down')
                                ->color('info')
                                ->action(function ($get) {
                                    $vendorId = filled($get('vendor_id')) ? (int) $get('vendor_id') : null;
                                    $vendor = $vendorId !== null ? Vendor::query()->find($vendorId) : null;

                                    if ($vendorId !== null && ! $vendor) {
                                        Notification::make()
                                            ->title('Selected vendor not found')
                                            ->danger()
                                            ->send();

                                        return null;
                                    }

                                    $jobRoles = JobRoleBulkMarksHelper::resolveJobRolesForVendor($vendorId);

                                    if ($jobRoles->isEmpty()) {
                                        Notification::make()
                                            ->title('No job roles found')
                                            ->body($vendor
                                                ? "No job roles with attached criteria are linked to \"{$vendor->name}\"."
                                                : 'No job roles with attached assessment criteria were found.')
                                            ->warning()
                                            ->send();

                                        return null;
                                    }

                                    $slug = $vendor ? Str::slug($vendor->name) : 'all-vendors';

                                    return Excel::download(
                                        new JobRoleMarksTemplateExport($jobRoles),
                                        "job-role-marks-template-{$slug}.xlsx"
                                    );
                                }),
                        ]),

                        Checkbox::make('sync_existing_assessments')
                            ->label('Also update Full & Pass marks on existing assessments for these job roles')
                            ->default(true)
                            ->helperText('Updates saved assessment snapshots and PDF reports to use the new Full & Pass marks while keeping entered secured marks.'),

                        FileUpload::make('file')
                            ->label('Completed Job Role Marks Excel')
                            ->disk('local')
                            ->directory('job-role-marks-imports')
                            ->acceptedFileTypes([
                                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'application/vnd.ms-excel',
                            ])
                            ->required()
                            ->maxSize(10240),
                    ])
                    ->action(function (array $data): void {
                        $vendorId = filled($data['vendor_id'] ?? null) ? (int) $data['vendor_id'] : null;
                        $syncAssessments = (bool) ($data['sync_existing_assessments'] ?? true);
                        $path = Storage::disk('local')->path($data['file']);

                        $import = new JobRoleMarksImport($vendorId, $syncAssessments);

                        try {
                            $import->import($path);
                        } catch (\Throwable $exception) {
                            Storage::disk('local')->delete($data['file']);

                            Notification::make()
                                ->title('Job role marks import failed')
                                ->body($exception->getMessage())
                                ->danger()
                                ->send();

                            return;
                        }

                        Storage::disk('local')->delete($data['file']);

                        $body = "Updated job roles: {$import->updated} ({$import->criteriaUpdated} criteria updated, {$import->assessmentsSynced} assessments synced), Unchanged: {$import->unchanged}, Skipped: {$import->skipped}.";

                        if ($import->errors !== []) {
                            $count = count($import->errors);
                            $body .= "\n\nIssues ({$count}):\n" . implode("\n", array_slice($import->errors, 0, 10));

                            if ($count > 10) {
                                $body .= "\n...and " . ($count - 10) . ' more.';
                            }
                        }

                        $notification = Notification::make()
                            ->title($import->errors !== [] ? 'Job role marks import completed with issues' : 'Job role marks updated')
                            ->body($body);

                        if ($import->errors !== []) {
                            $notification->warning()->persistent();
                        } else {
                            $notification->success();
                        }

                        $notification->send();
                    }),
            ])
                ->label('Actions')
                ->icon('heroicon-m-chevron-down')
                ->iconPosition('after')
                ->button()
                ->color('primary'),
        ];
    }

    protected function canManageJobRoleMarks(): bool
    {
        return SkillGapAuthorization::canAccessSetupResource(
            auth()->user(),
            'JobRole',
            'update'
        );
    }
}
