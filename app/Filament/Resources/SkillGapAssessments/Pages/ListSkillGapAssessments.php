<?php

namespace App\Filament\Resources\SkillGapAssessments\Pages;

use App\Exports\SkillGapCompetencyMarksResultExport;
use App\Exports\SkillGapCompetencyMarksTemplateExport;
use App\Exports\SkillGapSummaryReportExport;
use App\Filament\Pages\MyAssessmentQueue;
use App\Filament\Resources\SkillGapAssessments\SkillGapAssessmentResource;
use App\Imports\SkillGapCompetencyMarksImport;
use App\Models\SkillGapAssessment;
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
    protected static string $resource = SkillGapAssessmentResource::class;

    public function mount(): void
    {
        parent::mount();

        if (
            !SkillGapAuthorization::isSuperAdmin(auth()->user())
            && SkillGapAuthorization::hasAssignedAssessments(auth()->user())
        ) {
            $this->redirect(MyAssessmentQueue::getUrl());

            return;
        }
    }

    public function getTitle(): string
    {
        return SkillGapAuthorization::isSuperAdmin(auth()->user())
            ? 'Skill Gap Assessments'
            : 'My Assessments';
    }

    public function getSubheading(): ?string
    {
        if (SkillGapAuthorization::isSuperAdmin(auth()->user())) {
            return 'Use tabs to switch between submitted assessments and assessor drafts.';
        }

        return 'Use tabs to switch between your submitted assessments and your drafts.';
    }

    public function getTabs(): array
    {
        $baseQuery = SkillGapAssessmentResource::getEloquentQuery();

        return [
            'submitted' => Tab::make('Submitted')
                ->icon('heroicon-o-check-badge')
                ->modifyQueryUsing(
                    fn (Builder $query): Builder => $query->where('status', SkillGapAssessment::STATUS_SUBMITTED)
                )
                ->badge((clone $baseQuery)->where('status', SkillGapAssessment::STATUS_SUBMITTED)->count())
                ->badgeColor('success'),
            'draft' => Tab::make('Draft')
                ->icon('heroicon-o-document-text')
                ->modifyQueryUsing(
                    fn (Builder $query): Builder => $query->where('status', SkillGapAssessment::STATUS_DRAFT)
                )
                ->badge((clone $baseQuery)->where('status', SkillGapAssessment::STATUS_DRAFT)->count())
                ->badgeColor('warning'),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('openQueue')
                ->label('Go to My Vendor Employees')
                ->icon('heroicon-o-user-group')
                ->url(MyAssessmentQueue::getUrl())
                ->visible(fn () => !SkillGapAuthorization::isSuperAdmin(auth()->user())
                    && SkillGapAuthorization::hasAssignedAssessments(auth()->user())),
            CreateAction::make()
                ->label('New skill gap assessment')
                ->icon('heroicon-o-plus')
                ->visible(fn (): bool => SkillGapAuthorization::canCreateAssessment(auth()->user())),
            ActionGroup::make([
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
                            $body .= "\n\nNot found ({$count}):\n" . implode("\n", array_slice($import->notFound, 0, 10));

                            if ($count > 10) {
                                $body .= "\n...and " . ($count - 10) . ' more.';
                            }
                        }

                        if ($import->errors !== []) {
                            $body .= "\n\nIssues:\n" . implode("\n", array_slice($import->errors, 0, 10));

                            if (count($import->errors) > 10) {
                                $body .= "\n...and " . (count($import->errors) - 10) . ' more.';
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
                            'skill-gap-marks-upload-result-' . now()->format('Y-m-d_His') . '.xlsx'
                        );
                    }),
                Action::make('exportSkillGapSummaryReport')
                    ->label('Export Skill Gap Report')
                    ->icon('heroicon-o-table-cells')
                    ->modalHeading('Export Skill Gap Report')
                    ->modalDescription('Choose which assessments to include in the Excel file.')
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
                    ])
                    ->action(function (array $data) {
                        $scope = $data['status_scope'] ?? 'submitted';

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

                        $assessments = $query
                            ->orderByDesc('assessment_date')
                            ->orderByDesc('id')
                            ->get();

                        $suffix = match ($scope) {
                            'submitted' => 'submitted',
                            'draft' => 'draft',
                            default => 'all',
                        };

                        return Excel::download(
                            new SkillGapSummaryReportExport($assessments),
                            "skill-gap-summary-report-{$suffix}-" . now()->format('Y-m-d_His') . '.xlsx'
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

    protected function canBulkUploadMarks(): bool
    {
        return SkillGapAuthorization::isSuperAdmin(auth()->user());
    }
}
