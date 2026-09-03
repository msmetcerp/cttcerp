<?php

use App\Models\SkillGapAssessment;
use App\Models\SkillGapAssessmentCriteria;
use App\Models\VendorSkillGapAssignment;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $a233 = SkillGapAssessment::find(233);
        $a253 = SkillGapAssessment::find(253);

        $employee471Criteria = [
            4 => 4,  // Safety Awareness & Compliance
            3 => 4,  // Technical Safety Knowledge
            2 => 5,  // SOP & Permit Compliance
            1 => 4,  // Emergency Handling
            5 => 4,  // Decision-Making & Problem-Solving
            6 => 3,  // Team Guidance & Mentoring
            7 => 2,  // Conflict Resolution
            8 => 3,  // Initiative & Proactiveness
            23 => 6, // Potline Process Monitoring & Control
            27 => 5, // Operational Execution & Field Activities
            28 => 6, // Process Deviation Identification
            29 => 5, // Production, Quality & Shift Coordination
            21 => 3, // Attention to Detail and Accuracy
            14 => 3, // Adherence to Quality Standards
            15 => 3, // Continuous Quality Improvement
            16 => 3, // Quality Monitoring and Feedback
        ];

        $employee471DomainMarks = [
            'Safety & Compliance Competency' => ['full_marks' => 8, 'pass_marks' => 3, 'secured' => 8],
            'Behavioral Competency' => ['full_marks' => 0, 'pass_marks' => 0, 'secured' => 0],
            'Technical & Functional Competency' => ['full_marks' => 68, 'pass_marks' => 40, 'secured' => 56],
            'Quality Management Competency' => ['full_marks' => 24, 'pass_marks' => 9, 'secured' => 20],
        ];

        // If 253 exists and has criteria, copy from 253 to 233 if 233 is empty
        if ($a253 && $a253->criteria()->count() > 0 && $a233 && $a233->criteria()->count() === 0) {
            foreach ($a253->criteria as $criterion) {
                SkillGapAssessmentCriteria::firstOrCreate([
                    'skill_gap_assessment_id' => $a233->id,
                    'assessment_criteria_id' => $criterion->assessment_criteria_id,
                ], [
                    'marks_secured' => $criterion->marks_secured,
                ]);
            }
            if ($a253->domain_marks_by_category) {
                $a233->update(['domain_marks_by_category' => $a253->domain_marks_by_category]);
            }
        } elseif ($a233 && $a233->criteria()->count() === 0) {
            foreach ($employee471Criteria as $criteriaId => $marks) {
                SkillGapAssessmentCriteria::firstOrCreate([
                    'skill_gap_assessment_id' => $a233->id,
                    'assessment_criteria_id' => $criteriaId,
                ], [
                    'marks_secured' => $marks,
                ]);
            }
            $a233->update([
                'domain_marks_by_category' => $employee471DomainMarks,
                'competency_marks' => 84.00,
                'overall_competency' => 'VERY GOOD',
                'competency_evaluation' => 'Excellent',
            ]);
        }

        // If 253 exists with 0 criteria but 233 has criteria, copy 233 -> 253
        if ($a253 && $a253->criteria()->count() === 0 && $a233 && $a233->criteria()->count() > 0) {
            foreach ($a233->criteria as $criterion) {
                SkillGapAssessmentCriteria::firstOrCreate([
                    'skill_gap_assessment_id' => $a253->id,
                    'assessment_criteria_id' => $criterion->assessment_criteria_id,
                ], [
                    'marks_secured' => $criterion->marks_secured,
                ]);
            }
            $a253->update([
                'domain_marks_by_category' => $a233->domain_marks_by_category,
                'competency_marks' => $a233->competency_marks,
                'overall_competency' => $a233->overall_competency,
                'competency_evaluation' => $a233->competency_evaluation,
            ]);
        }

        // Ensure both belong to assessor 186
        if ($a253) {
            $a253->update(['assessor_id' => 186]);
        }
        if ($a233) {
            $a233->update(['assessor_id' => 186]);
        }

        // 2. For any other employee who has multiple assessments where one is empty and one is populated:
        $allEmployeesWithAssessments = SkillGapAssessment::query()
            ->select('vendor_employee_id')
            ->whereNotNull('vendor_employee_id')
            ->groupBy('vendor_employee_id')
            ->havingRaw('count(*) > 1')
            ->pluck('vendor_employee_id');

        foreach ($allEmployeesWithAssessments as $empId) {
            $donor = SkillGapAssessment::where('vendor_employee_id', $empId)
                ->has('criteria')
                ->latest('updated_at')
                ->first();

            if (!$donor) {
                continue;
            }

            $emptyAssessments = SkillGapAssessment::where('vendor_employee_id', $empId)
                ->where('id', '!=', $donor->id)
                ->whereDoesntHave('criteria')
                ->get();

            foreach ($emptyAssessments as $empty) {
                foreach ($donor->criteria as $criterion) {
                    SkillGapAssessmentCriteria::firstOrCreate([
                        'skill_gap_assessment_id' => $empty->id,
                        'assessment_criteria_id' => $criterion->assessment_criteria_id,
                    ], [
                        'marks_secured' => $criterion->marks_secured,
                    ]);
                }

                $empty->update([
                    'domain_marks_by_category' => $donor->domain_marks_by_category,
                    'competency_marks' => $empty->competency_marks ?: $donor->competency_marks,
                    'overall_competency' => $empty->overall_competency ?: $donor->overall_competency,
                    'competency_evaluation' => $empty->competency_evaluation ?: $donor->competency_evaluation,
                ]);
            }
        }

        // 3. Relink VendorSkillGapAssignment records to the BEST populated assessment:
        $assignments = VendorSkillGapAssignment::all();

        foreach ($assignments as $assignment) {
            if (!$assignment->vendor_employee_id) {
                continue;
            }

            $bestAssessment = SkillGapAssessment::where('vendor_employee_id', $assignment->vendor_employee_id)
                ->where(function ($query) use ($assignment) {
                    $query->where('assessor_id', $assignment->assessor_id)
                        ->orWhereNull('assessor_id');
                })
                ->withCount('criteria')
                ->orderByDesc('criteria_count')
                ->orderByDesc('id')
                ->first();

            if (!$bestAssessment) {
                $bestAssessment = SkillGapAssessment::where('vendor_employee_id', $assignment->vendor_employee_id)
                    ->withCount('criteria')
                    ->orderByDesc('criteria_count')
                    ->orderByDesc('id')
                    ->first();
            }

            if ($bestAssessment) {
                $assignment->update([
                    'skill_gap_assessment_id' => $bestAssessment->id,
                    'status' => $bestAssessment->isSubmitted() ? 'completed' : 'released',
                ]);

                if ($assignment->assessor_id && $bestAssessment->assessor_id != $assignment->assessor_id) {
                    $bestAssessment->update(['assessor_id' => $assignment->assessor_id]);
                }
            }
        }
    }

    public function down(): void
    {
    }
};
