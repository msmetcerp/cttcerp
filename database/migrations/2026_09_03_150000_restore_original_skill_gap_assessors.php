<?php

use App\Models\SkillGapAssessment;
use App\Models\VendorSkillGapAssignment;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Exact map of original assessor IDs for assessments (from pre-migration database snapshot)
        $originalAssessorMap = [
            1 => 2, 2 => 2, 4 => 2, 8 => 2,
            6 => 429,
            // Assessor 32 (PRATYUSH RANJAN MISHRA)
            9 => 32, 11 => 32, 13 => 32, 17 => 32, 19 => 32, 21 => 32, 25 => 32, 27 => 32, 29 => 32, 30 => 32,
            33 => 32, 34 => 32, 37 => 32, 38 => 32, 41 => 32, 44 => 32, 47 => 32, 50 => 32, 52 => 32, 54 => 32,
            57 => 32, 58 => 32, 60 => 32, 61 => 32, 64 => 32, 68 => 32, 72 => 32, 77 => 32, 79 => 32, 86 => 32,
            88 => 32, 90 => 32, 92 => 32, 95 => 32, 97 => 32, 101 => 32, 103 => 32, 105 => 32, 107 => 32, 109 => 32,
            111 => 32, 114 => 32, 115 => 32, 116 => 32, 118 => 32, 120 => 32, 122 => 32, 125 => 32, 131 => 32, 132 => 32,
            135 => 32, 138 => 32, 140 => 32, 143 => 32, 147 => 32, 148 => 32, 150 => 32, 153 => 32, 155 => 32, 158 => 32,
            161 => 32, 163 => 32, 165 => 32, 168 => 32, 169 => 32, 172 => 32, 176 => 32, 180 => 32, 182 => 32, 184 => 32,
            187 => 32, 190 => 32, 192 => 32, 197 => 32, 202 => 32, 204 => 32, 206 => 32, 209 => 32, 210 => 32, 212 => 32,
            215 => 32, 216 => 32, 220 => 32, 221 => 32, 222 => 32, 227 => 32, 229 => 32, 230 => 32, 232 => 32, 235 => 32,
            239 => 32, 247 => 32, 248 => 32, 249 => 32, 250 => 32, 251 => 32, 252 => 32, 255 => 32, 259 => 32, 267 => 32,
            268 => 32, 269 => 32, 270 => 32, 271 => 32,
            // Assessor 186 (ASISH KUMAR PANDA)
            7 => 186, 10 => 186, 12 => 186, 15 => 186, 16 => 186, 18 => 186, 22 => 186, 24 => 186, 26 => 186, 28 => 186,
            31 => 186, 32 => 186, 36 => 186, 40 => 186, 43 => 186, 46 => 186, 48 => 186, 51 => 186, 53 => 186, 56 => 186,
            59 => 186, 62 => 186, 63 => 186, 66 => 186, 69 => 186, 73 => 186, 76 => 186, 80 => 186, 82 => 186, 85 => 186,
            87 => 186, 89 => 186, 93 => 186, 96 => 186, 100 => 186, 102 => 186, 104 => 186, 106 => 186, 108 => 186, 110 => 186,
            112 => 186, 113 => 186, 117 => 186, 119 => 186, 123 => 186, 124 => 186, 127 => 186, 128 => 186, 129 => 186, 133 => 186,
            136 => 186, 139 => 186, 142 => 186, 144 => 186, 146 => 186, 149 => 186, 151 => 186, 152 => 186, 154 => 186, 157 => 186,
            159 => 186, 160 => 186, 162 => 186, 164 => 186, 167 => 186, 170 => 186, 173 => 186, 175 => 186, 178 => 186, 179 => 186,
            181 => 186, 183 => 186, 186 => 186, 189 => 186, 191 => 186, 194 => 186, 196 => 186, 198 => 186, 200 => 186, 201 => 186,
            203 => 186, 205 => 186, 208 => 186, 213 => 186, 218 => 186, 219 => 186, 224 => 186, 225 => 186, 228 => 186, 233 => 186,
            236 => 186, 238 => 186, 240 => 186, 253 => 186, 256 => 186, 258 => 186, 260 => 186,
            // Assessor 423 (SATYABRATA PANDAB)
            3 => 423, 5 => 423, 14 => 423, 20 => 423, 23 => 423, 35 => 423, 39 => 423, 42 => 423, 45 => 423, 49 => 423,
            55 => 423, 65 => 423, 67 => 423, 70 => 423, 71 => 423, 74 => 423, 75 => 423, 78 => 423, 81 => 423, 83 => 423,
            84 => 423, 91 => 423, 94 => 423, 98 => 423, 99 => 423, 121 => 423, 126 => 423, 130 => 423, 134 => 423, 137 => 423,
            141 => 423, 145 => 423, 156 => 423, 166 => 423, 171 => 423, 174 => 423, 177 => 423, 185 => 423, 188 => 423, 193 => 423,
            195 => 423, 199 => 423, 207 => 423, 211 => 423, 214 => 423, 217 => 423, 223 => 423, 226 => 423, 231 => 423, 234 => 423,
            237 => 423, 241 => 423, 242 => 423, 243 => 423, 244 => 423, 245 => 423, 246 => 423, 254 => 423, 257 => 423, 261 => 423,
            262 => 423, 263 => 423, 264 => 423, 265 => 423, 266 => 423,
        ];

        foreach ($originalAssessorMap as $id => $assessorId) {
            SkillGapAssessment::where('id', $id)->update(['assessor_id' => $assessorId]);
        }

        // 2. For assessments with ID > 271: check changes_log to recover original assessor
        $higherAssessments = SkillGapAssessment::where('id', '>', 271)->get();
        foreach ($higherAssessments as $assessment) {
            $realAssessorId = null;

            if (is_array($assessment->changes_log)) {
                foreach ($assessment->changes_log as $entry) {
                    $uid = $entry['user_id'] ?? null;
                    if (in_array($uid, [32, 186, 423, 429, 2])) {
                        $realAssessorId = $uid;
                        break;
                    }
                    if (isset($entry['original_assessor_id']) && in_array($entry['original_assessor_id'], [32, 186, 423, 429, 2])) {
                        $realAssessorId = $entry['original_assessor_id'];
                        break;
                    }
                }
            }

            if ($realAssessorId) {
                $assessment->update(['assessor_id' => $realAssessorId]);
            }
        }

        // 3. Clear invalid cross-assessor links on assignments
        DB::statement('
            UPDATE vendor_skill_gap_assignments v
            JOIN skill_gap_assessments a ON v.skill_gap_assessment_id = a.id
            SET v.skill_gap_assessment_id = NULL
            WHERE v.assessor_id != a.assessor_id
        ');

        // 4. Properly link each assessment to the matching assessor assignment
        $allAssessments = SkillGapAssessment::all();
        foreach ($allAssessments as $assessment) {
            if (!$assessment->vendor_employee_id || !$assessment->assessor_id) {
                continue;
            }

            $assignment = VendorSkillGapAssignment::where('vendor_employee_id', $assessment->vendor_employee_id)
                ->where('assessor_id', $assessment->assessor_id)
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
    }
};
