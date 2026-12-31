<?php

namespace App\Http\Controllers;

use App\Models\SkillGapAssessment;
use App\Support\SkillGapAssessmentReportBuilder;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfWrapper;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

class SkillGapAssessmentController extends Controller
{
    use AuthorizesRequests;

    public function pdf(Request $request, SkillGapAssessment $skillGapAssessment)
    {
        $this->authorize('viewPdf', $skillGapAssessment);

        $data = SkillGapAssessmentReportBuilder::build($skillGapAssessment);
        $rowCount = $data['rowCount'];

        // Largest typography that still fits one A4 page (grows when there is free space).
        [$pdf] = $this->fitPdfToOnePage($data, $rowCount);

        $filename = 'skill-gap-assessment-' . $skillGapAssessment->id . '.pdf';

        if ($request->boolean('download')) {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }

    /**
     * Binary-search the largest scale that keeps the report on a single page.
     *
     * @return array{0: DomPdfWrapper, 1: float}
     */
    protected function fitPdfToOnePage(array $data, int $rowCount): array
    {
        $minScale = 0.36;
        $maxScale = 1.50;
        $start = SkillGapAssessmentReportBuilder::startingScaleForRowCount($rowCount);
        $start = max($minScale, min($maxScale, $start));

        $bestPdf = null;
        $bestScale = $minScale;

        // Seed with starting guess so the common case is often 1–2 extra renders only.
        [$pdf, $pages] = $this->renderPdfAtScale($data, $rowCount, $start);

        if ($pages <= 1) {
            $bestPdf = $pdf;
            $bestScale = $start;
            $lo = $start;
            $hi = $maxScale;
        } else {
            $lo = $minScale;
            $hi = $start;
        }

        // Grow (or shrink) toward the largest single-page scale.
        for ($i = 0; $i < 12; $i++) {
            if ($hi - $lo < 0.025) {
                break;
            }

            $mid = round(($lo + $hi) / 2, 3);
            [$pdf, $pages] = $this->renderPdfAtScale($data, $rowCount, $mid);

            if ($pages <= 1) {
                $bestPdf = $pdf;
                $bestScale = $mid;
                $lo = $mid;
            } else {
                $hi = $mid;
            }
        }

        // If the seed itself overflowed, walk down until it fits.
        if ($bestPdf === null) {
            $scale = $start;
            while ($scale >= $minScale) {
                [$pdf, $pages] = $this->renderPdfAtScale($data, $rowCount, $scale);
                if ($pages <= 1) {
                    $bestPdf = $pdf;
                    $bestScale = $scale;
                    break;
                }
                $scale = round($scale - 0.04, 2);
            }
        }

        // Final render at best scale if last probe was not the keeper.
        if ($bestPdf === null) {
            [$bestPdf] = $this->renderPdfAtScale($data, $rowCount, $minScale);
            $bestScale = $minScale;
        } else {
            // One last render at the known-good scale so canvas/state is consistent.
            [$bestPdf] = $this->renderPdfAtScale($data, $rowCount, $bestScale);
        }

        return [$bestPdf, $bestScale];
    }

    /**
     * @return array{0: DomPdfWrapper, 1: int}
     */
    protected function renderPdfAtScale(array $data, int $rowCount, float $scale): array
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
