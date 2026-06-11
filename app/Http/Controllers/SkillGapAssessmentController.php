<?php

namespace App\Http\Controllers;

use App\Models\SkillGapAssessment;
use App\Support\SkillGapAssessmentReportBuilder;
use Barryvdh\DomPDF\Facade\Pdf;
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

        $pdf = null;
        $scale = 1.0;

        for ($attempt = 0; $attempt < 12; $attempt++) {
            $data['type'] = SkillGapAssessmentReportBuilder::typographyForRowCount($rowCount, $scale);

            $pdf = Pdf::loadView('pdf.skill-gap-assessment', $data)
                ->setPaper('a4', 'portrait')
                ->setOption('defaultFont', 'DejaVu Sans')
                ->setOption('isHtml5ParserEnabled', true)
                ->setOption('isRemoteEnabled', false);

            $pdf->render();

            if ($pdf->getDomPDF()->get_canvas()->get_page_count() <= 1) {
                break;
            }

            $scale -= 0.08;
        }

        $filename = 'skill-gap-assessment-' . $skillGapAssessment->id . '.pdf';

        if ($request->boolean('download')) {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }
}
