<?php

namespace App\Filament\Resources\VendorEmployees\Pages;

use App\Exports\VendorEmployeeIdUpdateResultExport;
use App\Exports\VendorEmployeeIdUpdateTemplateExport;
use App\Exports\VendorEmployeesTemplateExport;
use App\Filament\Resources\VendorEmployees\VendorEmployeeResource;
use App\Filament\Resources\VendorEmployees\Widgets\VendorEmployeePdfProgress;
use App\Imports\VendorEmployeeIdUpdateImport;
use App\Imports\VendorEmployeesImport;
use App\Jobs\StartVendorEmployeePdfExport;
use App\Models\Vendor;
use App\Models\VendorEmployee;
use App\Models\VendorEmployeePdfExport;
use App\Support\SkillGapAuthorization;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Livewire\Attributes\On;

class ListVendorEmployees extends ListRecords
{
        public ?string $pdfExportStatus = null;

        public ?string $pdfDownloadUrl = null;

        #[On('vendor-pdf-export-status-updated')]
        public function syncVendorPdfExportStatus(
            string $status,
            ?string $downloadUrl = null
        ): void {
            $this->pdfExportStatus = $status;
            $this->pdfDownloadUrl = $downloadUrl;
        }

        protected function getCurrentVendorPdfExport(): ?VendorEmployeePdfExport
        {
            $exportId = session('vendor_employee_pdf_export_id');

            if (! $exportId) {
                return null;
            }

            return VendorEmployeePdfExport::query()
                ->whereKey($exportId)
                ->where('user_id', auth()->id())
                ->where('vendor_id', session('sga.active_vendor_id'))
                ->first();
        }


    protected static string $resource = VendorEmployeeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Generate PDF button
            Action::make('exportVendorEmployeesPdf')
                ->label(function () {
                    $export = $this->getCurrentVendorPdfExport();

                    if ($export && in_array($export->status, ['pending', 'processing'])) {
                        return 'Processing PDF...';
                    }

                    if ($export && $export->status === 'completed') {
                        return 'Download PDF';
                    }

                    return 'Generate PDF';
                })
                ->icon(function () {
                    $export = $this->getCurrentVendorPdfExport();

                    return $export && $export->status === 'completed'
                        ? 'heroicon-o-arrow-down-tray'
                        : 'heroicon-o-document-arrow-down';
                })
                ->color('success')
                ->disabled(fn () => in_array(
                    $this->getCurrentVendorPdfExport()?->status,
                    ['pending', 'processing']
                ))
                ->url(fn () => $this->getCurrentVendorPdfExport()?->status === 'completed'
                    && $this->getCurrentVendorPdfExport()?->file_path
                    && Storage::disk('local')->exists(
                        $this->getCurrentVendorPdfExport()->file_path
                    )
                        ? route('vendor-employee-pdf-exports.download', [
                            'export' => $this->getCurrentVendorPdfExport()->id,
                        ])
                        : null
                )
                ->action(function (): void {
                    $existingExport = $this->getCurrentVendorPdfExport();

                    if ($existingExport && in_array($existingExport->status, ['pending', 'processing'])) {
                        return;
                    }

                    $vendorId = session('sga.active_vendor_id');

                    if (! filled($vendorId)) {
                        Notification::make()
                            ->title('Please select a vendor first.')
                            ->warning()
                            ->send();

                        return;
                    }

                    $vendor = Vendor::find($vendorId);

                    if (! $vendor) {
                        Notification::make()
                            ->title('Selected vendor not found.')
                            ->danger()
                            ->send();

                        return;
                    }

                    $export = VendorEmployeePdfExport::create([
                        'user_id' => auth()->id(),
                        'vendor_id' => $vendor->id,
                        'status' => 'pending',
                        'total_employees' => 0,
                        'processed_employees' => 0,
                    ]);

                    session([
                        'vendor_employee_pdf_export_id' => $export->id,
                    ]);

                    $this->pdfExportStatus = 'pending';
                    $this->pdfDownloadUrl = null;

                    StartVendorEmployeePdfExport::dispatch($export->id);

                    // Notification::make()
                    //     ->title('PDF generation started')
                    //     ->body('You can continue working on this page.')
                    //     ->success()
                    //     ->send();
                }),

            // Existing Actions dropdown - unchanged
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

    protected function getHeaderWidgets(): array
    {
        return [
            VendorEmployeePdfProgress::class,
        ];
    }
}
