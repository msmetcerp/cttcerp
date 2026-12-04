<?php

use App\Exports\VendorEmployeeDomainMarksTemplateExport;
use App\Filament\Resources\VendorEmployees\Pages\ListVendorEmployees;
use App\Imports\VendorEmployeeDomainMarksImport;
use App\Models\AssessmentCriteria;
use App\Models\JobRole;
use App\Models\SkillCategory;
use App\Models\SkillGapAssessment;
use App\Models\SkillGapAssessmentCriteria;
use App\Models\SpecificSkill;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorEmployee;
use App\Support\SkillGapAssessmentReportBuilder;
use App\Support\VendorDomainMarksHelper;
use Filament\Actions\ActionGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function seedDomainMarksFixture(): array
{
    $vendor = Vendor::create(['name' => 'BALCO Vedanta Limited']);
    $otherVendor = Vendor::create(['name' => 'Other Vendor Ltd']);

    $jobRole = JobRole::create(['name' => 'ASSOCIATE MANAGER (ALL)']);

    $categories = [
        SkillCategory::create(['name' => 'Safety & Compliance Competency']),
        SkillCategory::create(['name' => 'Behavioral Competency']),
        SkillCategory::create(['name' => 'Technical & Functional Competency']),
        SkillCategory::create(['name' => 'Quality Management Competency']),
    ];

    // 4 categories x 4 criteria = 16 criteria (matching the report structure).
    // Categories 1 & 2 have 0 domain marks; Category 3 has 4x20=80 (pass 4x12=48); Category 4 has 4x5=20 (pass 4x2=8).
    $domainConfig = [
        0 => ['full' => 0, 'pass' => 0],
        1 => ['full' => 0, 'pass' => 0],
        2 => ['full' => 20, 'pass' => 12],
        3 => ['full' => 5, 'pass' => 2],
    ];

    $criteriaList = [];
    $sortOrder = 1;

    foreach ($categories as $catIdx => $category) {
        for ($i = 1; $i <= 4; $i++) {
            $skill = SpecificSkill::create([
                'name' => "Skill {$catIdx}-{$i}",
                'skill_category_id' => $category->id,
            ]);

            $criteria = AssessmentCriteria::create([
                'specific_skill_id' => $skill->id,
                'description' => "Assessment Criteria {$catIdx}-{$i} description",
                'min_marks' => 0,
                'max_marks' => 5,
                'pass_marks' => 2,
            ]);

            $jobRole->assessmentCriterias()->attach($criteria->id, [
                'min_marks' => 0,
                'max_marks' => 5,
                'pass_marks' => 2,
                'domain_min_marks' => 0,
                'domain_max_marks' => $domainConfig[$catIdx]['full'],
                'domain_pass_marks' => $domainConfig[$catIdx]['pass'],
                'sort_order' => $sortOrder++,
            ]);

            $criteriaList[] = $criteria;
        }
    }

    // Employee 1: job_role_id is null on employee row, only set on submitted assessment (like BALCO screenshot).
    $empWithAssessment = VendorEmployee::create([
        'vendor_id' => $vendor->id,
        'job_role_id' => null,
        'employee_ref_no' => '11153',
        'name' => 'Dinesh Kumar',
    ]);

    $olderAssessment = SkillGapAssessment::create([
        'vendor_employee_id' => $empWithAssessment->id,
        'job_role_id' => $jobRole->id,
        'assessment_date' => '2026-06-01',
        'status' => SkillGapAssessment::STATUS_SUBMITTED,
    ]);
    $olderAssessment->forceFill(['updated_at' => now()->subDays(5)])->saveQuietly();

    $latestAssessment = SkillGapAssessment::create([
        'vendor_employee_id' => $empWithAssessment->id,
        'job_role_id' => $jobRole->id,
        'assessment_date' => '2026-06-18',
        'status' => SkillGapAssessment::STATUS_SUBMITTED,
    ]);

    foreach ($criteriaList as $criteria) {
        SkillGapAssessmentCriteria::create([
            'skill_gap_assessment_id' => $latestAssessment->id,
            'assessment_criteria_id' => $criteria->id,
            'marks_secured' => 4,
        ]);
    }

    // Employee 2: 0 assessments (should appear in template with empty Job Role, skipped on upload).
    $empWithoutAssessment = VendorEmployee::create([
        'vendor_id' => $vendor->id,
        'job_role_id' => null,
        'employee_ref_no' => '16082',
        'name' => 'Aashima Jain',
    ]);

    // Employee 3: only a draft assessment (not completed -> Job Role must stay empty in template).
    $empDraftOnly = VendorEmployee::create([
        'vendor_id' => $vendor->id,
        'job_role_id' => $jobRole->id,
        'employee_ref_no' => '16083',
        'name' => 'Bikash Das',
    ]);

    SkillGapAssessment::create([
        'vendor_employee_id' => $empDraftOnly->id,
        'job_role_id' => $jobRole->id,
        'assessment_date' => '2026-06-19',
        'status' => SkillGapAssessment::STATUS_DRAFT,
    ]);

    // Employee 3: belongs to another vendor (must not appear in BALCO template or be updated).
    VendorEmployee::create([
        'vendor_id' => $otherVendor->id,
        'job_role_id' => $jobRole->id,
        'employee_ref_no' => '99999',
        'name' => 'Other Vendor Emp',
    ]);

    return compact(
        'vendor',
        'otherVendor',
        'jobRole',
        'criteriaList',
        'empWithAssessment',
        'olderAssessment',
        'latestAssessment',
        'empWithoutAssessment',
    );
}

it('exports a 51-column domain marks excel template with Job Role shown only for completed assessments', function () {
    $fixture = seedDomainMarksFixture();

    $detectedRole = VendorDomainMarksHelper::resolveJobRoleForVendor($fixture['vendor']->id);
    expect($detectedRole?->id)->toBe($fixture['jobRole']->id);

    $export = new VendorEmployeeDomainMarksTemplateExport($fixture['vendor'], $detectedRole);
    $rows = $export->array();

    // 2 header rows + 3 employees belonging to the selected vendor.
    expect($rows)->toHaveCount(5);
    // 3 + (16 * 3) = 51 columns.
    expect($rows[0])->toHaveCount(51);
    expect($rows[1])->toHaveCount(51);
    expect($rows[0][0])->toBe('ID');
    expect($rows[0][1])->toBe('Employee Name');
    expect($rows[0][2])->toBe('Job Role');
    expect($rows[0][3])->toBe('Assessment Criteria 0-1 description');
    expect($rows[1][3])->toBe('Full Mark');
    expect($rows[1][4])->toBe('Pass Mark');
    expect($rows[1][5])->toBe('Secured Mark');

    // Employee rows ordered by name: Aashima Jain (no role), Bikash Das (assigned role on employee), Dinesh Kumar (completed assessment).
    expect($rows[2][0])->toBe('16082');
    expect($rows[2][1])->toBe('Aashima Jain');
    expect($rows[2][2])->toBe('');

    expect($rows[3][0])->toBe('16083');
    expect($rows[3][1])->toBe('Bikash Das');
    expect($rows[3][2])->toBe('ASSOCIATE MANAGER (ALL)');

    expect($rows[4][0])->toBe('11153');
    expect($rows[4][1])->toBe('Dinesh Kumar');
    expect($rows[4][2])->toBe('ASSOCIATE MANAGER (ALL)');

    // Category 2 (criteria index 8..11) has Full=20, Pass=12, Secured='' (blank).
    $cat2FirstCriterionFullCol = 3 + (8 * 3);
    expect($rows[4][$cat2FirstCriterionFullCol])->toBe(20);
    expect($rows[4][$cat2FirstCriterionFullCol + 1])->toBe(12);
    expect($rows[4][$cat2FirstCriterionFullCol + 2])->toBe('');
});

it('imports filled domain marks excel, saves per-criterion marks, updates latest submitted assessment, and updates PDF data', function () {
    $fixture = seedDomainMarksFixture();
    $user = User::factory()->create();

    $binary = Excel::raw(
        new VendorEmployeeDomainMarksTemplateExport($fixture['vendor'], $fixture['jobRole']),
        \Maatwebsite\Excel\Excel::XLSX
    );

    $tempPath = tempnam(sys_get_temp_dir(), 'domain_marks_') . '.xlsx';
    file_put_contents($tempPath, $binary);

    // Fill Secured Mark columns for Dinesh Kumar (row 5 in Excel: row 3=Aashima, row 4=Bikash, row 5=Dinesh).
    $spreadsheet = IOFactory::load($tempPath);
    $sheet = $spreadsheet->getActiveSheet();

    // Category 2 (indices 8..11): enter 18, 18, 18, 18 => total 72 out of 80.
    for ($idx = 8; $idx <= 11; $idx++) {
        $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(6 + ($idx * 3));
        $sheet->setCellValue("{$colLetter}5", 18);
    }

    // Category 3 (indices 12..15): enter 1, 1, 0, 0 => total 2 out of 20.
    $cat3Values = [12 => 1, 13 => 1, 14 => 0, 15 => 0];
    foreach ($cat3Values as $idx => $val) {
        $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(6 + ($idx * 3));
        $sheet->setCellValue("{$colLetter}5", $val);
    }

    $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
    $writer->save($tempPath);

    $import = new VendorEmployeeDomainMarksImport($fixture['vendor']->id, actor: $user);
    Excel::import($import, $tempPath);
    @unlink($tempPath);

    expect($import->updated)->toBe(1);
    expect($import->unchanged)->toBe(2); // Aashima Jain (0 reports) & Bikash Das both have blank secured marks.
    expect($import->skipped)->toBe(0);
    expect($import->notFound)->toBe([]);
    expect($import->errors)->toBe([]);

    $latest = $fixture['latestAssessment']->fresh('criteria');
    $older = $fixture['olderAssessment']->fresh();

    expect($older->competency_marks)->toBeNull();
    expect((float) $latest->competency_marks)->toBe(74.0);
    expect($latest->domain_marks_by_category['Technical & Functional Competency']['secured'])->toEqual(72);
    expect($latest->domain_marks_by_category['Quality Management Competency']['secured'])->toEqual(2);
    expect($latest->domain_marks_by_category['Safety & Compliance Competency']['secured'])->toBeNull();

    // Verify per-criterion domain_marks_secured persisted and Operational marks_secured preserved.
    $criterion8 = $latest->criteria->firstWhere('assessment_criteria_id', $fixture['criteriaList'][8]->id);
    expect((float) $criterion8->domain_marks_secured)->toBe(18.0);
    expect((int) $criterion8->marks_secured)->toBe(4);

    // Verify PDF report builder reflects updated marks.
    $report = SkillGapAssessmentReportBuilder::build($latest);
    expect((float) $report['domainObtained'])->toBe(74.0);
    expect($report['domainMarksByCategory']['Technical & Functional Competency']['secured'])->toEqual(72);
    expect($report['domainMarksByCategory']['Quality Management Competency']['secured'])->toEqual(2);

    // Verify re-downloading the template pre-fills existing Secured Marks (and keeps unsaved criteria blank).
    $reExportRows = (new VendorEmployeeDomainMarksTemplateExport($fixture['vendor'], $fixture['jobRole']))->array();
    expect($reExportRows[4][3 + (8 * 3) + 2])->toBe(18);
    expect($reExportRows[4][3 + (12 * 3) + 2])->toBe(1);
    expect($reExportRows[4][3 + (14 * 3) + 2])->toBe(0);
    expect($reExportRows[4][3 + (0 * 3) + 2])->toBe('');
});

it('rejects out-of-range domain marks on import without mutating the assessment', function () {
    $fixture = seedDomainMarksFixture();
    $user = User::factory()->create();

    $binary = Excel::raw(
        new VendorEmployeeDomainMarksTemplateExport($fixture['vendor'], $fixture['jobRole']),
        \Maatwebsite\Excel\Excel::XLSX
    );

    $tempPath = tempnam(sys_get_temp_dir(), 'domain_marks_err_') . '.xlsx';
    file_put_contents($tempPath, $binary);

    $spreadsheet = IOFactory::load($tempPath);
    $sheet = $spreadsheet->getActiveSheet();

    // Index 8 has Full Mark = 20; put 25 (invalid) on Dinesh Kumar (row 5).
    $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(6 + (8 * 3));
    $sheet->setCellValue("{$colLetter}5", 25);

    IOFactory::createWriter($spreadsheet, 'Xlsx')->save($tempPath);

    $import = new VendorEmployeeDomainMarksImport($fixture['vendor']->id, actor: $user);
    Excel::import($import, $tempPath);
    @unlink($tempPath);

    expect($import->updated)->toBe(0);
    expect($import->errors)->not->toBeEmpty();
    expect($fixture['latestAssessment']->fresh()->competency_marks)->toBeNull();
});

it('places bulkUploadDomainMarks as the 4th option in ListVendorEmployees actions and executes template download and upload', function () {
    Storage::fake('local');
    $fixture = seedDomainMarksFixture();

    $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->assignRole($role);
    $this->actingAs($user);

    $component = Livewire::test(ListVendorEmployees::class);

    // Inspect the ActionGroup items order.
    $page = $component->instance();
    $reflection = new ReflectionMethod($page, 'getHeaderActions');
    $reflection->setAccessible(true);
    $headerActions = $reflection->invoke($page);
    /** @var ActionGroup $group */
    $group = $headerActions[0];
    $actionNames = array_keys($group->getActions());

    expect($actionNames[3] ?? null)->toBe('bulkUploadDomainMarks');

    // Create an uploaded Excel file from the template with a mark filled in.
    $binary = Excel::raw(
        new VendorEmployeeDomainMarksTemplateExport($fixture['vendor'], $fixture['jobRole']),
        \Maatwebsite\Excel\Excel::XLSX
    );

    $tempPath = tempnam(sys_get_temp_dir(), 'lw_domain_') . '.xlsx';
    file_put_contents($tempPath, $binary);
    $spreadsheet = IOFactory::load($tempPath);
    $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(6 + (8 * 3));
    $spreadsheet->getActiveSheet()->setCellValue("{$colLetter}5", 15);
    IOFactory::createWriter($spreadsheet, 'Xlsx')->save($tempPath);

    $uploaded = new UploadedFile(
        $tempPath,
        'domain-marks.xlsx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        null,
        true
    );

    $component->callAction('bulkUploadDomainMarks', data: [
        'vendor_id' => $fixture['vendor']->id,
        'file' => $uploaded,
    ])->assertHasNoActionErrors();

    @unlink($tempPath);

    expect((float) $fixture['latestAssessment']->fresh()->competency_marks)->toBe(15.0);
});

it('maps 4x4 category-slot domain marks across employees with differing Job Role technical criteria', function () {
    $fixture = seedDomainMarksFixture();
    $user = User::factory()->create();

    // Create a second JobRole sharing categories 0 & 1, but with DIFFERENT criteria descriptions in categories 2 & 3.
    $maintenanceRole = JobRole::create(['name' => 'Maintenance']);
    $categories = SkillCategory::query()->orderBy('id')->get();
    $maintTechCriteria = [];
    $sortOrder = 1;

    foreach ($categories as $catIdx => $category) {
        if ($catIdx < 2) {
            foreach (array_slice($fixture['criteriaList'], $catIdx * 4, 4) as $sharedCrit) {
                $maintenanceRole->assessmentCriterias()->attach($sharedCrit->id, [
                    'min_marks' => 0,
                    'max_marks' => 5,
                    'pass_marks' => 2,
                    'domain_min_marks' => 0,
                    'domain_max_marks' => 5,
                    'domain_pass_marks' => 2,
                    'sort_order' => $sortOrder++,
                ]);
            }
        } else {
            for ($i = 1; $i <= 4; $i++) {
                $skill = SpecificSkill::create([
                    'name' => "Maint Skill {$catIdx}-{$i}",
                    'skill_category_id' => $category->id,
                ]);
                $crit = AssessmentCriteria::create([
                    'specific_skill_id' => $skill->id,
                    'description' => "Maintenance-specific criteria {$catIdx}-{$i}",
                    'min_marks' => 0,
                    'max_marks' => 5,
                    'pass_marks' => 2,
                ]);
                $maintenanceRole->assessmentCriterias()->attach($crit->id, [
                    'min_marks' => 0,
                    'max_marks' => 5,
                    'pass_marks' => 2,
                    'domain_min_marks' => 0,
                    'domain_max_marks' => $catIdx === 2 ? 10 : 5,
                    'domain_pass_marks' => $catIdx === 2 ? 6 : 2,
                    'sort_order' => $sortOrder++,
                ]);
                $maintTechCriteria[] = $crit;
            }
        }
    }

    $maintEmp = VendorEmployee::create([
        'vendor_id' => $fixture['vendor']->id,
        'job_role_id' => $maintenanceRole->id,
        'employee_ref_no' => '90001',
        'name' => 'Zafar Maintenance',
    ]);

    $maintAssessment = SkillGapAssessment::create([
        'vendor_employee_id' => $maintEmp->id,
        'job_role_id' => $maintenanceRole->id,
        'assessment_date' => '2026-06-20',
        'status' => SkillGapAssessment::STATUS_SUBMITTED,
    ]);

    // Export template using the vendor's primary JobRole (ASSOCIATE MANAGER (ALL)).
    $binary = Excel::raw(
        new VendorEmployeeDomainMarksTemplateExport($fixture['vendor'], $fixture['jobRole']),
        \Maatwebsite\Excel\Excel::XLSX
    );

    $tempPath = tempnam(sys_get_temp_dir(), 'cross_role_') . '.xlsx';
    file_put_contents($tempPath, $binary);

    // Zafar Maintenance is the last alphabetical row (row 6). Fill Technical columns (indices 8..11) with 9, 8, 7, 6 => 30.
    $spreadsheet = IOFactory::load($tempPath);
    $sheet = $spreadsheet->getActiveSheet();
    $techVals = [8 => 9, 9 => 8, 10 => 7, 11 => 6];
    foreach ($techVals as $idx => $val) {
        $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(6 + ($idx * 3));
        $sheet->setCellValue("{$colLetter}6", $val);
    }
    IOFactory::createWriter($spreadsheet, 'Xlsx')->save($tempPath);

    $import = new VendorEmployeeDomainMarksImport($fixture['vendor']->id, defaultJobRole: $fixture['jobRole'], actor: $user);
    Excel::import($import, $tempPath);
    @unlink($tempPath);

    expect($import->errors)->toBe([]);
    expect($import->updated)->toBe(1);

    $fresh = $maintAssessment->fresh('criteria');
    expect((float) $fresh->competency_marks)->toBe(30.0);
    expect($fresh->domain_marks_by_category['Technical & Functional Competency']['secured'])->toEqual(30);
    expect((float) $fresh->criteria->firstWhere('assessment_criteria_id', $maintTechCriteria[0]->id)->domain_marks_secured)->toBe(9.0);
});

it('creates a draft assessment and uploads safety/technical marks for an employee with no job role or prior reports, and overrides existing marks on re-upload', function () {
    $fixture = seedDomainMarksFixture();
    $user = User::factory()->create();

    // Update category 0 slot 0 full mark to 5 so we can fill Safety slot 1 + Technical slot 1.
    $fixture['jobRole']->assessmentCriterias()->updateExistingPivot($fixture['criteriaList'][0]->id, [
        'domain_max_marks' => 5,
        'domain_pass_marks' => 2,
    ]);

    // Aashima Jain (row 3 in export) has job_role_id = null and 0 assessments.
    $binary = Excel::raw(
        new VendorEmployeeDomainMarksTemplateExport($fixture['vendor'], $fixture['jobRole']),
        \Maatwebsite\Excel\Excel::XLSX
    );

    $tempPath = tempnam(sys_get_temp_dir(), 'no_role_draft_') . '.xlsx';
    file_put_contents($tempPath, $binary);

    $spreadsheet = IOFactory::load($tempPath);
    $sheet = $spreadsheet->getActiveSheet();
    // Safety slot 0 (criteria idx 0) = 4, Technical slot 0 (criteria idx 8) = 15 on row 3 (Aashima Jain).
    $safetyCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(6);
    $techCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(6 + (8 * 3));
    $sheet->setCellValue("{$safetyCol}3", 4);
    $sheet->setCellValue("{$techCol}3", 15);
    IOFactory::createWriter($spreadsheet, 'Xlsx')->save($tempPath);

    // Import without passing defaultJobRole; role should be inferred from template headers.
    $import = new VendorEmployeeDomainMarksImport($fixture['vendor']->id, actor: $user);
    Excel::import($import, $tempPath);
    @unlink($tempPath);

    expect($import->errors)->toBe([]);
    expect($import->notFound)->toBe([]);
    expect($import->updated)->toBe(1);

    $draft = SkillGapAssessment::where('vendor_employee_id', $fixture['empWithoutAssessment']->id)->first();
    expect($draft)->not->toBeNull();
    expect($draft->status)->toBe(SkillGapAssessment::STATUS_DRAFT);
    expect((int) $draft->job_role_id)->toBe($fixture['jobRole']->id);
    expect((float) $draft->competency_marks)->toBe(19.0);
    expect((float) $draft->criteria()->firstWhere('assessment_criteria_id', $fixture['criteriaList'][0]->id)->domain_marks_secured)->toBe(4.0);

    // Re-upload overriding Safety from 4 -> 3 while keeping Technical blank (should keep Technical = 15).
    $reBinary = Excel::raw(
        new VendorEmployeeDomainMarksTemplateExport($fixture['vendor'], $fixture['jobRole']),
        \Maatwebsite\Excel\Excel::XLSX
    );
    $rePath = tempnam(sys_get_temp_dir(), 'override_mark_') . '.xlsx';
    file_put_contents($rePath, $reBinary);

    $reSheet = IOFactory::load($rePath);
    $reSheet->getActiveSheet()->setCellValue("{$safetyCol}3", 3);
    $reSheet->getActiveSheet()->setCellValue("{$techCol}3", '');
    IOFactory::createWriter($reSheet, 'Xlsx')->save($rePath);

    $reImport = new VendorEmployeeDomainMarksImport($fixture['vendor']->id, actor: $user);
    Excel::import($reImport, $rePath);
    @unlink($rePath);

    expect($reImport->errors)->toBe([]);
    expect($reImport->updated)->toBe(1);

    $freshDraft = $draft->fresh('criteria');
    expect((float) $freshDraft->criteria->firstWhere('assessment_criteria_id', $fixture['criteriaList'][0]->id)->domain_marks_secured)->toBe(3.0);
    expect((float) $freshDraft->criteria->firstWhere('assessment_criteria_id', $fixture['criteriaList'][8]->id)->domain_marks_secured)->toBe(15.0);
    expect((float) $freshDraft->competency_marks)->toBe(18.0);

    // Re-downloading template after draft creation should now show the employee's assigned assessment Job Role and updated marks.
    $afterExport = (new VendorEmployeeDomainMarksTemplateExport($fixture['vendor'], $fixture['jobRole']))->array();
    $aashimaRow = collect(array_slice($afterExport, 2))->firstWhere(0, '16082');
    expect($aashimaRow[2])->toBe('ASSOCIATE MANAGER (ALL)');
    expect($aashimaRow[5])->toBe(3);
});
