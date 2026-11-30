<?php

namespace App\Jobs;

use App\Models\VendorEmployee;
use App\Models\VendorEmployeePdfExport;
use Illuminate\Bus\Batch;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Bus;
use Throwable;

class StartVendorEmployeePdfExport implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $exportId
    ) {}

    public function handle(): void
    {
        $export = VendorEmployeePdfExport::findOrFail($this->exportId);

        $employeeIds = VendorEmployee::query()
            ->when($export->vendor_id, fn ($query) => $query->where('vendor_id', $export->vendor_id))
            ->orderBy('id')
            ->pluck('id');

        if ($employeeIds->isEmpty()) {
            $export->update([
                'status' => 'failed',
                'error_message' => $export->vendor_id
                    ? 'No employees found for this vendor.'
                    : 'No employees found.',
            ]);

            return;
        }

        $export->update([
            'status' => 'processing',
            'total_employees' => $employeeIds->count(),
            'processed_employees' => 0,
            'batch_id' => null,
            'error_message' => null,
        ]);

        $jobs = [];

        // Create one preparation job for every 50 employees.
        foreach ($employeeIds->chunk(50) as $employeeChunk) {
            $jobs[] = new PrepareVendorEmployeePdfData(
                $export->id,
                $employeeChunk->map(fn ($id) => (int) $id)->values()->all()
            );
        }

        $exportId = $export->id;

        $batch = Bus::batch($jobs)
            ->name('Vendor Employee PDF Export - ' . $exportId)
            ->then(function (Batch $batch) use ($exportId) {
                GenerateVendorEmployeePdf::dispatch($exportId);
            })
            ->catch(function (Batch $batch, Throwable $exception) use ($exportId) {
                VendorEmployeePdfExport::whereKey($exportId)->update([
                    'status' => 'failed',
                    'error_message' => $exception->getMessage(),
                ]);
            })
            ->dispatch();

        $export->update([
            'batch_id' => $batch->id,
        ]);
    }
}
