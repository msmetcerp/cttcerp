<?php

namespace App\Filament\Resources\VendorEmployees\Widgets;

use App\Models\VendorEmployeePdfExport;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Storage;

class VendorEmployeePdfProgress extends Widget
{
    protected string $view = 'filament.resources.vendor-employees.widgets.vendor-employee-pdf-progress';

    protected static bool $isLazy = false;

    protected int | string | array $columnSpan = 'full';

    public function getLatestExport(): ?VendorEmployeePdfExport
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

    public function refreshExportStatus(): void
    {
        $export = $this->getLatestExport();

        $this->dispatch(
            'vendor-pdf-export-status-updated',
            status: $export?->status ?? 'none',
            downloadUrl: $this->getDownloadUrl()
        );
    }

    public function getProgress(): int
    {
        $export = $this->getLatestExport();

        if (! $export || $export->total_employees <= 0) {
            return 0;
        }

        if ($export->status === 'completed') {
            return 100;
        }

        return min(
            99,
            (int) floor(
                ($export->processed_employees / $export->total_employees) * 100
            )
        );
    }

    public function getDownloadUrl(): ?string
    {
        $export = $this->getLatestExport();

        if (
            ! $export ||
            $export->status !== 'completed' ||
            ! $export->file_path ||
            ! Storage::disk('local')->exists($export->file_path)
        ) {
            return null;
        }

        return route('vendor-employee-pdf-exports.download', [
            'export' => $export->id,
        ]);
    }
}
