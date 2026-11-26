<?php

namespace App\Jobs;

use App\Models\VendorEmployee;
use App\Models\VendorEmployeePdfExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class GenerateVendorEmployeePdf implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 600;

    public function __construct(
        public int $exportId
    ) {}

    public function handle(): void
    {
        ini_set('memory_limit', '1024M');
        set_time_limit(600);
        $export = VendorEmployeePdfExport::with('vendor')
            ->findOrFail($this->exportId);

        $export->update([
            'status' => 'processing',
            'error_message' => null,
        ]);

        $employees = VendorEmployee::query()
            ->with('jobRole')
            ->where('vendor_id', $export->vendor_id)
            ->orderBy('name')
            ->get();

        if ($employees->isEmpty()) {
            throw new \RuntimeException(
                'No employees found for this vendor.'
            );
        }

        $disk = Storage::disk('local');

        $tempDirectory = 'vendor-employee-pdf-temp/' . $export->id;

        foreach ($employees as $employee) {
            $jsonPath = $tempDirectory . '/' . $employee->id . '.json';

            $employee->pdf_photo = null;

            if (! $disk->exists($jsonPath)) {
                continue;
            }

            $data = json_decode(
                $disk->get($jsonPath),
                true
            );

            $photoPath = $data['photo_path'] ?? null;

            if ($photoPath && $disk->exists($photoPath)) {
                $employee->pdf_photo = 'data:image/jpeg;base64,' .
                    base64_encode($disk->get($photoPath));
            }
        }

        $pdf = Pdf::loadView('pdf.vendor-employees', [
            'vendor' => $export->vendor,
            'employees' => $employees,
        ])->setPaper('a4', 'portrait');

        $fileName = 'vendor-employee-register-' .
            Str::slug($export->vendor->name) . '-' .
            $export->id . '.pdf';

        $filePath = 'vendor-employee-pdfs/' . $fileName;

        $disk->put($filePath, $pdf->output());

        $export->update([
            'status' => 'completed',
            'processed_employees' => $employees->count(),
            'file_path' => $filePath,
            'file_name' => $fileName,
            'error_message' => null,
        ]);

        $disk->deleteDirectory($tempDirectory);
    }

    public function failed(?Throwable $exception): void
    {
        VendorEmployeePdfExport::whereKey($this->exportId)->update([
            'status' => 'failed',
            'error_message' => $exception?->getMessage()
                ?? 'PDF generation failed.',
        ]);
    }
}
