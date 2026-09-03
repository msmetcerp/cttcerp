<?php

namespace App\Filament\Resources\SkillGapAssessments\Pages;

use App\Exports\SkillGapCompetencyMarksResultExport;
use App\Exports\SkillGapCompetencyMarksTemplateExport;
use App\Exports\SkillGapSummaryReportExport;
use App\Filament\Concerns\ChoosesSkillGapVendorScope;
use App\Filament\Pages\MyAssessmentQueue;
use App\Filament\Resources\SkillGapAssessments\SkillGapAssessmentResource;
use App\Imports\SkillGapCompetencyMarksImport;
use App\Models\SkillGapAssessment;
use App\Models\Vendor;
use App\Support\SkillGapAuthorization;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class ListSkillGapAssessments extends ListRecords
{
    use ChoosesSkillGapVendorScope;

    protected static string $resource = SkillGapAssessmentResource::class;

    public function mount(): void
    {
        parent::mount();

        $user = auth()->user();

        // Assessors with a roster use the dedicated queue page.
        if (
            ! SkillGapAuthorization::isSuperAdmin($user)
            && SkillGapAuthorization::hasAssignedAssessments($user)
        ) {
            $this->redirect(MyAssessmentQueue::getUrl());

            return;
        }

        // Always re-prompt vendor on full page load.
        $this->resetVendorScopeSelection();
        $this->openVendorScopeModalOnMount();
    }

    public function getTitle(): string
    {
        return SkillGapAuthorization::isSuperAdmin(auth()->user())
            ? 'Skill Gap Assessments'
            : 'My Assessments';
    }

    public function getSubheading(): ?string
    {
        $scope = $this->vendorScopeConfirmed
            ? 'Showing: '.$this->getSelectedVendorLabel().'. '
            : 'Select vendor(s) to load data. ';

        if (SkillGapAuthorization::isSuperAdmin(auth()->user())) {
            return $scope.'Use tabs to switch between submitted assessments and drafts.';
        }

        return $scope.'Use tabs to switch between your submitted assessments and your drafts.';
    }

    public function getTabs(): array
    {
        $baseQuery = $this->applyVendorScopeToAssessmentQuery(
            SkillGapAssessmentResource::getEloquentQuery()
        );

        return [
            'submitted' => Tab::make('Submitted')
                ->icon('heroicon-o-check-badge')
                ->modifyQueryUsing(
                    fn (Builder $query): Builder => $this->applyVendorScopeToAssessmentQuery(
                        $query->where('status', SkillGapAssessment::STATUS_SUBMITTED)
                    )
                )
                ->badge((clone $baseQuery)->where('status', SkillGapAssessment::STATUS_SUBMITTED)->count())
                ->badgeColor('success'),
            'draft' => Tab::make('Draft')
                ->icon('heroicon-o-document-text')
                ->modifyQueryUsing(
                    fn (Builder $query): Builder => $this->applyVendorScopeToAssessmentQuery(
                        $query->where('status', SkillGapAssessment::STATUS_DRAFT)
                    )
                )
                ->badge((clone $baseQuery)->where('status', SkillGapAssessment::STATUS_DRAFT)->count())
                ->badgeColor('warning'),
        ];
    }

    protected function getTableQuery(): Builder
    {
        return $this->applyVendorScopeToAssessmentQuery(
            parent::getTableQuery() ?? SkillGapAssessmentResource::getEloquentQuery()
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->chooseVendorHeaderAction(),
            Action::make('openQueue')
                ->label('Go to My Vendor Employees')
                ->icon('heroicon-o-user-group')
                ->url(MyAssessmentQueue::getUrl())
                ->visible(fn () => ! SkillGapAuthorization::isSuperAdmin(auth()->user())
                    && SkillGapAuthorization::hasAssignedAssessments(auth()->user())),
            CreateAction::make()
                ->label('New skill gap assessment')
                ->icon('heroicon-o-plus')
                ->visible(fn (): bool => SkillGapAuthorization::canCreateAssessment(auth()->user())),
            $this->bulkExportPdfAction()
                ->button()
                ->color('success'),
            ActionGroup::make([
                $this->bulkExportPdfAction(),
                Action::make('downloadCompetencyMarksTemplate')
                    ->label('Download Marks Template')
                    ->icon('heroicon-o-document-arrow-down')
                    ->action(fn () => Excel::download(
                        new SkillGapCompetencyMarksTemplateExport(),
                        'skill-gap-competency-marks-template.xlsx'
                    )),
                Action::make('bulkMarkUpload')
                    ->label('Bulk Mark Upload')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->modalHeading('Bulk upload competency marks')
                    ->modalDescription('Upload an Excel file with columns: employee_id, marks. Marks must be between 0 and 100. Each row updates the latest assessment for that employee and sets the competency evaluation automatically.')
                    ->schema([
                        FileUpload::make('file')
                            ->label('Excel file')
                            ->disk('local')
                            ->directory('skill-gap-mark-imports')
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

                        $import = new SkillGapCompetencyMarksImport();

                        try {
                            Excel::import($import, $path);
                        } catch (\Throwable $exception) {
                            Storage::disk('local')->delete($data['file']);

                            Notification::make()
                                ->title('Upload failed')
                                ->body($exception->getMessage())
                                ->danger()
                                ->send();

                            return null;
                        }

                        Storage::disk('local')->delete($data['file']);

                        $body = "Updated: {$import->updated}, Unchanged: {$import->unchanged}, Skipped: {$import->skipped}.";

                        if ($import->notFound !== []) {
                            $count = count($import->notFound);
                            $body .= "\n\nNot found ({$count}):\n".implode("\n", array_slice($import->notFound, 0, 10));

                            if ($count > 10) {
                                $body .= "\n...and ".($count - 10).' more.';
                            }
                        }

                        if ($import->errors !== []) {
                            $body .= "\n\nIssues:\n".implode("\n", array_slice($import->errors, 0, 10));

                            if (count($import->errors) > 10) {
                                $body .= "\n...and ".(count($import->errors) - 10).' more.';
                            }
                        }

                        $body .= "\n\nA result Excel file is downloading with the upload status for each row.";

                        $hasIssues = $import->notFound !== [] || $import->errors !== [];

                        $notification = Notification::make()
                            ->title($hasIssues ? 'Upload completed with issues' : 'Competency marks updated')
                            ->body($body);

                        if ($hasIssues) {
                            $notification->warning()->persistent();
                        } else {
                            $notification->success();
                        }

                        $notification->send();

                        return Excel::download(
                            new SkillGapCompetencyMarksResultExport($import->results),
                            'skill-gap-marks-upload-result-'.now()->format('Y-m-d_His').'.xlsx'
                        );
                    }),
                Action::make('exportSkillGapSummaryReport')
                    ->label('Export Skill Gap Report')
                    ->icon('heroicon-o-table-cells')
                    ->modalHeading('Export Skill Gap Report')
                    ->modalDescription('Choose status and vendor(s). Each vendor is exported on its own Excel sheet so data does not mix.')
                    ->modalSubmitActionLabel('Download Excel')
                    ->schema([
                        Select::make('status_scope')
                            ->label('Include')
                            ->options([
                                'submitted' => 'Submitted only',
                                'draft' => 'Draft only',
                                'all' => 'All (Submitted + Draft)',
                            ])
                            ->default('submitted')
                            ->required()
                            ->native(false),
                        Select::make('vendor_ids')
                            ->label('Vendor(s)')
                            ->helperText('Leave empty for the vendors in your current page scope (or all if you selected All vendors). Select one or more to override.')
                            ->options(fn (): array => Vendor::query()
                                ->when(
                                    ! SkillGapAuthorization::isSuperAdmin(auth()->user()),
                                    fn (Builder $q) => $q->whereIn('id', $this->availableVendorIdsForCurrentUser())
                                )
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->default(fn (): array => $this->queueVendorIds)
                            ->native(false),
                    ])
                    ->action(function (array $data) {
                        $scope = $data['status_scope'] ?? 'submitted';
                        $vendorIds = collect($data['vendor_ids'] ?? [])
                            ->filter(fn ($id) => filled($id) && is_numeric($id))
                            ->map(fn ($id) => (int) $id)
                            ->unique()
                            ->values()
                            ->all();

                        if ($vendorIds === [] && $this->queueVendorIds !== []) {
                            $vendorIds = $this->queueVendorIds;
                        }

                        $query = SkillGapAssessmentResource::getEloquentQuery()
                            ->with([
                                'vendorEmployee.vendor',
                                'criteria',
                                'assessor',
                            ]);

                        if ($scope === 'submitted') {
                            $query->where('status', SkillGapAssessment::STATUS_SUBMITTED);
                        } elseif ($scope === 'draft') {
                            $query->where('status', SkillGapAssessment::STATUS_DRAFT);
                        }

                        if ($vendorIds !== []) {
                            $query->whereHas(
                                'vendorEmployee',
                                fn (Builder $employeeQuery): Builder => $employeeQuery->whereIn('vendor_id', $vendorIds)
                            );
                        }

                        $assessments = $query
                            ->orderByDesc('assessment_date')
                            ->orderByDesc('id')
                            ->get();

                        if ($assessments->isEmpty()) {
                            Notification::make()
                                ->title('No assessments found')
                                ->body('No records match the selected status and vendor filters.')
                                ->warning()
                                ->send();

                            return null;
                        }

                        $suffix = match ($scope) {
                            'submitted' => 'submitted',
                            'draft' => 'draft',
                            default => 'all',
                        };

                        $vendorSuffix = $vendorIds === []
                            ? 'all-vendors'
                            : 'vendors-'.implode('-', $vendorIds);

                        return Excel::download(
                            new SkillGapSummaryReportExport($assessments),
                            "skill-gap-summary-report-{$suffix}-{$vendorSuffix}-".now()->format('Y-m-d_His').'.xlsx'
                        );
                    }),
            ])
                ->label('Actions')
                ->icon('heroicon-m-chevron-down')
                ->iconPosition('after')
                ->button()
                ->color('primary')
                ->visible(fn () => $this->canBulkUploadMarks()),
        ];
    }

    protected function bulkExportPdfAction(): Action
    {
        return Action::make('bulkExportPdf')
            ->label('Bulk Export PDF')
            ->icon('heroicon-o-document-duplicate')
            ->modalHeading('Bulk Export Skill Gap Analysis Reports (PDF)')
            ->modalDescription('Download all matching skill gap assessment reports combined into a single PDF document. Choose status (Submitted, Draft, or All) and optional vendor filters.')
            ->modalSubmitActionLabel('Download Combined PDF')
            ->schema([
                Select::make('status_scope')
                    ->label('Include Status')
                    ->options([
                        'submitted' => 'Submitted only',
                        'draft' => 'Draft only',
                        'all' => 'All (Submitted & Draft)',
                    ])
                    ->default('submitted')
                    ->required()
                    ->native(false),
                Select::make('vendor_ids')
                    ->label('Vendor(s)')
                    ->helperText('Leave empty to export for your current page scope. Select one or more to filter.')
                    ->options(fn (): array => Vendor::query()
                        ->when(
                            ! SkillGapAuthorization::isSuperAdmin(auth()->user()),
                            fn (Builder $q) => $q->whereIn('id', $this->availableVendorIdsForCurrentUser())
                        )
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->default(fn (): array => $this->queueVendorIds)
                    ->native(false),
            ])
            ->action(function (array $data) {
                $scope = $data['status_scope'] ?? 'submitted';
                $vendorIds = collect($data['vendor_ids'] ?? [])
                    ->filter(fn ($id) => filled($id) && is_numeric($id))
                    ->map(fn ($id) => (int) $id)
                    ->unique()
                    ->values()
                    ->all();

                if ($vendorIds === [] && $this->queueVendorIds !== []) {
                    $vendorIds = $this->queueVendorIds;
                }

                $query = SkillGapAssessmentResource::getEloquentQuery()
                    ->with([
                        'vendorEmployee.vendor',
                        'vendorEmployee.jobRole',
                        'criteria.assessmentCriteria.specificSkill.skillCategory',
                        'assessor',
                        'jobRole',
                    ]);

                if ($scope === 'submitted') {
                    $query->where('status', SkillGapAssessment::STATUS_SUBMITTED);
                } elseif ($scope === 'draft') {
                    $query->where('status', SkillGapAssessment::STATUS_DRAFT);
                }

                if ($vendorIds !== []) {
                    $query->whereHas(
                        'vendorEmployee',
                        fn (Builder $employeeQuery): Builder => $employeeQuery->whereIn('vendor_id', $vendorIds)
                    );
                }

                $assessments = $query
                    ->orderByDesc('assessment_date')
                    ->orderBy('id')
                    ->get();

                if ($assessments->isEmpty()) {
                    Notification::make()
                        ->title('No assessments found')
                        ->body('No skill gap assessments matched the selected criteria.')
                        ->warning()
                        ->send();

                    return null;
                }

                $suffix = match ($scope) {
                    'submitted' => 'submitted',
                    'draft' => 'draft',
                    default => 'all',
                };

                $vendorSuffix = $vendorIds === []
                    ? 'all-vendors'
                    : 'vendors-'.implode('-', $vendorIds);

                $filename = "skill-gap-reports-{$suffix}-{$vendorSuffix}-".now()->format('Y-m-d_His').'.pdf';

                return \App\Support\SkillGapBulkPdfExporter::downloadCombinedPdf($assessments, $filename);
            });
    }

    protected function canBulkUploadMarks(): bool
    {
        return SkillGapAuthorization::isSuperAdmin(auth()->user());
    }
}
