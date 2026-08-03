<?php

namespace App\Support;

use App\Models\JobRole;
use App\Models\SkillGapAssessment;
use App\Support\JobRoleCriteriaOrdering;
use Illuminate\Support\Facades\Storage;

class SkillGapAssessmentReportBuilder
{
    public static function build(SkillGapAssessment $assessment): array
    {
        $assessment->load([
            'vendorEmployee.vendor',
            'vendorEmployee.jobRole',
            'assessor',
            'criteria.assessmentCriteria.specificSkill.skillCategory',
            'jobRole',
        ]);

        $employee = $assessment->vendorEmployee;
        $vendor = $employee?->vendor;

        $groupedCriteria = self::buildGroupedCriteria($assessment);
        $marksSecured = self::buildMarksMap($assessment, $groupedCriteria);
        $rowCount = collect($groupedCriteria)->sum(fn (array $rows) => count($rows));

        $totalFull = 0;
        $totalObtained = 0;
        $categorySummary = [];

        foreach ($groupedCriteria as $categoryName => $rows) {
            $full = 0;
            $obtained = 0;

            foreach ($rows as $row) {
                $full += (int) ($row['max_marks'] ?? 0);
                $obtained += (int) ($marksSecured[$row['row_index']] ?? 0);
            }

            $categorySummary[] = [
                'name' => $categoryName,
                'full' => $full,
                'obtained' => $obtained,
            ];

            $totalFull += $full;
            $totalObtained += $obtained;
        }

        $type = self::typographyForRowCount($rowCount);
        $domainFull = 100;
        $domainObtained = is_numeric($assessment->competency_marks)
            ? (float) $assessment->competency_marks
            : 0.0;
        $overallFull = $totalFull + $domainFull;
        $overallObtained = $totalObtained + $domainObtained;

        return [
            'assessment' => $assessment,
            'vendor' => $vendor,
            'employee' => $employee,
            'assessorPunchCode' => $assessment->assessor?->username ?? '',
            'documentNumber' => self::documentNumber($assessment),
            'groupedCriteria' => $groupedCriteria,
            'marksSecured' => $marksSecured,
            'categorySummary' => $categorySummary,
            'totalFull' => $totalFull,
            'totalObtained' => $totalObtained,
            'performanceLevel' => self::performanceLevel($overallFull, (int) round($overallObtained)),
            'trainingNeeds' => $assessment->training_needs ?? '',
            'secondTrainingNeed' => $assessment->second_training_need ?? '',
            'vendorLogoDataUri' => self::imageToDataUri($vendor?->logo_path, maxWidth: 220, maxHeight: 80),
            'employeePhotoDataUri' => self::imageToDataUri(
                $employee?->photo_path,
                maxWidth: $type['photoW'] * 3,
                maxHeight: $type['photoH'] * 3,
            ),
            'cttcLogoDataUri' => self::imageToDataUri('images/cttc_logo.png', disk: 'public_path', maxWidth: 120, maxHeight: 80),
            'rowCount' => $rowCount,
            'type' => $type,
        ];
    }

    /**
     * Font sizes in pt — criteria table scales with row count; summary/remarks stay readable.
     */
    public static function typographyForRowCount(int $rowCount, float $scaleMultiplier = 1.0): array
    {
        $baseScale = match (true) {
            $rowCount <= 12 => 1.0,
            $rowCount <= 16 => 0.94,
            $rowCount <= 20 => 0.88,
            $rowCount <= 26 => 0.82,
            default => 0.76,
        };

        $scale = max(0.55, min(1.05, $baseScale * $scaleMultiplier));

        $cellPad = match (true) {
            $scale >= 0.92 => '2px 4px',
            $scale >= 0.82 => '2px 3px',
            default => '1px 3px',
        };

        $tablePad = match (true) {
            $scale >= 0.88 => '2px 3px',
            default => '1px 2px',
        };

        $lineHeight = $scale >= 0.85 ? '1.28' : '1.2';

        // Passport-style photo — tall enough to use the 6-row employee block height.
        $photoW = 58;
        $photoH = 80;
        $photoColPct = 8;

        $table = max(4.8, round(7.2 * $scale, 2));
        $skillCategory = 8;
        $specificSkill = 6;
        $numColBody = 9;
        $body = max(5.5, round(8.2 * $scale, 2));
        // Unified employee-details text size for labels and values.
        $empField = max(7.5, round(8.5 * $scale, 2));
        $summary = max(5.0, round(6.5 * $scale, 2));

        return [
            'scale' => round($scale, 3),
            'body' => $body,
            'table' => $table,
            'skillCategory' => $skillCategory,
            'specificSkill' => $specificSkill,
            'numColBody' => $numColBody,
            'label' => max(7.0, round(8.5 * $scale, 2)),
            'empField' => $empField,
            'summary' => $summary,
            'h1' => round(17 * $scale, 2),
            'h2' => round(11.5 * $scale, 2),
            'h3' => round(14 * $scale, 2),
            'section' => max(8.5, round(9.5 * $scale, 2)),
            'empTitle' => max(8.5, round(10.0 * $scale, 2)),
            'docNum' => max(9.0, round(10.5 * $scale, 2)),
            'small' => max(6.5, round(7.5 * $scale, 2)),
            'footer' => max(6.0, round(7.0 * $scale, 2)),
            'cellPad' => $cellPad,
            'tablePad' => $tablePad,
            'lineHeight' => $lineHeight,
            'logoMaxH' => (int) round(72 * $scale),
            'photoW' => $photoW,
            'photoH' => $photoH,
            'photoColPct' => $photoColPct,
        ];
    }

    public static function documentNumber(SkillGapAssessment $assessment): string
    {
        $year = $assessment->assessment_date
            ? $assessment->assessment_date->format('Y')
            : now()->format('Y');

        return $year . '0' . $assessment->id;
    }

    protected static function buildGroupedCriteria(SkillGapAssessment $assessment): array
    {
        $jobRole = $assessment->jobRole ?? $assessment->vendorEmployee?->jobRole;

        if ($jobRole) {
            $jobRole = JobRole::query()->find($jobRole->id);

            if ($jobRole) {
                $savedByCriteria = $assessment->criteria->keyBy('assessment_criteria_id');

                return JobRoleCriteriaOrdering::buildGroupedCriteria($jobRole, function ($criteria, $rowIndex) use ($savedByCriteria) {
                    $saved = $savedByCriteria->get($criteria->id);

                    return [
                        'row_index' => $rowIndex,
                        'criteria_id' => $criteria->id,
                        'specific_skill' => $criteria->specificSkill?->name ?? '',
                        'description' => $criteria->description,
                        'max_marks' => $criteria->pivot->max_marks ?? $criteria->max_marks ?? 5,
                        'pass_marks' => $criteria->pivot->pass_marks ?? $criteria->pass_marks ?? 2,
                        'marks_secured' => $saved?->marks_secured,
                    ];
                });
            }
        }

        $grouped = [];
        $rowIndex = 0;

        foreach ($assessment->criteria as $saved) {
            $criteria = $saved->assessmentCriteria;
            if (!$criteria) {
                continue;
            }

            $categoryName = $criteria->specificSkill?->skillCategory?->name ?? 'Uncategorized';

            $grouped[$categoryName][] = [
                'row_index' => $rowIndex,
                'criteria_id' => $criteria->id,
                'specific_skill' => $criteria->specificSkill?->name ?? '',
                'description' => $criteria->description,
                'max_marks' => $criteria->max_marks ?? 5,
                'pass_marks' => $criteria->pass_marks ?? 2,
                'marks_secured' => $saved->marks_secured,
            ];

            $rowIndex++;
        }

        return $grouped;
    }

    protected static function buildMarksMap(SkillGapAssessment $assessment, array $groupedCriteria): array
    {
        $marks = [];
        $savedByCriteria = $assessment->criteria->keyBy('assessment_criteria_id');
        $rowIndex = 0;

        foreach ($groupedCriteria as $rows) {
            foreach ($rows as $row) {
                $saved = $savedByCriteria->get($row['criteria_id']);
                $marks[$rowIndex] = $saved?->marks_secured ?? $row['marks_secured'] ?? '';
                $rowIndex++;
            }
        }

        return $marks;
    }

    public static function skillGap($marks, $passMarks): string
    {
        if ($marks === '' || $marks === null) {
            return '0';
        }

        $secured = (int) $marks;
        $pass = (int) $passMarks;

        if ($secured >= $pass) {
            return '0';
        }

        return (string) ($pass - $secured);
    }

    protected static function performanceLevel(int|float $totalFull, int|float $totalObtained): string
    {
        if ($totalFull <= 0 || $totalObtained <= 0) {
            return 'NA';
        }

        $scoreOutOf200 = ($totalObtained / $totalFull) * 200;

        return \App\Livewire\SkillGapAssessmentForm::competencyRatingForScoreOutOf200((float) $scoreOutOf200);
    }

    public static function imageToDataUri(?string $path, string $disk = 'public', int $maxWidth = 0, int $maxHeight = 0): ?string
    {
        if (blank($path)) {
            return null;
        }

        $fullPath = $disk === 'public_path'
            ? public_path($path)
            : Storage::disk('public')->path($path);

        if (!is_file($fullPath)) {
            return null;
        }

        $mime = mime_content_type($fullPath) ?: 'image/jpeg';

        if ($maxWidth > 0 || $maxHeight > 0) {
            $resized = self::resizeImage($fullPath, $maxWidth, $maxHeight);

            if ($resized !== null) {
                return 'data:' . $mime . ';base64,' . base64_encode($resized);
            }
        }

        return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($fullPath));
    }

    protected static function resizeImage(string $fullPath, int $maxWidth, int $maxHeight): ?string
    {
        if (!function_exists('imagecreatefromstring')) {
            return null;
        }

        $contents = @file_get_contents($fullPath);

        if ($contents === false) {
            return null;
        }

        $src = @imagecreatefromstring($contents);

        if ($src === false) {
            return null;
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);

        if ($srcW <= 0 || $srcH <= 0) {
            imagedestroy($src);

            return null;
        }

        $scale = 1.0;

        if ($maxWidth > 0) {
            $scale = min($scale, $maxWidth / $srcW);
        }

        if ($maxHeight > 0) {
            $scale = min($scale, $maxHeight / $srcH);
        }

        if ($scale >= 1) {
            imagedestroy($src);

            return null;
        }

        $dstW = max(1, (int) round($srcW * $scale));
        $dstH = max(1, (int) round($srcH * $scale));
        $dst = imagecreatetruecolor($dstW, $dstH);

        imagecopyresampled($dst, $src, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);
        imagedestroy($src);

        ob_start();
        imagejpeg($dst, null, 85);
        $binary = ob_get_clean();
        imagedestroy($dst);

        return $binary !== false ? $binary : null;
    }
}
