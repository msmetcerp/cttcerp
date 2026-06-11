<?php

namespace App\Filament\Resources\VendorEmployees\Pages;

use App\Exports\VendorEmployeesTemplateExport;
use App\Filament\Resources\VendorEmployees\VendorEmployeeResource;
use App\Imports\VendorEmployeesImport;
use App\Support\SkillGapAuthorization;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class ListVendorEmployees extends ListRecords
{
    protected static string $resource = VendorEmployeeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadTemplate')
                ->label('Download Excel Template')
                ->icon('heroicon-o-document-arrow-down')
                ->color('gray')
                ->visible(fn () => $this->canImportEmployees())
                ->action(fn () => Excel::download(
                    new VendorEmployeesTemplateExport(),
                    'vendor-employees-template.xlsx'
                )),
            Action::make('importExcel')
                ->label('Bulk Excel Upload')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('success')
                ->visible(fn () => $this->canImportEmployees())
                ->modalHeading('Bulk upload vendor employees')
                ->modalDescription('Upload an Excel file (.xlsx, .xls, or .csv). Use the template for correct column headers. Rows with the same vendor + employee_ref_no will be updated.')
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

                    $body = "Created: {$import->created}, Updated: {$import->updated}, Skipped: {$import->skipped}.";

                    if ($import->errors !== []) {
                        $body .= "\n\n" . implode("\n", array_slice($import->errors, 0, 10));

                        if (count($import->errors) > 10) {
                            $body .= "\n...and " . (count($import->errors) - 10) . ' more.';
                        }
                    }

                    $notification = Notification::make()
                        ->title('Import completed')
                        ->body($body);

                    if ($import->errors !== []) {
                        $notification->warning();
                    } else {
                        $notification->success();
                    }

                    $notification->send();
                }),
            CreateAction::make(),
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
