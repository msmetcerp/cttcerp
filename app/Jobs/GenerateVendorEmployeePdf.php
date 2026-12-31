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
        ini_set('memory_limit', '2048M');

        $export = VendorEmployeePdfExport::with('vendor')
            ->findOrFail($this->exportId);

        $export->update([
            'status' => 'processing',
            'error_message' => null,
        ]);

        $employees = VendorEmployee::query()
            ->with([
                'jobRole:id,name',
                'assessments' => fn ($query) => $query
                    ->select(['id', 'vendor_employee_id', 'job_role_id', 'updated_at'])
                    ->whereNotNull('job_role_id')
                    ->with('jobRole:id,name')
                    ->orderByDesc('updated_at')
                    ->orderByDesc('id'),
            ])
            ->select([
                'id',
                'vendor_id',
                'job_role_id',
                'name',
                'employee_ref_no',
                'gate_pass_no',
                'gender',
                'basic_qualification',
                'grade',
                'department',
                'designation',
                'trade',
                'phone_number',
                'id_type',
                'id_proof_no',
                'plant_area_location',
            ])
            ->when($export->vendor_id, fn ($query) => $query->where('vendor_id', $export->vendor_id))
            ->orderBy('name')
            ->get();

        if ($employees->isEmpty()) {
            throw new \RuntimeException(
                $export->vendor_id
                    ? 'No employees found for this vendor.'
                    : 'No employees found.'
            );
        }

        $disk = Storage::disk('local');

        $tempDirectory = 'vendor-employee-pdf-temp/' . $export->id;

        foreach ($employees as $employee) {
            $jobRoleName = $employee->jobRole?->name;

            if (blank($jobRoleName)) {
                foreach ($employee->assessments as $assessment) {
                    if (filled($assessment->jobRole?->name)) {
                        $jobRoleName = $assessment->jobRole->name;
                        break;
                    }
                }
            }

            $employee->pdf_job_role = $jobRoleName;
            $employee->unsetRelation('assessments');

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
                $employee->pdf_photo = $disk->path($photoPath);
            }
        }

        $pdf = Pdf::loadView('pdf.vendor-employees', [
            'vendor' => $export->vendor,
            'employees' => $employees,
        ])
            ->setPaper('a4', 'portrait')
            ->setOption('chroot', storage_path('app'));

        $vendorSlug = $export->vendor
            ? Str::slug($export->vendor->name)
            : 'all-vendors';

        $fileName = 'vendor-employee-register-' .
            $vendorSlug . '-' .
            $export->id . '.pdf';

        $filePath = 'vendor-employee-pdfs/' . $fileName;

        $disk->makeDirectory('vendor-employee-pdfs');
        @chmod($disk->path('vendor-employee-pdfs'), 0775);

        $pdfBinary = $pdf->output();

        if (! is_string($pdfBinary) || $pdfBinary === '') {
            throw new \RuntimeException('DomPDF produced an empty PDF.');
        }

        $written = $disk->put($filePath, $pdfBinary);

        if (! $written || ! $disk->exists($filePath) || $disk->size($filePath) <= 0) {
            throw new \RuntimeException("Failed to write PDF file to storage ({$filePath}). Check storage permissions.");
        }

        @chmod($disk->path($filePath), 0664);

        $totalCount = $employees->count();

        unset($pdf, $pdfBinary, $employees);
        gc_collect_cycles();

        $export->update([
            'status' => 'completed',
            'processed_employees' => $totalCount,
            'file_path' => $filePath,
            'file_name' => $fileName,
            'error_message' => null,
        ]);

        // Delete previous PDF files and records for the same vendor scope to prevent unnecessary storage usage.
        $previousExports = VendorEmployeePdfExport::query()
            ->where('id', '!=', $export->id)
            ->when(
                $export->vendor_id !== null,
                fn ($query) => $query->where('vendor_id', $export->vendor_id),
                fn ($query) => $query->whereNull('vendor_id')
            )
            ->get();

        foreach ($previousExports as $oldExport) {
            if ($oldExport->file_path && $disk->exists($oldExport->file_path)) {
                $disk->delete($oldExport->file_path);
            }

            $oldExport->delete();
        }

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
