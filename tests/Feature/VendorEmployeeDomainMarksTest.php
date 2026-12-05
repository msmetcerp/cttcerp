<?php

use App\Exports\VendorEmployeeDomainMarksTemplateExport;
use App\Filament\Resources\VendorEmployees\Pages\ListVendorEmployees;
use App\Imports\VendorEmployeeDomainMarksImport;
use App\Livewire\SkillGapWiringBoard;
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
use Filament\Actions\ActionGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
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

    // 4 categories x 4 criteria = 16 criteria.
    $domainConfig = [
        0 => ['full' => 5, 'pass' => 2],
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

    // Employee 1: job_role_id is null on employee row, set on submitted assessment.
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

    // Employee 2: 0 assessments & job_role_id = null (exported on Unassigned sheet).
    $empWithoutAssessment = VendorEmployee::create([
        'vendor_id' => $vendor->id,
        'job_role_id' => null,
        'employee_ref_no' => '16082',
        'name' => 'Aashima Jain',
    ]);

    // Employee 3: assigned role + draft assessment.
    $empDraftOnly = VendorEmployee::create([
        'vendor_id' => $vendor->id,
        'job_role_id' => $jobRole->id,
        'employee_ref_no' => '16083',
        'name' => 'Bikash Das',
    ]);

    $draftAssessment = SkillGapAssessment::create([
        'vendor_employee_id' => $empDraftOnly->id,
        'job_role_id' => $jobRole->id,
        'assessment_date' => '2026-06-19',
        'status' => SkillGapAssessment::STATUS_DRAFT,
    ]);

    // Employee 4: other vendor (must not be exported or modified).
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
        'empDraftOnly',
        'draftAssessment',
    );
}

it('exports multi-sheet domain marks excel with Skill Category header row and Unassigned sheet', function () {
    $fixture = seedDomainMarksFixture();

    $export = new VendorEmployeeDomainMarksTemplateExport($fixture['vendor']);
    $sheets = $export->sheets();

    expect($sheets)->toHaveCount(2);
    expect($sheets[0]->title())->toBe('ASSOCIATE MANAGER (ALL)');
    expect($sheets[1]->title())->toBe('Unassigned');

    $roleRows = $sheets[0]->array();
    // 3 header rows + 2 assigned employees (Bikash Das, Dinesh Kumar).
    expect($roleRows)->toHaveCount(5);
    expect($roleRows[0])->toHaveCount(51);

    // Row 1: Skill Category headers spaced across 12 columns each.
    expect($roleRows[0][0])->toBe('ID');
    expect($roleRows[0][1])->toBe('Employee Name');
    expect($roleRows[0][2])->toBe('Job Role');
    expect($roleRows[0][3])->toBe('Safety & Compliance Competency');
    expect($roleRows[0][15])->toBe('Behavioral Competency');
    expect($roleRows[0][27])->toBe('Technical & Functional Competency');
    expect($roleRows[0][39])->toBe('Quality Management Competency');

    // Row 2: Criteria descriptions; Row 3: Full Mark, Pass Mark, Secured Mark.
    expect($roleRows[1][3])->toBe('Assessment Criteria 0-1 description');
    expect($roleRows[2][3])->toBe('Full Mark');
    expect($roleRows[2][4])->toBe('Pass Mark');
    expect($roleRows[2][5])->toBe('Secured Mark');

    // Row 4: Bikash Das, Row 5: Dinesh Kumar.
    expect($roleRows[3][0])->toBe('16083');
    expect($roleRows[3][2])->toBe('ASSOCIATE MANAGER (ALL)');
    expect($roleRows[4][0])->toBe('11153');
    expect($roleRows[4][2])->toBe('ASSOCIATE MANAGER (ALL)');

    // Unassigned sheet has Aashima Jain with empty Job Role column.
    $unassignedRows = $sheets[1]->array();
    expect($unassignedRows)->toHaveCount(4);
    expect($unassignedRows[3][0])->toBe('16082');
    expect($unassignedRows[3][1])->toBe('Aashima Jain');
    expect($unassignedRows[3][2])->toBe('');
});

it('imports multi-sheet domain marks excel, persists per-criterion marks, and updates PDF report data', function () {
    $fixture = seedDomainMarksFixture();
    $user = User::factory()->create();

    $binary = Excel::raw(
        new VendorEmployeeDomainMarksTemplateExport($fixture['vendor']),
        \Maatwebsite\Excel\Excel::XLSX
    );

    $tempPath = tempnam(sys_get_temp_dir(), 'domain_marks_') . '.xlsx';
    file_put_contents($tempPath, $binary);

    // Sheet 0 row 5 is Dinesh Kumar (rows 1..3 headers, row 4 Bikash, row 5 Dinesh).
    $spreadsheet = IOFactory::load($tempPath);
    $sheet = $spreadsheet->getSheet(0);

    // Category 2 (indices 8..11): enter 18, 18, 18, 18 => total 72 out of 80.
    for ($idx = 8; $idx <= 11; $idx++) {
        $colLetter = Coordinate::stringFromColumnIndex(6 + ($idx * 3));
        $sheet->setCellValue("{$colLetter}5", 18);
    }

    // Category 3 (indices 12..15): enter 1, 1, 0, 0 => total 2 out of 20.
    foreach ([12 => 1, 13 => 1, 14 => 0, 15 => 0] as $idx => $val) {
        $colLetter = Coordinate::stringFromColumnIndex(6 + ($idx * 3));
        $sheet->setCellValue("{$colLetter}5", $val);
    }

    IOFactory::createWriter($spreadsheet, 'Xlsx')->save($tempPath);

    $import = new VendorEmployeeDomainMarksImport($fixture['vendor']->id, actor: $user);
    $import->import($tempPath);
    @unlink($tempPath);

    expect($import->updated)->toBe(1);
    expect($import->unchanged)->toBe(2);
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

    $criterion8 = $latest->criteria->firstWhere('assessment_criteria_id', $fixture['criteriaList'][8]->id);
    expect((float) $criterion8->domain_marks_secured)->toBe(18.0);
    expect((int) $criterion8->marks_secured)->toBe(4);

    $report = SkillGapAssessmentReportBuilder::build($latest);
    expect((float) $report['domainObtained'])->toBe(74.0);
});

it('shows legacy category-level secured mark on 1st criterion only for employees who have assigned marks, and re-imports cleanly', function () {
    $fixture = seedDomainMarksFixture();
    $user = User::factory()->create();

    // Assign legacy category-level marks only to Bikash Das (no per-criterion domain_marks_secured rows).
    $fixture['draftAssessment']->update([
        'domain_marks_by_category' => [
            'Safety & Compliance Competency' => [
                'full_marks' => 20,
                'pass_marks' => 8,
                'secured' => 15,
            ],
        ],
        'competency_marks' => 15,
    ]);

    $export = new VendorEmployeeDomainMarksTemplateExport($fixture['vendor']);
    $roleRows = $export->sheets()[0]->array();

    // Row 3 is Bikash Das (has legacy Safety = 15): Safety crit 1 shows 20/8/15; crit 2..4 show 0/0/''.
    expect($roleRows[3][3])->toBe(20);
    expect($roleRows[3][4])->toBe(8);
    expect($roleRows[3][5])->toBe(15);
    expect($roleRows[3][6])->toBe(0);
    expect($roleRows[3][7])->toBe(0);
    expect($roleRows[3][8])->toBe('');

    // Row 4 is Dinesh Kumar (no Safety marks assigned): stays at Job Role 5/2/'' across all 4 Safety criteria.
    expect($roleRows[4][3])->toBe(5);
    expect($roleRows[4][4])->toBe(2);
    expect($roleRows[4][5])->toBe('');
    expect($roleRows[4][6])->toBe(5);

    // Re-importing the exported file untouched should keep Bikash Unchanged with zero errors.
    $binary = Excel::raw($export, \Maatwebsite\Excel\Excel::XLSX);
    $tempPath = tempnam(sys_get_temp_dir(), 'legacy_fallback_') . '.xlsx';
    file_put_contents($tempPath, $binary);

    $unchangedImport = new VendorEmployeeDomainMarksImport($fixture['vendor']->id, actor: $user);
    $unchangedImport->import($tempPath);
    expect($unchangedImport->errors)->toBe([]);
    expect($unchangedImport->unchanged)->toBe(3);

    // Edit Bikash's Safety slot 1 from 15 -> 16 and re-import: updates cleanly within category total 20.
    $spreadsheet = IOFactory::load($tempPath);
    $spreadsheet->getSheet(0)->setCellValue('F4', 16);
    IOFactory::createWriter($spreadsheet, 'Xlsx')->save($tempPath);

    $updatedImport = new VendorEmployeeDomainMarksImport($fixture['vendor']->id, actor: $user);
    $updatedImport->import($tempPath);
    @unlink($tempPath);

    expect($updatedImport->errors)->toBe([]);
    expect($updatedImport->updated)->toBe(1);

    $fresh = $fixture['draftAssessment']->fresh('criteria');
    expect($fresh->domain_marks_by_category['Safety & Compliance Competency']['secured'])->toEqual(16);
    expect((float) $fresh->competency_marks)->toBe(16.0);
});

it('rejects out-of-range domain marks on import without mutating the assessment', function () {
    $fixture = seedDomainMarksFixture();
    $user = User::factory()->create();

    $binary = Excel::raw(
        new VendorEmployeeDomainMarksTemplateExport($fixture['vendor']),
        \Maatwebsite\Excel\Excel::XLSX
    );

    $tempPath = tempnam(sys_get_temp_dir(), 'domain_marks_err_') . '.xlsx';
    file_put_contents($tempPath, $binary);

    $spreadsheet = IOFactory::load($tempPath);
    // Index 8 has Full Mark = 20; put 25 (invalid) on Dinesh Kumar (row 5).
    $colLetter = Coordinate::stringFromColumnIndex(6 + (8 * 3));
    $spreadsheet->getSheet(0)->setCellValue("{$colLetter}5", 25);
    IOFactory::createWriter($spreadsheet, 'Xlsx')->save($tempPath);

    $import = new VendorEmployeeDomainMarksImport($fixture['vendor']->id, actor: $user);
    $import->import($tempPath);
    @unlink($tempPath);

    expect($import->updated)->toBe(0);
    expect($import->errors)->not->toBeEmpty();
    expect($fixture['latestAssessment']->fresh()->competency_marks)->toBeNull();
});

it('places bulkUploadDomainMarks as 4th option without job_role_id field and executes multi-sheet upload', function () {
    Storage::fake('local');
    $fixture = seedDomainMarksFixture();

    $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->assignRole($role);
    $this->actingAs($user);

    $component = Livewire::test(ListVendorEmployees::class);

    $page = $component->instance();
    $reflection = new ReflectionMethod($page, 'getHeaderActions');
    $reflection->setAccessible(true);
    $headerActions = $reflection->invoke($page);
    /** @var ActionGroup $group */
    $group = $headerActions[0];
    $actionNames = array_keys($group->getActions());

    expect($actionNames[3] ?? null)->toBe('bulkUploadDomainMarks');

    $binary = Excel::raw(
        new VendorEmployeeDomainMarksTemplateExport($fixture['vendor']),
        \Maatwebsite\Excel\Excel::XLSX
    );

    $tempPath = tempnam(sys_get_temp_dir(), 'lw_domain_') . '.xlsx';
    file_put_contents($tempPath, $binary);
    $spreadsheet = IOFactory::load($tempPath);
    $colLetter = Coordinate::stringFromColumnIndex(6 + (8 * 3));
    $spreadsheet->getSheet(0)->setCellValue("{$colLetter}5", 15);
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

it('handles multiple job roles on separate sheets, creates drafts for Unassigned rows, and overrides marks on re-upload', function () {
    $fixture = seedDomainMarksFixture();
    $user = User::factory()->create();

    // Add a Maintenance Job Role with its own criteria.
    $maintenanceRole = JobRole::create(['name' => 'Maintenance']);
    $categories = SkillCategory::query()->orderBy('id')->get();
    $sortOrder = 1;
    $maintFirstTechCrit = null;

    foreach ($categories as $catIdx => $category) {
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
            if ($catIdx === 2 && $i === 1) {
                $maintFirstTechCrit = $crit;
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

    $export = new VendorEmployeeDomainMarksTemplateExport($fixture['vendor']);
    expect(collect($export->sheets())->map->title()->all())
        ->toBe(['ASSOCIATE MANAGER (ALL)', 'Maintenance', 'Unassigned']);

    $binary = Excel::raw($export, \Maatwebsite\Excel\Excel::XLSX);
    $tempPath = tempnam(sys_get_temp_dir(), 'multi_role_') . '.xlsx';
    file_put_contents($tempPath, $binary);

    $spreadsheet = IOFactory::load($tempPath);
    // Sheet 1 (Maintenance), row 4 (Zafar): Safety slot 1 = 4, Technical slot 1 = 9.
    $safetyCol = Coordinate::stringFromColumnIndex(6);
    $techCol = Coordinate::stringFromColumnIndex(6 + (8 * 3));
    $spreadsheet->getSheet(1)->setCellValue("{$safetyCol}4", 4);
    $spreadsheet->getSheet(1)->setCellValue("{$techCol}4", 9);

    // Sheet 2 (Unassigned), row 4 (Aashima Jain): Safety slot 1 = 4, Technical slot 1 = 15.
    $spreadsheet->getSheet(2)->setCellValue("{$safetyCol}4", 4);
    $spreadsheet->getSheet(2)->setCellValue("{$techCol}4", 15);
    IOFactory::createWriter($spreadsheet, 'Xlsx')->save($tempPath);

    $import = new VendorEmployeeDomainMarksImport($fixture['vendor']->id, actor: $user);
    $import->import($tempPath);
    @unlink($tempPath);

    expect($import->errors)->toBe([]);
    expect($import->updated)->toBe(2);

    $freshMaint = $maintAssessment->fresh('criteria');
    expect((float) $freshMaint->competency_marks)->toBe(13.0);
    expect((float) $freshMaint->criteria->firstWhere('assessment_criteria_id', $maintFirstTechCrit->id)->domain_marks_secured)->toBe(9.0);

    $aashimaDraft = SkillGapAssessment::where('vendor_employee_id', $fixture['empWithoutAssessment']->id)->first();
    expect($aashimaDraft)->not->toBeNull();
    expect($aashimaDraft->status)->toBe(SkillGapAssessment::STATUS_DRAFT);
    expect((float) $aashimaDraft->competency_marks)->toBe(19.0);

    // Re-export and override Aashima's Safety mark 4 -> 3 while keeping Technical = 15.
    $reBinary = Excel::raw(new VendorEmployeeDomainMarksTemplateExport($fixture['vendor']), \Maatwebsite\Excel\Excel::XLSX);
    $rePath = tempnam(sys_get_temp_dir(), 'override_multi_') . '.xlsx';
    file_put_contents($rePath, $reBinary);

    $reSheet = IOFactory::load($rePath);
    $reSheet->getSheet(0)->setCellValue("{$safetyCol}4", 3); // Aashima is now on ASSOCIATE MANAGER (ALL) sorted first!
    $reSheet->getSheet(0)->setCellValue("{$techCol}4", '');
    IOFactory::createWriter($reSheet, 'Xlsx')->save($rePath);

    $reImport = new VendorEmployeeDomainMarksImport($fixture['vendor']->id, actor: $user);
    $reImport->import($rePath);
    @unlink($rePath);

    expect($reImport->errors)->toBe([]);
    expect($reImport->updated)->toBe(1);
    expect((float) $aashimaDraft->fresh()->competency_marks)->toBe(18.0);
});

it('attaches criteria to a new job role with 0 default competency and domain marks without touching existing roles', function () {
    $fixture = seedDomainMarksFixture();
    $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->assignRole($role);
    $this->actingAs($user);

    $newRole = JobRole::create(['name' => 'NEW EMPTY ROLE']);
    $existingCriterion = $fixture['criteriaList'][0]; // catalog max=5, pass=2; ASSOCIATE MANAGER has domain=5/2

    Livewire::test(SkillGapWiringBoard::class, ['jobRoleId' => $newRole->id])
        ->call('attachCriteriaToJobRole', $existingCriterion->id);

    $attached = $newRole->assessmentCriterias()->whereKey($existingCriterion->id)->first();
    expect($attached)->not->toBeNull();
    expect((int) $attached->pivot->min_marks)->toBe(0);
    expect((int) $attached->pivot->max_marks)->toBe(0);
    expect((int) $attached->pivot->pass_marks)->toBe(0);
    expect((int) $attached->pivot->domain_min_marks)->toBe(0);
    expect((int) $attached->pivot->domain_max_marks)->toBe(0);
    expect((int) $attached->pivot->domain_pass_marks)->toBe(0);

    // Existing job role pivot marks remain untouched.
    $oldAttached = $fixture['jobRole']->assessmentCriterias()->whereKey($existingCriterion->id)->first();
    expect((int) $oldAttached->pivot->max_marks)->toBe(5);
    expect((int) $oldAttached->pivot->domain_max_marks)->toBe(5);
    expect((int) $oldAttached->pivot->domain_pass_marks)->toBe(2);
});

it('updates Job Role Full Mark and Pass Mark when edited in bulk domain marks upload and keeps draft form in sync', function () {
    $fixture = seedDomainMarksFixture();
    $user = User::factory()->create();

    $binary = Excel::raw(new VendorEmployeeDomainMarksTemplateExport($fixture['vendor']), \Maatwebsite\Excel\Excel::XLSX);
    $tempPath = tempnam(sys_get_temp_dir(), 'domain_fp_sync_') . '.xlsx';
    file_put_contents($tempPath, $binary);

    // Edit Safety slot 0 Full=10, Pass=4 and Secured=8 on Bikash Das (sheet 0 row 4).
    $spreadsheet = IOFactory::load($tempPath);
    $sheet = $spreadsheet->getSheet(0);
    $sheet->setCellValue('D4', 10)->setCellValue('E4', 4)->setCellValue('F4', 8);
    IOFactory::createWriter($spreadsheet, 'Xlsx')->save($tempPath);

    $import = new VendorEmployeeDomainMarksImport($fixture['vendor']->id, actor: $user);
    $import->import($tempPath);
    @unlink($tempPath);

    expect($import->errors)->toBe([]);
    expect($import->rolesUpdated)->toBe(1);
    expect($import->updated)->toBe(1);

    $pivot = $fixture['jobRole']->assessmentCriterias()->whereKey($fixture['criteriaList'][0]->id)->first()->pivot;
    expect((int) $pivot->domain_max_marks)->toBe(10);
    expect((int) $pivot->domain_pass_marks)->toBe(4);

    $freshDraft = $fixture['draftAssessment']->fresh();
    expect($freshDraft->domain_marks_by_category['Safety & Compliance Competency']['full_marks'])->toBe(25); // 10+5+5+5
    expect($freshDraft->domain_marks_by_category['Safety & Compliance Competency']['secured'])->toEqual(8);
});
