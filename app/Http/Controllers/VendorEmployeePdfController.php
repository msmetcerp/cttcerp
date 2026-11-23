<?php

namespace App\Http\Controllers;

use App\Models\VendorEmployeePdfExport;
use Illuminate\Support\Facades\Storage;

class VendorEmployeePdfController extends Controller
{
    public function download(VendorEmployeePdfExport $export)
    {
        // Allow only the user who requested this export.
        abort_unless(
            $export->user_id === auth()->id(),
            403,
            'You are not authorised to download this PDF.'
        );

        // PDF must be completely generated.
        abort_unless(
            $export->status === 'completed',
            404,
            'PDF is not ready for download.'
        );

        $disk = Storage::disk('local');

        // Check whether the generated PDF exists.
        abort_unless(
            filled($export->file_path) &&
            $disk->exists($export->file_path),
            404,
            'PDF file not found.'
        );

        return $disk->download(
            $export->file_path,
            $export->file_name
        );
    }

    public function status(VendorEmployeePdfExport $export)
{
    // Check export ownership.
    abort_unless(
        $export->user_id === auth()->id(),
        403,
        'You are not authorised to view this export.'
    );

    return response()->json([
        'id' => $export->id,
        'status' => $export->status,
        'total_employees' => $export->total_employees,
        'processed_employees' => $export->processed_employees,
        'progress' => $export->total_employees > 0
            ? (int) round(
                ($export->processed_employees / $export->total_employees) * 100
            )
            : 0,
        'download_url' => $export->status === 'completed'
            ? route('vendor-employee-pdf-exports.download', $export)
            : null,
        'error_message' => $export->error_message,
    ]);
}

public function progress(VendorEmployeePdfExport $export)
{
    abort_unless(
        $export->user_id === auth()->id(),
        403,
        'You are not authorised to view this export.'
    );

    return view('vendor-employee-pdf-exports.status', [
        'export' => $export,
    ]);
}
}
