<?php

namespace App\Support;

use App\Models\SkillGapAssessment;
use App\Models\VendorEmployee;
use App\Models\VendorSkillGapAssignment;
use Illuminate\Support\Facades\DB;

class VendorEmployeeMerger
{
    /**
     * Employee fields back-filled onto the keeper from losers when the keeper's
     * value is empty. Existing keeper values are never overwritten.
     *
     * @var list<string>
     */
    public const FILLABLE_FIELDS = [
        'job_role_id', 'employee_ref_no', 'name', 'gate_pass_no', 'gender',
        'basic_qualification', 'grade', 'plant_area_location', 'department',
        'designation', 'trade', 'id_type', 'id_proof_no', 'phone_number',
        'address', 'photo_path',
    ];

    /**
     * Merge the given loser employees into the keeper, moving all skill gap
     * assessments and assignments, then deleting the losers.
     *
     * @param  iterable<VendorEmployee>  $losers
     * @return array{assessments_moved:int, assignments_moved:int, assignments_removed:int, losers_removed:int}
     */
    public static function merge(VendorEmployee $keeper, iterable $losers): array
    {
        $stats = [
            'assessments_moved' => 0,
            'assignments_moved' => 0,
            'assignments_removed' => 0,
            'losers_removed' => 0,
        ];

        DB::transaction(function () use ($keeper, $losers, &$stats) {
            foreach ($losers as $loser) {
                if ((int) $loser->id === (int) $keeper->id) {
                    continue;
                }

                // 1. Back-fill empty keeper fields from this loser (no overwrite).
                foreach (self::FILLABLE_FIELDS as $field) {
                    if (self::isBlank($keeper->{$field}) && ! self::isBlank($loser->{$field})) {
                        $keeper->{$field} = $loser->{$field};
                    }
                }

                // 2. Move assessments to the keeper.
                $stats['assessments_moved'] += SkillGapAssessment::where('vendor_employee_id', $loser->id)
                    ->update(['vendor_employee_id' => $keeper->id]);

                // 3. Move assignments, respecting the (vendor_employee_id, assessor_id) unique key.
                $loserAssignments = VendorSkillGapAssignment::where('vendor_employee_id', $loser->id)->get();

                foreach ($loserAssignments as $incoming) {
                    $existing = VendorSkillGapAssignment::where('vendor_employee_id', $keeper->id)
                        ->where('assessor_id', $incoming->assessor_id)
                        ->first();

                    if (! $existing) {
                        $incoming->update([
                            'vendor_employee_id' => $keeper->id,
                            'vendor_id' => $keeper->vendor_id,
                        ]);
                        $stats['assignments_moved']++;

                        continue;
                    }

                    // Collision: keep the stronger assignment, delete the weaker.
                    if (self::assignmentScore($incoming) > self::assignmentScore($existing)) {
                        $existing->delete();
                        $incoming->update([
                            'vendor_employee_id' => $keeper->id,
                            'vendor_id' => $keeper->vendor_id,
                        ]);
                        $stats['assignments_moved']++;
                    } else {
                        $incoming->delete();
                    }

                    $stats['assignments_removed']++;
                }

                // 4. Remove the now-empty duplicate employee.
                $loser->delete();
                $stats['losers_removed']++;
            }

            // 5. Ensure assessments on keeper are linked to matching assignments.
            $unlinkedKeeperAssignments = VendorSkillGapAssignment::where('vendor_employee_id', $keeper->id)
                ->whereNull('skill_gap_assessment_id')
                ->get();

            foreach ($unlinkedKeeperAssignments as $assignment) {
                $matchingAssessment = SkillGapAssessment::where('vendor_employee_id', $keeper->id)
                    ->where('assessor_id', $assignment->assessor_id)
                    ->latest('updated_at')
                    ->first();

                if ($matchingAssessment) {
                    $assignment->update([
                        'skill_gap_assessment_id' => $matchingAssessment->id,
                        'status' => $matchingAssessment->isSubmitted() ? 'completed' : 'released',
                    ]);
                }
            }

            $keeper->save();
        });

        return $stats;
    }

    public static function assignmentScore(VendorSkillGapAssignment $assignment): int
    {
        $statusRank = match ($assignment->status) {
            'completed' => 3,
            'released' => 2,
            'draft' => 1,
            default => 0,
        };

        return ($assignment->skill_gap_assessment_id ? 100 : 0) + $statusRank;
    }

    protected static function isBlank($value): bool
    {
        return $value === null || trim((string) $value) === '';
    }
}
