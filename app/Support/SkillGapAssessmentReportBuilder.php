<?php

namespace App\Support;

use App\Models\JobRole;
use App\Models\SkillCategory;
use App\Models\SkillGapAssessment;
use App\Models\Vendor;
use App\Support\JobRoleCriteriaOrdering;
use Illuminate\Support\Facades\Storage;

class SkillGapAssessmentReportBuilder
{
    public static function resolveVendorTemplateKey(?Vendor $vendor): ?string
    {
        if (! $vendor) {
            return null;
        }

        $name = mb_strtolower(trim((string) $vendor->name));

        if (str_contains($name, 'facor') || str_contains($name, 'ferro alloys')) {
            return 'facor';
        }

        if (str_contains($name, 'balco') || str_contains($name, 'bharat aluminium')) {
            return 'balco';
        }

        return null;
    }

    public static function resolvePdfView(?Vendor $vendor): string
    {
        $view = match (self::resolveVendorTemplateKey($vendor)) {
            'facor' => 'pdf.facor-skill-gap-template',
            'balco' => 'pdf.balco-skill-gap-template',
            default => 'pdf.demo-skill-gap-template',
        };

        return view()->exists($view) ? $view : 'pdf.skill-gap-assessment';
    }

    public static function resolveFormView(?Vendor $vendor): string
    {
        $view = match (self::resolveVendorTemplateKey($vendor)) {
            'facor' => 'livewire.facor-skill-gap-form-template',
            'balco' => 'livewire.balco-skill-gap-form-template',
            default => 'livewire.demo-skill-gap-form-template',
        };

        return view()->exists($view) ? $view : 'livewire.skill-gap-assessment-form';
    }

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
        $domainByCategory = is_array($assessment->domain_marks_by_category)
            ? $assessment->domain_marks_by_category
            : [];

        $domainResolved = self::resolveDomainMarksForReport($groupedCriteria, $domainByCategory);
        $domainFull = $domainResolved['total_full'];
        $domainObtained = $domainResolved['total_obtained'];

        if ($domainObtained <= 0 && ! $domainResolved['has_secured'] && is_numeric($assessment->competency_marks)) {
            $domainObtained = (float) $assessment->competency_marks;
        }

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
            'domainMarksByCategory' => $domainResolved['by_category'],
            'domainFull' => $domainFull,
            'domainObtained' => $domainObtained,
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
     * Typography for the PDF. $scale is absolute (not multiplied by row density):
     * higher = larger text/photos/margins. The PDF controller binary-searches the
     * largest $scale that still fits on one A4 page.
     */
    public static function typographyForRowCount(int $rowCount, float $scale = 1.0): array
    {
        // Keep a soft hint so default previews without fit still stay dense for long tables.
        if ($scale === 1.0 && func_num_args() < 2) {
            $scale = match (true) {
                $rowCount <= 8 => 1.08,
                $rowCount <= 12 => 0.98,
                $rowCount <= 16 => 0.88,
                $rowCount <= 20 => 0.78,
                $rowCount <= 26 => 0.68,
                default => 0.58,
            };
        }

        $scale = max(0.32, min(1.55, $scale));

        $cellPad = match (true) {
            $scale >= 1.25 => '3px 5px',
            $scale >= 1.10 => '2px 4px',
            $scale >= 0.95 => '2px 3px',
            $scale >= 0.75 => '1px 2px',
            $scale >= 0.55 => '0px 1px',
            default => '0px 1px',
        };

        $tablePad = match (true) {
            $scale >= 1.20 => '3px 3px',
            $scale >= 1.00 => '2px 2px',
            $scale >= 0.80 => '1px 2px',
            default => '0px 1px',
        };

        $lineHeight = match (true) {
            $scale >= 1.15 => '1.28',
            $scale >= 0.95 => '1.18',
            $scale >= 0.75 => '1.12',
            $scale >= 0.55 => '1.06',
            default => '1.0',
        };

        $tableLineHeight = match (true) {
            $scale >= 1.15 => '1.2',
            $scale >= 0.95 => '1.12',
            $scale >= 0.75 => '1.08',
            $scale >= 0.55 => '1.02',
            default => '1.0',
        };

        $photoW = max(32, (int) round(56 * $scale));
        $photoH = max(42, (int) round(74 * $scale));
        $photoColPct = max(6, min(10, (int) round(8 * min(1.15, $scale))));
        $pageMargin = max(4, (int) round(14 * min(1.2, $scale)));
        $sectionPad = match (true) {
            $scale >= 1.15 => '3px 8px',
            $scale >= 0.95 => '2px 6px',
            $scale >= 0.75 => '1px 4px',
            $scale >= 0.55 => '1px 3px',
            default => '0px 2px',
        };

        // Floors stay low so dense multi-category reports can still fit one page.
        $table = max(3.4, round(6.6 * $scale, 2));
        $skillCategory = max(3.5, round(7.0 * $scale, 2));
        $specificSkill = max(3.4, round(5.8 * $scale, 2));
        $numColBody = max(3.4, round(6.6 * $scale, 2));
        $body = max(4.2, round(7.4 * $scale, 2));
        $empField = max(4.6, round(7.6 * $scale, 2));
        $summary = max(3.8, round(6.0 * $scale, 2));

        return [
            'scale' => round($scale, 3),
            'body' => $body,
            'table' => $table,
            'skillCategory' => $skillCategory,
            'specificSkill' => $specificSkill,
            'numColBody' => $numColBody,
            'label' => max(4.6, round(7.6 * $scale, 2)),
            'empField' => $empField,
            'summary' => $summary,
            'h1' => max(8.0, round(14.5 * $scale, 2)),
            'h2' => max(6.0, round(10 * $scale, 2)),
            'h3' => max(7.0, round(12 * $scale, 2)),
            'section' => max(5.2, round(8.2 * $scale, 2)),
            'empTitle' => max(5.5, round(8.6 * $scale, 2)),
            'docNum' => max(5.5, round(8.8 * $scale, 2)),
            'small' => max(4.2, round(6.4 * $scale, 2)),
            'footer' => max(4.2, round(6.2 * $scale, 2)),
            'cellPad' => $cellPad,
            'tablePad' => $tablePad,
            'sectionPad' => $sectionPad,
            'lineHeight' => $lineHeight,
            'tableLineHeight' => $tableLineHeight,
            'pageMargin' => $pageMargin,
            'logoMaxH' => max(24, (int) round(58 * min(1.25, $scale))),
            'photoW' => $photoW,
            'photoH' => $photoH,
            'photoColPct' => $photoColPct,
        ];
    }

    /**
     * Starting scale guess for one-page binary search (by criteria row volume).
     */
    public static function startingScaleForRowCount(int $rowCount): float
    {
        return match (true) {
            $rowCount <= 8 => 1.15,
            $rowCount <= 12 => 1.05,
            $rowCount <= 16 => 0.95,
            $rowCount <= 20 => 0.85,
            $rowCount <= 26 => 0.72,
            default => 0.60,
        };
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
                        'domain_max_marks' => (int) ($criteria->pivot->domain_max_marks ?? 0),
                        'domain_pass_marks' => (int) ($criteria->pivot->domain_pass_marks ?? 0),
                        'marks_secured' => $saved?->marks_secured,
                        'domain_marks_secured' => $saved?->domain_marks_secured,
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
                'domain_marks_secured' => $saved->domain_marks_secured,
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

    /**
     * Resolve domain full/pass/secured for PDF/report.
     * Prefer assessment snapshot; fall back to skill_categories master; then auto-split.
     *
     * @param  array<string, list<array<string, mixed>>>  $groupedCriteria
     * @param  array<string, mixed>  $stored
     * @return array{
     *   by_category: array<string, array{full_marks: int, pass_marks: int, secured: float|null}>,
     *   total_full: int,
     *   total_obtained: float,
     *   has_secured: bool
     * }
     */
    public static function resolveDomainMarksForReport(array $groupedCriteria, array $stored): array
    {
        $categoryNames = array_keys($groupedCriteria);
        $masters = SkillCategory::query()
            ->whereIn('name', $categoryNames)
            ->get(['name', 'domain_full_marks', 'domain_pass_marks'])
            ->keyBy('name');

        $byCategory = [];
        $autoIndexes = [];
        $totalFull = 0;
        $totalObtained = 0.0;
        $hasSecured = false;

        foreach ($categoryNames as $index => $name) {
            $entry = $stored[$name] ?? null;
            $full = null;
            $pass = null;
            $secured = null;

            if (is_array($entry)) {
                if (isset($entry['full_marks']) && is_numeric($entry['full_marks'])) {
                    $full = max(0, (int) $entry['full_marks']);
                }
                if (isset($entry['pass_marks']) && is_numeric($entry['pass_marks'])) {
                    $pass = max(0, (int) $entry['pass_marks']);
                }
                $securedRaw = $entry['secured'] ?? $entry['marks'] ?? null;
                if ($securedRaw !== null && $securedRaw !== '' && is_numeric($securedRaw)) {
                    $secured = (float) $securedRaw;
                    $hasSecured = true;
                }
            } elseif ($entry !== null && $entry !== '' && is_numeric($entry)) {
                $secured = (float) $entry;
                $hasSecured = true;
            }

            if ($secured === null) {
                $criteriaSecuredValues = collect($groupedCriteria[$name] ?? [])
                    ->filter(fn ($r) => isset($r['domain_marks_secured']) && is_numeric($r['domain_marks_secured']));

                if ($criteriaSecuredValues->isNotEmpty()) {
                    $secured = (float) $criteriaSecuredValues->sum(fn ($r) => (float) $r['domain_marks_secured']);
                    $hasSecured = true;
                }
            }

            if ($full === null) {
                $criteriaDomainFull = collect($groupedCriteria[$name] ?? [])->sum(fn ($r) => max(0, (int) ($r['domain_max_marks'] ?? 0)));
                $criteriaDomainPass = collect($groupedCriteria[$name] ?? [])->sum(fn ($r) => max(0, (int) ($r['domain_pass_marks'] ?? 0)));

                if ($criteriaDomainFull > 0) {
                    $full = $criteriaDomainFull;
                    if ($pass === null) {
                        $pass = min($criteriaDomainPass, $full);
                    }
                } else {
                    $master = $masters->get($name);
                    if ($master?->domain_full_marks !== null && $master->domain_full_marks !== '') {
                        $full = max(0, (int) $master->domain_full_marks);
                        if ($pass === null && $master->domain_pass_marks !== null && $master->domain_pass_marks !== '') {
                            $pass = max(0, (int) $master->domain_pass_marks);
                        }
                    } else {
                        $autoIndexes[] = $index;
                        $byCategory[$name] = null; // fill later
                        continue;
                    }
                }
            }

            if ($pass === null) {
                $pass = (int) round($full * 0.6);
            }
            $pass = min($pass, $full);

            if ($secured !== null) {
                $secured = max(0, min($full, $secured));
                $totalObtained += $secured;
            }

            $byCategory[$name] = [
                'full_marks' => $full,
                'pass_marks' => $pass,
                'secured' => $secured,
            ];
            $totalFull += $full;
        }

        $autoCount = count($autoIndexes);
        if ($autoCount > 0) {
            $pool = max(0, 100 - $totalFull);
            $base = intdiv($pool, $autoCount);
            $remainder = $pool % $autoCount;

            foreach ($autoIndexes as $i => $categoryIndex) {
                $name = $categoryNames[$categoryIndex];
                $full = $base + ($i < $remainder ? 1 : 0);
                $pass = (int) round($full * 0.6);
                $secured = null;

                $entry = $stored[$name] ?? null;
                if (is_array($entry)) {
                    $securedRaw = $entry['secured'] ?? $entry['marks'] ?? null;
                    if ($securedRaw !== null && $securedRaw !== '' && is_numeric($securedRaw)) {
                        $secured = max(0, min($full, (float) $securedRaw));
                        $hasSecured = true;
                        $totalObtained += $secured;
                    }
                } elseif ($entry !== null && $entry !== '' && is_numeric($entry)) {
                    $secured = max(0, min($full, (float) $entry));
                    $hasSecured = true;
                    $totalObtained += $secured;
                }

                $byCategory[$name] = [
                    'full_marks' => $full,
                    'pass_marks' => $pass,
                    'secured' => $secured,
                ];
                $totalFull += $full;
            }
        }

        return [
            'by_category' => $byCategory,
            'total_full' => $totalFull > 0 ? $totalFull : 100,
            'total_obtained' => $totalObtained,
            'has_secured' => $hasSecured,
        ];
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
