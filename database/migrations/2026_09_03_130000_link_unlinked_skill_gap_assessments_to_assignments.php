<?php

use App\Models\SkillGapAssessment;
use App\Models\VendorSkillGapAssignment;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $assessments = SkillGapAssessment::query()->get();

        foreach ($assessments as $assessment) {
            if (!$assessment->vendor_employee_id) {
                continue;
            }

            $hasLinked = VendorSkillGapAssignment::where('skill_gap_assessment_id', $assessment->id)->exists();
            if ($hasLinked) {
                continue;
            }

            $assignment = VendorSkillGapAssignment::query()
                ->where('vendor_employee_id', $assessment->vendor_employee_id)
                ->when($assessment->assessor_id, fn ($q) => $q->where('assessor_id', $assessment->assessor_id))
                ->whereNull('skill_gap_assessment_id')
                ->first();

            if ($assignment) {
                $assignment->update([
                    'skill_gap_assessment_id' => $assessment->id,
                    'status' => $assessment->isSubmitted() ? 'completed' : 'released',
                ]);
            }
        }
    }

    public function down(): void
    {
        // Keep links intact.
    }
};
