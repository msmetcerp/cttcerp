<?php

use App\Exports\JobRoleMarksTemplateExport;
use App\Filament\Resources\JobRoles\Pages\ListJobRoles;
use App\Imports\JobRoleMarksImport;
use App\Models\AssessmentCriteria;
use App\Models\JobRole;
use App\Models\SkillCategory;
use App\Models\SkillGapAssessment;
use App\Models\SpecificSkill;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorEmployee;
use App\Support\JobRoleBulkMarksHelper;
use Filament\Actions\ActionGroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function seedJobRoleBulkMarksFixture(): array
{
    $vendor = Vendor::create(['name' => 'BALCO Vedanta Limited']);
    $otherVendor = Vendor::create(['name' => 'Other Vendor Ltd']);

    $juniorEngineer = JobRole::create(['name' => 'Junior Engineer']);
    $general = JobRole::create(['name' => 'GENERAL']);
    $unrelatedRole = JobRole::create(['name' => 'TOP TAPPING']);

    $category = SkillCategory::create(['name' => 'Safety & Compliance Competency']);
    $skill1 = SpecificSkill::create(['name' => 'Safety Awareness & Compliance', 'skill_category_id' => $category->id]);
    $skill2 = SpecificSkill::create(['name' => 'Emergency Handling', 'skill_category_id' => $category->id]);

    $c1 = AssessmentCriteria::create([
        'specific_skill_id' => $skill1->id,
        'description' => 'Safety criteria 1',
        'min_marks' => 0,
        'max_marks' => 5,
        'pass_marks' => 2,
    ]);
    $c2 = AssessmentCriteria::create([
        'specific_skill_id' => $skill2->id,
        'description' => 'Emergency criteria 2',
        'min_marks' => 0,
        'max_marks' => 5,
        'pass_marks' => 2,
    ]);

    foreach ([$juniorEngineer, $general, $unrelatedRole] as $role) {
        $role->assessmentCriterias()->attach($c1->id, [
            'min_marks' => 0,
            'max_marks' => 5,
            'pass_marks' => 2,
            'domain_min_marks' => 0,
            'domain_max_marks' => 5,
            'domain_pass_marks' => 2,
            'sort_order' => 1,
        ]);
        $role->assessmentCriterias()->attach($c2->id, [
            'min_marks' => 0,
            'max_marks' => 5,
            'pass_marks' => 2,
            'domain_min_marks' => 0,
            'domain_max_marks' => 5,
            'domain_pass_marks' => 2,
            'sort_order' => 2,
        ]);
    }

    // Link Junior Engineer via VendorEmployee and GENERAL via SkillGapAssessment.
    VendorEmployee::create([
        'vendor_id' => $vendor->id,
        'job_role_id' => $juniorEngineer->id,
        'employee_ref_no' => 'EMP01',
        'name' => 'Emp One',
    ]);

    $empTwo = VendorEmployee::create([
        'vendor_id' => $vendor->id,
        'job_role_id' => null,
        'employee_ref_no' => 'EMP02',
        'name' => 'Emp Two',
    ]);

    SkillGapAssessment::create([
        'vendor_employee_id' => $empTwo->id,
        'job_role_id' => $general->id,
        'assessment_date' => '2026-06-18',
        'status' => SkillGapAssessment::STATUS_SUBMITTED,
    ]);

    VendorEmployee::create([
        'vendor_id' => $otherVendor->id,
        'job_role_id' => $unrelatedRole->id,
        'employee_ref_no' => 'EMP99',
        'name' => 'Other Emp',
    ]);

    return compact('vendor', 'otherVendor', 'juniorEngineer', 'general', 'unrelatedRole', 'c1', 'c2');
}

it('exports one sheet per vendor job role with Job Role name in A1 and 4 vertical mark columns', function () {
    $fixture = seedJobRoleBulkMarksFixture();

    $roles = JobRoleBulkMarksHelper::resolveJobRolesForVendor($fixture['vendor']->id);
    expect($roles->pluck('name')->all())->toBe(['GENERAL', 'Junior Engineer']);

    $export = new JobRoleMarksTemplateExport($roles);
    $sheets = $export->sheets();

    expect($sheets)->toHaveCount(2);
    expect($sheets[0]->title())->toBe('GENERAL');
    expect($sheets[1]->title())->toBe('Junior Engineer');

    $rows = $sheets[1]->array();
    // 2 header rows + 2 criteria rows; 5 columns (Criteria, Op Full, Op Pass, Domain Full, Domain Pass).
    expect($rows)->toHaveCount(4);
    expect($rows[0])->toBe(['Junior Engineer', 'Operational Competency', '', 'Domain Knowledge', '']);
    expect($rows[1])->toBe(['', 'Full Mark', 'Pass Mark', 'Full Mark', 'Pass Mark']);
    expect($rows[2])->toBe(['Safety criteria 1', 5, 2, 5, 2]);
    expect($rows[3])->toBe(['Emergency criteria 2', 5, 2, 5, 2]);
});

it('imports multi-sheet job role marks workbook and updates both operational and domain full/pass marks', function () {
    $fixture = seedJobRoleBulkMarksFixture();

    $roles = JobRoleBulkMarksHelper::resolveJobRolesForVendor($fixture['vendor']->id);
    $binary = Excel::raw(new JobRoleMarksTemplateExport($roles), \Maatwebsite\Excel\Excel::XLSX);

    $tempPath = tempnam(sys_get_temp_dir(), 'jr_marks_') . '.xlsx';
    file_put_contents($tempPath, $binary);

    $spreadsheet = IOFactory::load($tempPath);

    // Update Junior Engineer sheet row 3 (Safety Awareness & Compliance): Op Full=10, Op Pass=6, Domain Full=20, Domain Pass=12.
    $jeSheet = $spreadsheet->getSheetByName('Junior Engineer');
    $jeSheet->setCellValue('B3', 10);
    $jeSheet->setCellValue('C3', 6);
    $jeSheet->setCellValue('D3', 20);
    $jeSheet->setCellValue('E3', 12);

    // Update GENERAL sheet row 4 (Emergency Handling): Domain Full=15, Domain Pass=9.
    $genSheet = $spreadsheet->getSheetByName('GENERAL');
    $genSheet->setCellValue('D4', 15);
    $genSheet->setCellValue('E4', 9);

    IOFactory::createWriter($spreadsheet, 'Xlsx')->save($tempPath);

    $import = new JobRoleMarksImport($fixture['vendor']->id);
    $import->import($tempPath);
    @unlink($tempPath);

    expect($import->updated)->toBe(2);
    expect($import->criteriaUpdated)->toBe(2);
    expect($import->errors)->toBe([]);

    $jeC1 = $fixture['juniorEngineer']->fresh('assessmentCriterias')->assessmentCriterias->firstWhere('id', $fixture['c1']->id);
    expect((int) $jeC1->pivot->max_marks)->toBe(10);
    expect((int) $jeC1->pivot->pass_marks)->toBe(6);
    expect((int) $jeC1->pivot->domain_max_marks)->toBe(20);
    expect((int) $jeC1->pivot->domain_pass_marks)->toBe(12);

    $genC2 = $fixture['general']->fresh('assessmentCriterias')->assessmentCriterias->firstWhere('id', $fixture['c2']->id);
    expect((int) $genC2->pivot->domain_max_marks)->toBe(15);
    expect((int) $genC2->pivot->domain_pass_marks)->toBe(9);
});

it('puts New job role as 1st option and Bulk Job Role Marks Upload as 2nd option in ListJobRoles Actions dropdown', function () {
    Storage::fake('local');
    $fixture = seedJobRoleBulkMarksFixture();

    $role = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->assignRole($role);
    $this->actingAs($user);

    $component = Livewire::test(ListJobRoles::class);
    $page = $component->instance();
    $reflection = new ReflectionMethod($page, 'getHeaderActions');
    $reflection->setAccessible(true);
    $headerActions = $reflection->invoke($page);

    /** @var ActionGroup $group */
    $group = $headerActions[0];
    $actionNames = array_keys($group->getActions());

    expect($actionNames)->toBe(['create', 'bulkJobRoleMarksUpload']);

    $roles = JobRoleBulkMarksHelper::resolveJobRolesForVendor($fixture['vendor']->id);
    $binary = Excel::raw(new JobRoleMarksTemplateExport($roles), \Maatwebsite\Excel\Excel::XLSX);

    $tempPath = tempnam(sys_get_temp_dir(), 'lw_jr_') . '.xlsx';
    file_put_contents($tempPath, $binary);
    $spreadsheet = IOFactory::load($tempPath);
    $spreadsheet->getSheetByName('Junior Engineer')->setCellValue('D3', 25)->setCellValue('E3', 10);
    IOFactory::createWriter($spreadsheet, 'Xlsx')->save($tempPath);

    $uploaded = new UploadedFile(
        $tempPath,
        'job-roles.xlsx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        null,
        true
    );

    $component->callAction('bulkJobRoleMarksUpload', data: [
        'vendor_id' => $fixture['vendor']->id,
        'file' => $uploaded,
    ])->assertHasNoActionErrors();

    @unlink($tempPath);

    $jeC1 = $fixture['juniorEngineer']->fresh('assessmentCriterias')->assessmentCriterias->firstWhere('id', $fixture['c1']->id);
    expect((int) $jeC1->pivot->domain_max_marks)->toBe(25);
    expect((int) $jeC1->pivot->domain_pass_marks)->toBe(10);
});

it('syncs updated JobRole full and pass marks to job_roles.domain_marks_by_category and existing assessments', function () {
    $fixture = seedJobRoleBulkMarksFixture();

    $emp = VendorEmployee::query()->where('vendor_id', $fixture['vendor']->id)->first();
    $assessment = SkillGapAssessment::create([
        'vendor_employee_id' => $emp->id,
        'job_role_id' => $fixture['juniorEngineer']->id,
        'assessment_date' => '2026-06-20',
        'status' => SkillGapAssessment::STATUS_SUBMITTED,
        'competency_marks' => 8,
        'domain_marks_by_category' => [
            'Safety & Compliance Competency' => [
                'full_marks' => 10,
                'pass_marks' => 4,
                'secured' => 8,
            ],
        ],
    ]);

    $roles = collect([$fixture['juniorEngineer']]);
    $binary = Excel::raw(new JobRoleMarksTemplateExport($roles), \Maatwebsite\Excel\Excel::XLSX);

    $tempPath = tempnam(sys_get_temp_dir(), 'jr_sync_') . '.xlsx';
    file_put_contents($tempPath, $binary);

    $spreadsheet = IOFactory::load($tempPath);
    $sheet = $spreadsheet->getSheetByName('Junior Engineer');
    // Update both criteria in Safety & Compliance to Domain Full=10, Domain Pass=4 => category total 20 / 8.
    $sheet->setCellValue('D3', 10)->setCellValue('E3', 4);
    $sheet->setCellValue('D4', 10)->setCellValue('E4', 4);
    IOFactory::createWriter($spreadsheet, 'Xlsx')->save($tempPath);

    $import = new JobRoleMarksImport($fixture['vendor']->id, syncExistingAssessments: true);
    $import->import($tempPath);
    @unlink($tempPath);

    expect($import->updated)->toBe(1);
    expect($import->assessmentsSynced)->toBe(1);
    expect($fixture['juniorEngineer']->fresh()->domain_marks_by_category)->not->toBeNull();

    $freshAssessment = $assessment->fresh();
    expect($freshAssessment->domain_marks_by_category['Safety & Compliance Competency']['full_marks'])->toBe(20);
    expect($freshAssessment->domain_marks_by_category['Safety & Compliance Competency']['pass_marks'])->toBe(8);
    expect($freshAssessment->domain_marks_by_category['Safety & Compliance Competency']['secured'])->toEqual(8);
});

it('syncs existing draft assessments even when job role pivot marks already match uploaded excel values', function () {
    $fixture = seedJobRoleBulkFixture();

    $emp = VendorEmployee::create([
        'vendor_id' => $fixture['vendor']->id,
        'job_role_id' => $fixture['juniorEngineer']->id,
        'employee_ref_no' => 'EMP-D1',
        'name' => 'Draft Sync Emp',
    ]);

    // Stale draft assessment snapshot that still has 0/0 instead of current 10/4.
    $draft = SkillGapAssessment::create([
        'vendor_employee_id' => $emp->id,
        'job_role_id' => $fixture['juniorEngineer']->id,
        'assessment_date' => '2026-06-20',
        'status' => SkillGapAssessment::STATUS_DRAFT,
        'domain_marks_by_category' => [
            'Safety & Compliance Competency' => [
                'full_marks' => 0,
                'pass_marks' => 0,
                'secured' => null,
            ],
        ],
    ]);

    // Re-upload template unchanged (pivot marks unchanged on JobRole).
    $roles = collect([$fixture['juniorEngineer']]);
    $binary = Excel::raw(new JobRoleMarksTemplateExport($roles), \Maatwebsite\Excel\Excel::XLSX);

    $tempPath = tempnam(sys_get_temp_dir(), 'jr_draft_sync_') . '.xlsx';
    file_put_contents($tempPath, $binary);

    $import = new JobRoleMarksImport($fixture['vendor']->id, syncExistingAssessments: true);
    $import->import($tempPath);
    @unlink($tempPath);

    expect($import->assessmentsSynced)->toBe(1);
    expect($draft->fresh()->domain_marks_by_category['Safety & Compliance Competency']['full_marks'])->toBe(10);
    expect($draft->fresh()->domain_marks_by_category['Safety & Compliance Competency']['pass_marks'])->toBe(4);
});
