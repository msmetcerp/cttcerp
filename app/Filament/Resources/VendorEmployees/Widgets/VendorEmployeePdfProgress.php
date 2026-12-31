<?php

namespace App\Filament\Resources\VendorEmployees\Widgets;

use App\Jobs\StartVendorEmployeePdfExport;
use App\Models\Vendor;
use App\Models\VendorEmployeePdfExport;
use App\Support\BackgroundQueueRunner;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Storage;

class VendorEmployeePdfProgress extends Widget
{
    protected string $view = 'filament.resources.vendor-employees.widgets.vendor-employee-pdf-progress';

    protected static bool $isLazy = false;

    protected int | string | array $columnSpan = 'full';

    public ?int $selectedVendorId = null;

    public bool $isModal = false;

    public static function startExport(?int $vendorId = null): VendorEmployeePdfExport
    {
        $export = VendorEmployeePdfExport::create([
            'user_id' => auth()->id(),
            'vendor_id' => $vendorId,
            'status' => 'pending',
            'total_employees' => 0,
            'processed_employees' => 0,
        ]);

        session([
            'vendor_employee_pdf_export_id' => $export->id,
        ]);

        StartVendorEmployeePdfExport::dispatch($export->id);
        BackgroundQueueRunner::ensureQueueProcessed();

        return $export;
    }

    public function triggerExport(): void
    {
        $existingExport = $this->getLatestExport();

        if ($existingExport && in_array($existingExport->status, ['pending', 'processing'])) {
            return;
        }

        $vendorId = filled($this->selectedVendorId)
            ? (int) $this->selectedVendorId
            : null;

        if ($vendorId !== null && ! Vendor::whereKey($vendorId)->exists()) {
            Notification::make()
                ->title('Selected vendor not found.')
                ->danger()
                ->send();

            return;
        }

        self::startExport($vendorId);
    }

    public function getVendorsProperty()
    {
        return Vendor::query()->orderBy('name')->pluck('name', 'id');
    }

    public function getLatestExport(): ?VendorEmployeePdfExport
    {
        $exportId = session('vendor_employee_pdf_export_id');

        if (! $exportId) {
            return null;
        }

        return VendorEmployeePdfExport::query()
            ->with('vendor')
            ->whereKey($exportId)
            ->where('user_id', auth()->id())
            ->first();
    }

    public function refreshExportStatus(): void
    {
        $export = $this->getLatestExport();

        if ($export && in_array($export->status, ['pending', 'processing'], true)) {
            BackgroundQueueRunner::ensureQueueProcessed();
            $export->refresh();
        }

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

    public function isFileMissing(): bool
    {
        $export = $this->getLatestExport();

        if (! $export || $export->status !== 'completed') {
            return false;
        }

        return ! $export->file_path || ! Storage::disk('local')->exists($export->file_path);
    }
}