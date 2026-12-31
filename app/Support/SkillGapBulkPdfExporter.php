<?php

namespace App\Support;

use App\Models\SkillGapAssessment;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfWrapper;
use Illuminate\Support\Facades\Log;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SkillGapBulkPdfExporter
{
    /**
     * Generate a single merged PDF file on disk containing all given assessments.
     *
     * @param iterable<SkillGapAssessment> $assessments
     * @return string Absolute file path to the generated merged PDF
     */
    public static function generateCombinedPdfFile(iterable $assessments, ?string $destinationPath = null): string
    {
        @ini_set('memory_limit', '1024M');
        @set_time_limit(600);

        $outputPath = $destinationPath ?: tempnam(sys_get_temp_dir(), 'sga_bulk_pdf_');
        $fpdi = new Fpdi();

        $processedCount = 0;

        foreach ($assessments as $assessment) {
            try {
                $rawPdf = self::renderSingleAssessmentPdfContent($assessment);

                $pageCount = $fpdi->setSourceFile(StreamReader::createByString($rawPdf));
                for ($page = 1; $page <= $pageCount; $page++) {
                    $tplId = $fpdi->importPage($page);
                    $size = $fpdi->getTemplateSize($tplId);
                    $fpdi->AddPage($size['orientation'], [$size['width'], $size['height']]);
                    $fpdi->useTemplate($tplId);
                }

                $processedCount++;
            } catch (\Throwable $e) {
                Log::error('SkillGapBulkPdfExporter: Failed to export assessment ID ' . $assessment->id, [
                    'error' => $e->getMessage(),
                ]);
            }

            unset($rawPdf);
            gc_collect_cycles();
        }

        if ($processedCount === 0) {
            // Create a fallback blank page if no valid records were processed
            $fpdi->AddPage('P', [210, 297]);
            $fpdi->SetFont('Helvetica', '', 14);
            $fpdi->Cell(0, 20, 'No skill gap assessment reports available to display.', 0, 1, 'C');
        }

        $fpdi->Output('F', $outputPath);

        return $outputPath;
    }

    /**
     * Generate and download the combined PDF as a streamed binary file response.
     *
     * @param iterable<SkillGapAssessment> $assessments
     */
    public static function downloadCombinedPdf(iterable $assessments, string $filename = 'skill-gap-assessments.pdf'): BinaryFileResponse
    {
        $tempPath = self::generateCombinedPdfFile($assessments);

        return response()->download($tempPath, $filename, [
            'Content-Type' => 'application/pdf',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Render a single assessment PDF into binary string, scaled to fit exactly 1 page.
     */
    public static function renderSingleAssessmentPdfContent(SkillGapAssessment $assessment): string
    {
        $data = SkillGapAssessmentReportBuilder::build($assessment);
        $rowCount = (int) ($data['rowCount'] ?? 10);

        $minScale = 0.36;
        $maxScale = 1.50;
        $start = SkillGapAssessmentReportBuilder::startingScaleForRowCount($rowCount);
        $start = max($minScale, min($maxScale, $start));

        // Attempt 1: Fast render using calibrated starting scale
        [$pdf, $pages] = self::renderPdfAtScale($data, $rowCount, $start);

        if ($pages <= 1) {
            return $pdf->output();
        }

        // If it slightly overflowed, step down scale until it fits on 1 page
        $scale = round($start - 0.04, 2);
        while ($scale >= $minScale) {
            [$pdf, $pages] = self::renderPdfAtScale($data, $rowCount, $scale);
            if ($pages <= 1) {
                return $pdf->output();
            }
            $scale = round($scale - 0.04, 2);
        }

        // Fallback: minimal scale
        [$pdf] = self::renderPdfAtScale($data, $rowCount, $minScale);

        return $pdf->output();
    }

    /**
     * @return array{0: DomPdfWrapper, 1: int}
     */
    protected static function renderPdfAtScale(array $data, int $rowCount, float $scale): array
    {
        $data['type'] = SkillGapAssessmentReportBuilder::typographyForRowCount($rowCount, $scale);

        $pdf = Pdf::loadView(SkillGapAssessmentReportBuilder::resolvePdfView($data['vendor'] ?? null), $data)
            ->setPaper('a4', 'portrait')
            ->setOption('defaultFont', 'DejaVu Sans')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', false);

        $pdf->render();

        $pages = (int) $pdf->getDomPDF()->get_canvas()->get_page_count();

        return [$pdf, max(1, $pages)];
    }
}
