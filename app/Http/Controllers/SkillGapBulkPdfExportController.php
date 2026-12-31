<?php

namespace App\Http\Controllers;

use App\Filament\Resources\SkillGapAssessments\SkillGapAssessmentResource;
use App\Models\SkillGapAssessment;
use App\Models\Vendor;
use App\Support\SkillGapAuthorization;
use App\Support\SkillGapBulkPdfExporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SkillGapBulkPdfExportController extends Controller
{
    protected function ensureAuthorized(): void
    {
        $user = auth()->user();

        if (!$user) {
            abort(401, 'Unauthenticated');
        }

        if (
            !SkillGapAuthorization::isSuperAdmin($user)
            && !SkillGapAuthorization::canAssess($user)
            && !SkillGapAuthorization::hasAssignedAssessments($user)
        ) {
            abort(403, 'Unauthorized');
        }
    }

    protected function getJobsBaseDirectory(): string
    {
        $dir = storage_path('app/sga_pdf_jobs');

        if (!File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        return $dir;
    }

    protected function cleanupStaleJobs(): void
    {
        try {
            $baseDir = $this->getJobsBaseDirectory();
            $now = time();

            foreach (File::directories($baseDir) as $subDir) {
                // Delete directories older than 2 hours
                if (($now - File::lastModified($subDir)) > 7200) {
                    File::deleteDirectory($subDir);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to cleanup stale PDF jobs: ' . $e->getMessage());
        }
    }

    /**
     * Preview count of matching records for the current filter settings.
     */
    public function previewCount(Request $request): JsonResponse
    {
        $this->ensureAuthorized();

        $statusScope = $request->input('status_scope', 'submitted');
        $vendorIds = collect($request->input('vendor_ids', []))
            ->filter(fn ($id) => filled($id) && is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $recordIds = collect($request->input('record_ids', []))
            ->filter(fn ($id) => filled($id) && is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $jobRoleId = $request->input('job_role_id');
        $department = $request->input('department');

        $query = SkillGapAssessmentResource::getEloquentQuery();

        if ($recordIds !== []) {
            $query->whereIn('id', $recordIds);
        } else {
            if ($statusScope === 'submitted') {
                $query->where('status', SkillGapAssessment::STATUS_SUBMITTED);
            } elseif ($statusScope === 'draft') {
                $query->where('status', SkillGapAssessment::STATUS_DRAFT);
            }

            if ($vendorIds !== []) {
                $query->whereHas(
                    'vendorEmployee',
                    fn (Builder $employeeQuery): Builder => $employeeQuery->whereIn('vendor_id', $vendorIds)
                );
            }

            if (filled($jobRoleId)) {
                $query->where(function (Builder $q) use ($jobRoleId) {
                    $q->where('job_role_id', $jobRoleId)
                      ->orWhereHas('vendorEmployee', fn (Builder $eq) => $eq->where('job_role_id', $jobRoleId));
                });
            }

            if (filled($department)) {
                $query->whereHas(
                    'vendorEmployee',
                    fn (Builder $employeeQuery): Builder => $employeeQuery->where('department', $department)
                );
            }
        }

        $count = $query->count();

        return response()->json([
            'success' => true,
            'count' => $count,
        ]);
    }

    /**
     * Initialize a step-wise bulk export job.
     */
    public function init(Request $request): JsonResponse
    {
        $this->ensureAuthorized();
        $this->cleanupStaleJobs();

        $statusScope = $request->input('status_scope', 'submitted');
        $chunkSize = max(1, min(25, (int) $request->input('chunk_size', 5)));
        $rangeMode = $request->input('range_mode', 'all');
        $rangeFrom = max(1, (int) $request->input('range_from', 1));
        $rangeTo = max($rangeFrom, (int) $request->input('range_to', 50));

        $vendorIds = collect($request->input('vendor_ids', []))
            ->filter(fn ($id) => filled($id) && is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $recordIds = collect($request->input('record_ids', []))
            ->filter(fn ($id) => filled($id) && is_numeric($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $jobRoleId = $request->input('job_role_id');
        $department = $request->input('department');
        $groupBy = $request->input('group_by', 'none');

        $query = SkillGapAssessmentResource::getEloquentQuery();

        if ($recordIds !== []) {
            $query->whereIn('id', $recordIds);
        } else {
            if ($statusScope === 'submitted') {
                $query->where('status', SkillGapAssessment::STATUS_SUBMITTED);
            } elseif ($statusScope === 'draft') {
                $query->where('status', SkillGapAssessment::STATUS_DRAFT);
            }

            if ($vendorIds !== []) {
                $query->whereHas(
                    'vendorEmployee',
                    fn (Builder $employeeQuery): Builder => $employeeQuery->whereIn('vendor_id', $vendorIds)
                );
            }

            if (filled($jobRoleId)) {
                $query->where(function (Builder $q) use ($jobRoleId) {
                    $q->where('job_role_id', $jobRoleId)
                      ->orWhereHas('vendorEmployee', fn (Builder $eq) => $eq->where('job_role_id', $jobRoleId));
                });
            }

            if (filled($department)) {
                $query->whereHas(
                    'vendorEmployee',
                    fn (Builder $employeeQuery): Builder => $employeeQuery->where('department', $department)
                );
            }
        }

        if ($groupBy === 'job_role') {
            $query->orderBy('job_role_id');
        } elseif ($groupBy === 'department') {
            $query->orderBy(
                \App\Models\VendorEmployee::select('department')->whereColumn('vendor_employees.id', 'skill_gap_assessments.vendor_employee_id')
            );
        }

        $query->orderByDesc('assessment_date')->orderBy('id');

        $allIds = $query->pluck('id')->all();

        if (empty($allIds)) {
            return response()->json([
                'success' => false,
                'message' => 'No skill gap assessments matched the selected criteria.',
            ], 422);
        }

        // Apply range if specified
        $selectedIds = $allIds;
        if ($rangeMode === 'custom' && $rangeFrom > 0 && $rangeTo >= $rangeFrom) {
            $offset = $rangeFrom - 1;
            $length = $rangeTo - $rangeFrom + 1;
            $selectedIds = array_slice($allIds, $offset, $length);
        }

        if (empty($selectedIds)) {
            return response()->json([
                'success' => false,
                'message' => 'The specified range does not contain any records.',
            ], 422);
        }

        $chunks = array_chunk($selectedIds, $chunkSize);

        $jobId = 'sga_exp_' . Str::random(20);
        $jobDir = $this->getJobsBaseDirectory() . '/' . $jobId;
        File::makeDirectory($jobDir, 0755, true);

        $meta = [
            'job_id' => $jobId,
            'user_id' => auth()->id(),
            'created_at' => time(),
            'total_records' => count($selectedIds),
            'total_chunks' => count($chunks),
            'chunk_size' => $chunkSize,
            'chunks' => $chunks,
            'status_scope' => $statusScope,
            'vendor_ids' => $vendorIds,
            'job_role_id' => $jobRoleId,
            'department' => $department,
            'group_by' => $groupBy,
        ];

        File::put($jobDir . '/meta.json', json_encode($meta, JSON_PRETTY_PRINT));

        return response()->json([
            'success' => true,
            'jobId' => $jobId,
            'totalRecords' => count($selectedIds),
            'totalChunks' => count($chunks),
            'chunkSize' => $chunkSize,
        ]);
    }

    protected function normalizeGroupSlug(string $raw, string $fallback): string
    {
        $slug = Str::slug($raw);

        if ($slug === '') {
            return $fallback;
        }

        if (preg_match('/^(con|prn|aux|nul|com[1-9]|lpt[1-9])$/i', $slug)) {
            $slug .= '-group';
        }

        if (strlen($slug) <= 45) {
            return $slug;
        }

        $hash = substr(md5($slug), 0, 6);
        $prefix = rtrim(substr($slug, 0, 38), '-');

        return ($prefix !== '' ? $prefix : $fallback) . '-' . $hash;
    }

    /**
     * Process a single step / chunk of assessments.
     */
    public function step(Request $request): JsonResponse
    {
        $this->ensureAuthorized();

        @ini_set('memory_limit', '512M');
        @set_time_limit(180);

        $jobId = $request->input('job_id');
        $chunkIndex = (int) $request->input('chunk_index', 0);

        if (!$jobId || !preg_match('/^[a-zA-Z0-9_]+$/', $jobId)) {
            return response()->json(['success' => false, 'message' => 'Invalid job ID.'], 400);
        }

        $jobDir = $this->getJobsBaseDirectory() . '/' . $jobId;
        $metaFile = $jobDir . '/meta.json';

        if (!File::exists($metaFile)) {
            return response()->json(['success' => false, 'message' => 'Export job not found or has expired.'], 404);
        }

        $meta = json_decode(File::get($metaFile), true);

        if ((int) ($meta['user_id'] ?? 0) !== (int) auth()->id()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized job access.'], 403);
        }

        $chunkIds = $meta['chunks'][$chunkIndex] ?? null;

        if ($chunkIds === null) {
            return response()->json(['success' => false, 'message' => 'Invalid chunk index.'], 400);
        }

        $assessments = SkillGapAssessment::with([
            'vendorEmployee.vendor',
            'vendorEmployee.jobRole',
            'criteria.assessmentCriteria.specificSkill.skillCategory',
            'assessor',
            'jobRole',
        ])
            ->whereIn('id', $chunkIds)
            ->get()
            ->sortBy(fn ($a) => array_search($a->id, $chunkIds))
            ->values();

        $groupBy = $meta['group_by'] ?? 'none';
        
        $fpdis = [];
        $renderedCounts = [];

        foreach ($assessments as $assessment) {
            try {
                $rawPdf = SkillGapBulkPdfExporter::renderSingleAssessmentPdfContent($assessment);
                
                $groupName = 'all';
                if ($groupBy === 'job_role') {
                    $rawGroup = trim((string) ($assessment->jobRole?->name ?? $assessment->vendorEmployee?->jobRole?->name ?? ''));
                    $groupName = $this->normalizeGroupSlug($rawGroup, 'unknown-job-role');
                } elseif ($groupBy === 'department') {
                    $rawGroup = trim((string) ($assessment->vendorEmployee?->department ?? ''));
                    $groupName = $this->normalizeGroupSlug($rawGroup, 'unknown-department');
                }
                
                if (!isset($fpdis[$groupName])) {
                    $fpdis[$groupName] = new \setasign\Fpdi\Fpdi();
                    $renderedCounts[$groupName] = 0;
                }
                
                $fpdi = $fpdis[$groupName];
                $pageCount = $fpdi->setSourceFile(\setasign\Fpdi\PdfParser\StreamReader::createByString($rawPdf));

                for ($p = 1; $p <= $pageCount; $p++) {
                    $tplId = $fpdi->importPage($p);
                    $size = $fpdi->getTemplateSize($tplId);
                    $fpdi->AddPage($size['orientation'], [$size['width'], $size['height']]);
                    $fpdi->useTemplate($tplId);
                }

                $renderedCounts[$groupName]++;
                unset($rawPdf);
            } catch (\Throwable $e) {
                Log::warning("Step export failed on assessment ID {$assessment->id}: " . $e->getMessage());
            }

            gc_collect_cycles();
        }

        foreach ($fpdis as $groupName => $fpdi) {
            if ($renderedCounts[$groupName] > 0) {
                $chunkPdfPath = $jobDir . '/chunk_' . str_pad((string) $chunkIndex, 5, '0', STR_PAD_LEFT) . '_' . $groupName . '.pdf';
                $fpdi->Output('F', $chunkPdfPath);
            }
            unset($fpdis[$groupName]);
        }

        unset($fpdis);
        gc_collect_cycles();

        $processedSoFar = 0;
        for ($i = 0; $i <= $chunkIndex; $i++) {
            $processedSoFar += count($meta['chunks'][$i] ?? []);
        }
        $processedSoFar = min($meta['total_records'], $processedSoFar);
        $percent = $meta['total_records'] > 0
            ? round(($processedSoFar / $meta['total_records']) * 100)
            : 100;

        return response()->json([
            'success' => true,
            'chunkIndex' => $chunkIndex,
            'processed' => $processedSoFar,
            'total' => $meta['total_records'],
            'percent' => $percent,
        ]);
    }

    /**
     * Finalize: merge all chunk PDFs into one combined PDF.
     */
    public function finalize(Request $request): JsonResponse
    {
        $this->ensureAuthorized();

        @ini_set('memory_limit', '1024M');
        @set_time_limit(300);

        $jobId = $request->input('job_id');

        if (!$jobId || !preg_match('/^[a-zA-Z0-9_]+$/', $jobId)) {
            return response()->json(['success' => false, 'message' => 'Invalid job ID.'], 400);
        }

        $jobDir = $this->getJobsBaseDirectory() . '/' . $jobId;
        $metaFile = $jobDir . '/meta.json';

        if (!File::exists($metaFile)) {
            return response()->json(['success' => false, 'message' => 'Export job not found or expired.'], 404);
        }

        $meta = json_decode(File::get($metaFile), true);

        if ((int) ($meta['user_id'] ?? 0) !== (int) auth()->id()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized job access.'], 403);
        }

        $groupBy = $meta['group_by'] ?? 'none';
        $chunkFiles = glob($jobDir . '/chunk_*.pdf');
        sort($chunkFiles);

        $chunksByGroup = [];
        foreach ($chunkFiles as $chunkFile) {
            $basename = basename($chunkFile, '.pdf');
            // chunk_00000_groupName -> chunks[0], [1], [2]
            $parts = explode('_', $basename, 3);
            $groupName = trim((string) ($parts[2] ?? ''));
            if ($groupName === '') {
                $groupName = $groupBy === 'job_role'
                    ? 'unknown-job-role'
                    : ($groupBy === 'department' ? 'unknown-department' : 'all');
            }
            $chunksByGroup[$groupName][] = $chunkFile;
        }

        $finalFiles = [];
        $totalPageCount = 0;

        foreach ($chunksByGroup as $groupName => $files) {
            $finalFpdi = new \setasign\Fpdi\Fpdi();
            $groupPageCount = 0;
            foreach ($files as $chunkFile) {
                try {
                    $pageCount = $finalFpdi->setSourceFile($chunkFile);
                    for ($p = 1; $p <= $pageCount; $p++) {
                        $tplId = $finalFpdi->importPage($p);
                        $size = $finalFpdi->getTemplateSize($tplId);
                        $finalFpdi->AddPage($size['orientation'], [$size['width'], $size['height']]);
                        $finalFpdi->useTemplate($tplId);
                        $groupPageCount++;
                    }
                } catch (\Throwable $e) {
                    Log::error("Failed to stitch chunk {$chunkFile}: " . $e->getMessage());
                }
            }
            
            if ($groupPageCount > 0) {
                $finalName = $groupName === 'all' ? 'combined.pdf' : "group_{$groupName}.pdf";
                $finalPath = $jobDir . '/' . $finalName;
                $finalFpdi->Output('F', $finalPath);
                $finalFiles[$groupName] = $finalPath;
                $totalPageCount += $groupPageCount;
            }
            unset($finalFpdi);
        }

        // Remove intermediate chunk files to conserve disk space
        foreach ($chunkFiles as $chunkFile) {
            @unlink($chunkFile);
        }

        if (empty($finalFiles)) {
            $finalFpdi = new \setasign\Fpdi\Fpdi();
            $finalFpdi->AddPage('P', [210, 297]);
            $finalFpdi->SetFont('Helvetica', '', 14);
            $finalFpdi->Cell(0, 20, 'No skill gap assessment reports were generated.', 0, 1, 'C');
            $finalFpdi->Output('F', $jobDir . '/combined.pdf');
            $finalFiles['all'] = $jobDir . '/combined.pdf';
        }

        $scope = $meta['status_scope'] ?? 'submitted';
        $vendorIds = $meta['vendor_ids'] ?? [];
        $vendorSuffix = $vendorIds === [] ? 'all-vendors' : 'vendors-' . implode('-', $vendorIds);

        if ($groupBy !== 'none' && count($finalFiles) > 0) {
            if (!class_exists(\ZipArchive::class)) {
                return response()->json([
                    'success' => false,
                    'message' => 'ZIP extension is not enabled on the server.',
                ], 500);
            }

            $zipPath = $jobDir . '/combined.zip';
            if (is_file($zipPath)) {
                @unlink($zipPath);
            }

            $zip = new \ZipArchive();
            $openResult = $zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);

            if ($openResult !== true) {
                Log::error("Failed to create bulk export ZIP ({$zipPath}), ZipArchive code: {$openResult}");

                return response()->json([
                    'success' => false,
                    'message' => 'Failed to create ZIP archive. Please try again.',
                ], 500);
            }

            $usedZipNames = [];
            $addedCount = 0;

            foreach ($finalFiles as $groupName => $path) {
                if (!is_file($path) || filesize($path) === 0) {
                    Log::warning("Skipping missing or empty group PDF during ZIP creation: {$path}");
                    continue;
                }

                $baseName = trim((string) $groupName);
                if ($baseName === '' || $baseName === 'all') {
                    $baseName = 'skill-gap-reports';
                }

                $pdfName = "{$baseName}.pdf";
                $suffix = 2;
                while (isset($usedZipNames[strtolower($pdfName)])) {
                    $pdfName = "{$baseName}-{$suffix}.pdf";
                    $suffix++;
                }
                $usedZipNames[strtolower($pdfName)] = true;

                if (!$zip->addFile($path, $pdfName)) {
                    $zip->close();
                    @unlink($zipPath);

                    return response()->json([
                        'success' => false,
                        'message' => "Failed to add {$pdfName} to the ZIP archive.",
                    ], 500);
                }

                // PDFs are already compressed; store uncompressed with DOS attributes
                // for fast archive creation and maximum Windows Explorer compatibility.
                $zip->setCompressionName($pdfName, \ZipArchive::CM_STORE);
                $zip->setExternalAttributesName($pdfName, \ZipArchive::OPSYS_DOS, 0x20);
                $addedCount++;
            }

            $closed = $zip->close();

            if (!$closed || $addedCount === 0 || !is_file($zipPath) || filesize($zipPath) === 0) {
                @unlink($zipPath);

                return response()->json([
                    'success' => false,
                    'message' => 'Failed to finalize ZIP archive cleanly. Please try again.',
                ], 500);
            }

            $verifyZip = new \ZipArchive();
            $verifyResult = $verifyZip->open($zipPath, \ZipArchive::CHECKCONS);
            if ($verifyResult !== true) {
                @unlink($zipPath);
                Log::error("Bulk export ZIP failed integrity check ({$zipPath}), code: {$verifyResult}");

                return response()->json([
                    'success' => false,
                    'message' => 'Generated ZIP archive failed integrity verification.',
                ], 500);
            }
            $verifyZip->close();

            $filename = "skill-gap-{$scope}-{$vendorSuffix}-" . $addedCount . "g-" . now()->format('Ymd_His') . '.zip';
            $downloadFile = 'combined.zip';
        } else {
            $path = array_values($finalFiles)[0];
            $downloadFile = basename($path);
            $filename = "skill-gap-reports-{$scope}-{$vendorSuffix}-" . count($chunkFiles) . "batches-" . now()->format('Y-m-d_His') . '.pdf';
        }

        return response()->json([
            'success' => true,
            'downloadUrl' => route('skill-gap.bulk-pdf.download', [
                'job_id' => $jobId,
                'file' => $downloadFile,
                'filename' => $filename,
            ]),
            'totalRecords' => $meta['total_records'],
            'totalPages' => $totalPageCount,
            'filename' => $filename,
            'isZip' => $groupBy !== 'none',
        ]);
    }

    /**
     * Download the final combined PDF file.
     */
    public function download(Request $request): BinaryFileResponse
    {
        $this->ensureAuthorized();

        $jobId = $request->input('job_id');
        $file = $request->input('file', 'combined.pdf');
        $filename = $request->input('filename', 'skill-gap-assessments.pdf');

        if (!$jobId || !preg_match('/^[a-zA-Z0-9_]+$/', $jobId)) {
            abort(400, 'Invalid job ID.');
        }

        if (!preg_match('/^[a-zA-Z0-9_\-\.]+$/', $file)) {
            abort(400, 'Invalid file name.');
        }

        $jobDir = $this->getJobsBaseDirectory() . '/' . $jobId;
        $finalPath = $jobDir . '/' . $file;

        if (!File::exists($finalPath)) {
            abort(404, 'The generated PDF file was not found or has expired. Please run the export again.');
        }

        $cleanFilename = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $filename);
        $isZip = str_ends_with(strtolower($file), '.zip');

        if ($isZip && !str_ends_with(strtolower($cleanFilename), '.zip')) {
            $cleanFilename .= '.zip';
        }

        $fileSize = filesize($finalPath);
        if ($fileSize === false || $fileSize === 0) {
            abort(404, 'The generated file is empty. Please run the export again.');
        }

        $fh = @fopen($finalPath, 'rb');
        $magic = $fh ? fread($fh, 5) : '';
        if ($fh) {
            fclose($fh);
        }

        if ($isZip && !str_starts_with($magic, "PK\x03\x04")) {
            Log::error("Refusing to serve invalid ZIP file: {$finalPath}");
            abort(500, 'The generated ZIP archive is invalid. Please run the export again.');
        }

        if (!$isZip && !str_starts_with($magic, '%PDF-')) {
            Log::error("Refusing to serve invalid PDF file: {$finalPath}");
            abort(500, 'The generated PDF file is invalid. Please run the export again.');
        }

        while (ob_get_level() > 0) {
            @ob_end_clean();
        }

        $contentType = $isZip ? 'application/zip' : 'application/pdf';

        return response()->download($finalPath, $cleanFilename, [
            'Content-Type' => $contentType,
            'Content-Length' => (string) $fileSize,
            'Content-Transfer-Encoding' => 'binary',
            'Cache-Control' => 'private, no-transform, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Cancel and cleanup an in-progress export job.
     */
    public function cancel(Request $request): JsonResponse
    {
        $this->ensureAuthorized();

        $jobId = $request->input('job_id');

        if ($jobId && preg_match('/^[a-zA-Z0-9_]+$/', $jobId)) {
            $jobDir = $this->getJobsBaseDirectory() . '/' . $jobId;
            if (File::exists($jobDir)) {
                File::deleteDirectory($jobDir);
            }
        }

        return response()->json(['success' => true]);
    }
}
