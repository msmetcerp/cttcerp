<?php

namespace App\Livewire;

use App\Support\JobRoleCriteriaOrdering;
use App\Support\SkillGapAssessmentChangeLogger;
use App\Support\SkillGapAssessmentReportBuilder;
use App\Support\SkillGapAuthorization;
use App\Models\JobRole;
use App\Models\SkillCategory;
use App\Models\SkillKnowledgeBank;
use App\Models\SkillGapAssessment;
use App\Models\SkillGapAssessmentCriteria;
use App\Models\VendorEmployee;
use App\Models\Vendor;
use App\Models\VendorSkillGapAssignment;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\WithFileUploads;

class SkillGapAssessmentForm extends Component
{
    use AuthorizesRequests;
    use WithFileUploads;

    public ?int $recordId = null;

    public ?int $assignmentId = null;

    public bool $assignmentLocked = false;

    // Step 1: Vendor selection
    public ?int $vendorId = null;
    public $vendor = null;
    public string $companyBpName = '';

    // Step 2: Employee selection
    public ?int $vendorEmployeeId = null;
    public ?int $selectedJobRoleId = null;
    public ?int $initialJobRoleId = null;
    public bool $jobRoleChanged = false;
    public ?string $assessmentDate = null;

    // Employee details
    public $employee = null;
    public $newPhoto;
    
    // Editable Employee Fields
    public ?string $empRefNo = null;
    public ?string $empName = null;
    public ?string $empGatePassNo = null;
    public ?string $empGender = null;
    public ?string $empBasicQualification = null;
    public ?string $empGrade = null;
    public ?string $empPlantAreaLocation = null;
    public ?string $empDepartment = null;
    public ?string $empDesignation = null;
    public ?string $empTrade = null;
    public ?string $empIdType = null;
    public string $empIdTypeChoice = '';
    public ?string $empIdTypeOther = null;
    public ?string $empIdProofNo = null;
    public ?string $empPhoneNumber = null;
    public ?string $empAddress = null;

    // Row metadata: [ row_index => ['criteria_id' => int] ]
    public array $criteriaRows = [];
    // Marks per row (flat array for reliable Livewire binding)
    public array $marksSecured = [];
    public array $groupedCriteria = [];

    // Summary section
    public string $strengthObserved = '';
    public string $areaOfImprovement = '';
    public string $overallCompetency = '';

    public bool $overallCompetencyCustomized = false;

    public bool $trainingRecommendedCustomized = false;

    protected bool $syncingOverallCompetency = false;

    public string $competencyEvaluation = 'Competent';
    public ?string $competencyMarks = null;

    /** Activity log page (5 entries per page, newest first). */
    public int $changesLogPage = 1;

    public const CHANGES_LOG_PER_PAGE = 5;

    /**
     * Domain Knowledge marks keyed by category order index (0, 1, 2…).
     * Safer than category-name keys for Livewire binding.
     *
     * @var array<int|string, string>
     */
    public array $domainMarks = [];

    /**
     * Full/pass marks per skill category for the current form.
     * Loaded from Skill Category master data, or restored from an assessment snapshot.
     *
     * @var array<string, array{full_marks: int, pass_marks: int}>
     */
    public array $domainMarksConfig = [];

    /**
     * Full/pass marks inputs by category index (editable on form when “Edit” is on).
     *
     * @var array<int|string, string>
     */
    public array $domainFullInputs = [];

    /**
     * @var array<int|string, string>
     */
    public array $domainPassInputs = [];

    /**
     * Category indexes currently in domain config edit mode.
     *
     * @var array<int|string, bool>
     */
    public array $editingDomainConfig = [];

    public string $trainingRecommended = 'no';
    public string $trainingNeeds = '';
    public string $secondTrainingNeed = '';
    public string $participantRemarks = '';
    public string $assessorRemarks = '';
    public string $assessorPunchCode = '';

    // Pre-save review modal
    public bool $showReviewModal = false;
    public string $reviewMode = 'draft';
    public array $reviewBlanks = [];
    public array $reviewSummary = [];

    public bool $showKnowledgeBankModal = false;

    public bool $knowledgeBankLoading = false;

    public array $knowledgeBankEntries = [];

    public string $knowledgeBankJobRoleLabel = '';

    public string $knowledgeBankSearch = '';

    public string $knowledgeBankSearchIn = 'all';

    public string $knowledgeBankContentFilter = 'all';

    // Inline create employee modal (blank assessment flow)
    public bool $showCreateEmployeeModal = false;

    public string $newEmployeeName = '';

    public string $newEmployeeRefNo = '';

    public ?int $newEmployeeJobRoleId = null;

    /** @var list<string> */
    protected array $allowedWhenLocked = [
        'showKnowledgeBankModal',
        'knowledgeBankLoading',
        'knowledgeBankEntries',
        'knowledgeBankSearch',
        'knowledgeBankSearchIn',
        'knowledgeBankContentFilter',
        'knowledgeBankJobRoleLabel',
        'showCreateEmployeeModal',
    ];

    public function mount()
    {
        if ($this->assignmentId) {
            $assignment = VendorSkillGapAssignment::with(['vendorEmployee.vendor'])->findOrFail($this->assignmentId);

            if (
                !SkillGapAuthorization::isSuperAdmin(auth()->user())
                && (int) $assignment->assessor_id !== (int) auth()->id()
            ) {
                abort(403);
            }

            if (!$assignment->isReleased()) {
                abort(403, 'This assignment has not been signed and released by an admin yet.');
            }

            if ($assignment->skill_gap_assessment_id) {
                return redirect()->to('/admin/skill-gap-assessments/' . $assignment->skill_gap_assessment_id . '/edit');
            }

            $existingAssessment = SkillGapAssessment::query()
                ->where('vendor_employee_id', $assignment->vendor_employee_id)
                ->where('assessor_id', $assignment->assessor_id)
                ->latest('updated_at')
                ->first();

            if ($existingAssessment) {
                $assignment->update([
                    'skill_gap_assessment_id' => $existingAssessment->id,
                    'status' => $existingAssessment->isSubmitted() ? 'completed' : 'released',
                ]);

                return redirect()->to('/admin/skill-gap-assessments/' . $existingAssessment->id . '/edit');
            }

            $this->authorize('create', SkillGapAssessment::class);
            $this->assignmentLocked = true;
            $this->vendorId = $assignment->vendor_id;
            $this->vendor = Vendor::find($this->vendorId);
            $this->vendorEmployeeId = $assignment->vendor_employee_id;
            $this->assessmentDate = now()->format('Y-m-d');
            $this->assessorPunchCode = auth()->user()?->username ?? '';
            $this->loadEmployeeDetails($this->vendorEmployeeId);

            if ($this->employee?->job_role_id) {
                $this->selectedJobRoleId = $this->employee->job_role_id;
                $this->initialJobRoleId = $this->selectedJobRoleId;
                $this->loadCriteriaForJobRoleId($this->selectedJobRoleId);
            }

            return;
        }

        if ($this->recordId) {
            $assessment = SkillGapAssessment::with(['criteria', 'assessor'])->findOrFail($this->recordId);

            if (!SkillGapAuthorization::canViewAssessment(auth()->user(), $assessment)) {
                abort(403);
            }

            if (SkillGapAuthorization::canModifyAssessment(auth()->user(), $assessment)) {
                $this->authorize('update', $assessment);
            } else {
                $this->authorize('view', $assessment);
            }

            SkillGapAssessmentChangeLogger::logAccess($assessment, auth()->user());

            $linkedAssignment = VendorSkillGapAssignment::query()
                ->where('skill_gap_assessment_id', $assessment->id)
                ->first();

            if (!$linkedAssignment && $assessment->vendor_employee_id) {
                $linkedAssignment = VendorSkillGapAssignment::query()
                    ->where('vendor_employee_id', $assessment->vendor_employee_id)
                    ->when($assessment->assessor_id, fn ($q) => $q->where('assessor_id', $assessment->assessor_id))
                    ->where(function ($q) use ($assessment) {
                        $q->whereNull('skill_gap_assessment_id')
                            ->orWhere('skill_gap_assessment_id', $assessment->id);
                    })
                    ->first();

                if ($linkedAssignment && $linkedAssignment->skill_gap_assessment_id === null) {
                    $linkedAssignment->update([
                        'skill_gap_assessment_id' => $assessment->id,
                        'status' => $assessment->isSubmitted() ? 'completed' : 'released',
                    ]);
                }
            }

            if ($linkedAssignment) {
                $this->assignmentId = $linkedAssignment->id;
            }

            $emp = VendorEmployee::find($assessment->vendor_employee_id);
            $this->vendorId = $emp ? $emp->vendor_id : null;
            if ($this->vendorId) {
                $this->vendor = Vendor::find($this->vendorId);
            }

            $this->vendorEmployeeId = $assessment->vendor_employee_id;
            $this->companyBpName = $assessment->company_bp_name ?? '';
            $this->assessmentDate = $assessment->assessment_date ? $assessment->assessment_date->format('Y-m-d') : null;
            $this->strengthObserved = $assessment->strength_observed ?? '';
            $this->areaOfImprovement = $assessment->area_of_improvement ?? '';
            $this->overallCompetency = $assessment->overall_competency ?? '';
            $this->overallCompetencyCustomized = filled(trim($this->overallCompetency));
            $this->competencyEvaluation = $assessment->competency_evaluation ?? 'Competent';
            $this->competencyMarks = $assessment->competency_marks !== null
                ? rtrim(rtrim((string) $assessment->competency_marks, '0'), '.')
                : null;
            $this->domainMarks = [];
            $this->domainMarksConfig = [];
            $this->domainFullInputs = [];
            $this->domainPassInputs = [];
            $this->editingDomainConfig = [];
            $this->trainingRecommended = $assessment->training_recommended_status
                ?? ($assessment->training_recommended ? 'yes' : 'no');
            $this->trainingRecommendedCustomized = true;

            $this->trainingNeeds = trim((string) ($assessment->training_needs ?? ''));
            $this->secondTrainingNeed = trim((string) ($assessment->second_training_need ?? ''));

            $this->participantRemarks = $assessment->participant_remarks ?? '';
            $this->assessorRemarks = $assessment->assessor_remarks ?? '';
            $this->assessorPunchCode = $assessment->assessor?->username
                ?? auth()->user()?->username
                ?? '';

            $this->loadEmployeeDetails($this->vendorEmployeeId);
            $this->loadAssessmentCriteria($assessment);
            $this->hydrateDomainMarksAfterCriteriaLoad($assessment);
            $this->syncCompetencyEvaluationFromCombinedMarks();
            $this->syncOverallCompetencyFromPerformance();
        } else {
            $this->authorize('create', SkillGapAssessment::class);
            $this->assessmentDate = now()->format('Y-m-d');
            $this->assessorPunchCode = auth()->user()?->username ?? '';
        }
    }

    public function getDocumentNumberProperty(): string
    {
        $year = $this->assessmentDate
            ? \Carbon\Carbon::parse($this->assessmentDate)->format('Y')
            : now()->format('Y');

        $serial = $this->recordId ?? ((SkillGapAssessment::max('id') ?? 0) + 1);

        return $year . '0' . $serial;
    }

    public function updating($property, $value)
    {
        if (!$this->isFormLocked) {
            return;
        }

        $root = str($property)->before('.')->toString();

        if (in_array($root, $this->allowedWhenLocked, true)) {
            return;
        }

        return false;
    }

    protected function ensureFormIsEditable(): bool
    {
        if (!$this->isFormLocked) {
            return true;
        }

        if ($this->isViewOnly) {
            session()->flash('error', 'This assessment was done by another assessor. You can only view it.');
        } else {
            session()->flash('error', 'This assessment has been submitted and cannot be edited.');
        }

        return false;
    }

    // When vendor changes → reset employee and load vendor details
    public function updatedVendorId($value)
    {
        if (!$this->ensureFormIsEditable()) {
            return;
        }

        $this->vendor = null;
        $this->vendorEmployeeId = null;
        $this->companyBpName = '';
        $this->selectedJobRoleId = null;
        $this->initialJobRoleId = null;
        $this->jobRoleChanged = false;
        $this->employee = null;
        $this->groupedCriteria = [];
        $this->criteriaRows = [];
        $this->marksSecured = [];
        $this->domainMarks = [];
        $this->domainMarksConfig = [];
        $this->domainFullInputs = [];
        $this->domainPassInputs = [];
        $this->editingDomainConfig = [];

        if ($value) {
            $this->vendor = Vendor::find($value);
        }
    }

    // When employee changes → load criteria from assigned role, or wait for manual role selection
    public function updatedVendorEmployeeId($value)
    {
        if (!$this->ensureFormIsEditable()) {
            return;
        }

        $this->employee = null;
        $this->companyBpName = '';
        $this->groupedCriteria = [];
        $this->criteriaRows = [];
        $this->marksSecured = [];
        $this->domainMarks = [];
        $this->domainMarksConfig = [];
        $this->domainFullInputs = [];
        $this->domainPassInputs = [];
        $this->editingDomainConfig = [];
        $this->selectedJobRoleId = null;
        $this->initialJobRoleId = null;
        $this->jobRoleChanged = false;

        if (!$value) {
            return;
        }

        $this->loadEmployeeDetails((int) $value);

        if ($this->employee?->job_role_id) {
            $this->selectedJobRoleId = $this->employee->job_role_id;
            $this->loadCriteriaForJobRoleId($this->selectedJobRoleId);
        }

        if (!$this->recordId) {
            $this->initialJobRoleId = $this->selectedJobRoleId;
            $this->jobRoleChanged = false;
        }
    }

    /** @var list<string> */
    public const ID_TYPE_OPTIONS = ['Aadhaar Card', 'PAN Card', 'Driving Licence'];

    protected function syncIdTypeChoiceFromValue(): void
    {
        $value = trim((string) $this->empIdType);

        if ($value === '') {
            $this->empIdTypeChoice = '';
            $this->empIdTypeOther = null;
        } elseif (in_array($value, self::ID_TYPE_OPTIONS, true)) {
            $this->empIdTypeChoice = $value;
            $this->empIdTypeOther = null;
        } else {
            $this->empIdTypeChoice = 'Others';
            $this->empIdTypeOther = $value;
        }
    }

    public function updatedEmpIdTypeChoice($value): void
    {
        if ($value === 'Others') {
            $this->empIdType = trim((string) $this->empIdTypeOther);

            return;
        }

        $this->empIdTypeOther = null;
        $this->empIdType = (string) $value;
    }

    public function updatedEmpIdTypeOther($value): void
    {
        if ($this->empIdTypeChoice === 'Others') {
            $this->empIdType = trim((string) $value);
        }
    }

    protected function loadEmployeeDetails(int $employeeId): void
    {
        $this->employee = VendorEmployee::with('vendor', 'jobRole')->find($employeeId);

        if (!$this->employee) {
            return;
        }

        $this->empRefNo = $this->employee->employee_ref_no;
        $this->empName = $this->employee->name;
        $this->empGatePassNo = $this->employee->gate_pass_no;
        $this->empGender = $this->employee->gender;
        $this->empBasicQualification = $this->employee->basic_qualification;
        $this->empGrade = $this->employee->grade;
        $this->empPlantAreaLocation = $this->employee->plant_area_location;
        $this->empDepartment = $this->employee->department;
        $this->empDesignation = $this->employee->designation;
        $this->empTrade = $this->employee->trade;
        $this->empIdType = $this->employee->id_type;
        $this->syncIdTypeChoiceFromValue();
        $this->empIdProofNo = $this->employee->id_proof_no;
        $this->empPhoneNumber = $this->employee->phone_number;
        $this->empAddress = $this->employee->address;

        if ($this->employee->vendor?->name && $this->companyBpName === '') {
            $this->companyBpName = $this->employee->vendor->name;
        }
    }

    protected function loadAssessmentCriteria(SkillGapAssessment $assessment): void
    {
        if ($assessment->criteria->isEmpty() && $assessment->vendor_employee_id) {
            $donor = SkillGapAssessment::where('vendor_employee_id', $assessment->vendor_employee_id)
                ->where('id', '!=', $assessment->id)
                ->has('criteria')
                ->latest('updated_at')
                ->first();

            if ($donor && $donor->criteria->isNotEmpty()) {
                foreach ($donor->criteria as $criterion) {
                    SkillGapAssessmentCriteria::firstOrCreate([
                        'skill_gap_assessment_id' => $assessment->id,
                        'assessment_criteria_id' => $criterion->assessment_criteria_id,
                    ], [
                        'marks_secured' => $criterion->marks_secured,
                    ]);
                }

                if ($assessment->domain_marks_by_category === null && $donor->domain_marks_by_category !== null) {
                    $assessment->update([
                        'domain_marks_by_category' => $donor->domain_marks_by_category,
                        'competency_marks' => $donor->competency_marks,
                        'overall_competency' => $donor->overall_competency,
                        'competency_evaluation' => $donor->competency_evaluation,
                    ]);
                }

                $assessment->refresh();
                $assessment->load('criteria');
            }
        }

        $jobRoleId = $assessment->job_role_id
            ?? $this->inferJobRoleIdFromCriteria($assessment)
            ?? $this->employee?->job_role_id;

        if ($jobRoleId) {
            $this->selectedJobRoleId = $jobRoleId;
            $this->loadCriteriaForJobRoleId($jobRoleId);

            $this->applySavedMarksByOrder($assessment);
        } else {
            $this->loadCriteriaFromSavedAssessment($assessment);
        }

        $this->initialJobRoleId = $this->selectedJobRoleId;
        $this->jobRoleChanged = false;
        $this->syncTrainingRecommendedFromGaps();

        if (!$this->overallCompetencyCustomized) {
            $this->syncOverallCompetencyFromPerformance();
        }
    }

    protected function inferJobRoleIdFromCriteria(SkillGapAssessment $assessment): ?int
    {
        $criteriaIds = $assessment->criteria->pluck('assessment_criteria_id')->sort()->values();

        if ($criteriaIds->isEmpty()) {
            return null;
        }

        foreach (JobRole::with('assessmentCriterias')->get() as $jobRole) {
            $roleCriteriaIds = $jobRole->assessmentCriterias->pluck('id')->sort()->values();
            if ($roleCriteriaIds->toArray() === $criteriaIds->toArray()) {
                return $jobRole->id;
            }
        }

        return null;
    }

    protected function loadCriteriaFromSavedAssessment(SkillGapAssessment $assessment): void
    {
        $assessment->load(['criteria.assessmentCriteria.specificSkill.skillCategory']);

        $grouped = [];
        $criteriaRows = [];
        $this->marksSecured = [];
        $rowIndex = 0;

        foreach ($assessment->criteria as $saved) {
            $criteria = $saved->assessmentCriteria;
            if (!$criteria) {
                continue;
            }

            $categoryName = $criteria->specificSkill?->skillCategory?->name ?? 'Uncategorized';
            $grouped[$categoryName][] = [
                'row_index'      => $rowIndex,
                'criteria_id'    => $criteria->id,
                'specific_skill' => $criteria->specificSkill?->name ?? '',
                'description'    => $criteria->description,
                'max_marks'      => $criteria->max_marks ?? 5,
                'pass_marks'     => $criteria->pass_marks ?? 2,
                'min_marks'      => $criteria->min_marks ?? 0,
            ];
            $maxMarks = (int) ($criteria->max_marks ?? 5);
            $criteriaRows[$rowIndex] = ['criteria_id' => $criteria->id];
            $this->marksSecured[$rowIndex] = $saved->marks_secured === null || $saved->marks_secured === ''
                ? ''
                : (string) max(0, min($maxMarks, (int) $saved->marks_secured));
            $rowIndex++;
        }

        $this->groupedCriteria = $grouped;
        $this->criteriaRows = $criteriaRows;
        $this->selectedJobRoleId = $this->inferJobRoleIdFromCriteria($assessment);
        $this->refreshDomainMarksConfigFromMaster();
        $this->ensureDomainMarksShape();
        $this->syncOverallCompetencyFromPerformance();
    }

    public function changeJobRole($value): void
    {
        if (!$this->ensureFormIsEditable()) {
            return;
        }

        $newRoleId = $value !== '' && $value !== null ? (int) $value : null;

        if ($newRoleId === $this->selectedJobRoleId) {
            return;
        }

        $isFirstSelection = $this->initialJobRoleId === null && $newRoleId !== null;

        if ($isFirstSelection) {
            $this->initialJobRoleId = $newRoleId;
        }

        $this->selectedJobRoleId = $newRoleId;
        $this->groupedCriteria = [];
        $this->criteriaRows = [];
        $this->marksSecured = [];
        $this->domainMarks = [];
        $this->domainMarksConfig = [];
        $this->domainFullInputs = [];
        $this->domainPassInputs = [];
        $this->editingDomainConfig = [];

        if ($newRoleId) {
            $this->loadCriteriaForJobRoleId($newRoleId);
        }

        $this->jobRoleChanged = ! $isFirstSelection
            && $this->initialJobRoleId !== null
            && $newRoleId !== $this->initialJobRoleId;

        if (!$newRoleId) {
            $this->overallCompetencyCustomized = false;
            $this->trainingRecommendedCustomized = false;
        }

        $this->syncOverallCompetencyFromPerformance();
    }

    protected function loadCriteriaForJobRoleId(int $jobRoleId): void
    {
        $jobRole = JobRole::query()->find($jobRoleId);

        if (!$jobRole) {
            return;
        }

        $grouped = JobRoleCriteriaOrdering::buildGroupedCriteria($jobRole, function ($criteria, $rowIndex) {
            return [
                'row_index'         => $rowIndex,
                'criteria_id'       => $criteria->id,
                'specific_skill'    => $criteria->specificSkill?->name ?? '',
                'description'       => $criteria->description,
                'max_marks'         => $criteria->pivot->max_marks ?? $criteria->max_marks ?? 5,
                'pass_marks'        => $criteria->pivot->pass_marks ?? $criteria->pass_marks ?? 2,
                'min_marks'         => $criteria->pivot->min_marks ?? $criteria->min_marks ?? 0,
                'domain_min_marks'  => (int) ($criteria->pivot->domain_min_marks ?? 0),
                'domain_max_marks'  => (int) ($criteria->pivot->domain_max_marks ?? 0),
                'domain_pass_marks' => (int) ($criteria->pivot->domain_pass_marks ?? 0),
            ];
        });

        $criteriaRows = [];
        $this->marksSecured = [];

        foreach ($grouped as $rows) {
            foreach ($rows as $row) {
                $criteriaRows[$row['row_index']] = ['criteria_id' => $row['criteria_id']];
                $this->marksSecured[$row['row_index']] = '';
            }
        }

        $this->groupedCriteria = $grouped;
        $this->criteriaRows = $criteriaRows;
        $this->refreshDomainMarksConfigFromMaster();
        $this->ensureDomainMarksShape();
        $this->syncOverallCompetencyFromPerformance();
    }

    public function updatedDomainMarks($value = null, $key = null): void
    {
        if (! $this->ensureFormIsEditable()) {
            return;
        }

        $this->ensureDomainMarksShape();
        $this->clampAllDomainSecuredMarks();
        $this->recomputeCompetencyMarksFromDomain();
        $this->syncCompetencyEvaluationFromCombinedMarks();
        $this->syncOverallCompetencyFromPerformance();
    }

    public function updatedDomainFullInputs($value = null, $key = null): void
    {
        if (! $this->ensureFormIsEditable()) {
            return;
        }

        $this->normalizeDomainConfigInput((int) $key, markCustom: true);
        $this->clampAllDomainSecuredMarks();
        $this->recomputeCompetencyMarksFromDomain();
        $this->syncCompetencyEvaluationFromCombinedMarks();
        $this->syncOverallCompetencyFromPerformance();
    }

    public function updatedDomainPassInputs($value = null, $key = null): void
    {
        if (! $this->ensureFormIsEditable()) {
            return;
        }

        $this->normalizeDomainConfigInput((int) $key, markCustom: true);
        $this->clampAllDomainSecuredMarks();
        $this->recomputeCompetencyMarksFromDomain();
        $this->syncCompetencyEvaluationFromCombinedMarks();
        $this->syncOverallCompetencyFromPerformance();
    }

    public function startEditDomainConfig(int $categoryIndex): void
    {
        if (! $this->ensureFormIsEditable()) {
            return;
        }

        $this->editingDomainConfig[$categoryIndex] = true;
    }

    public function finishEditDomainConfig(int $categoryIndex): void
    {
        if (! $this->ensureFormIsEditable()) {
            return;
        }

        $this->normalizeDomainConfigInput($categoryIndex);
        $this->clampAllDomainSecuredMarks();
        $this->editingDomainConfig[$categoryIndex] = false;
        $this->recomputeCompetencyMarksFromDomain();
        $this->syncCompetencyEvaluationFromCombinedMarks();
        $this->syncOverallCompetencyFromPerformance();
    }

    public function resetDomainConfigToDefault(int $categoryIndex): void
    {
        if (! $this->ensureFormIsEditable()) {
            return;
        }

        $categories = array_keys($this->groupedCriteria);
        $categoryName = $categories[$categoryIndex] ?? null;

        if ($categoryName === null) {
            return;
        }

        // Preserve other category overrides while rebuilding one category from master.
        $preservedConfig = $this->domainMarksConfig;
        $preservedFull = $this->domainFullInputs;
        $preservedPass = $this->domainPassInputs;

        $this->refreshDomainMarksConfigFromMaster();

        $defaultFull = $this->domainFullInputs[$categoryIndex] ?? '0';
        $defaultPass = $this->domainPassInputs[$categoryIndex] ?? '0';
        $defaultCfg = $this->domainMarksConfig[$categoryName] ?? ['full_marks' => 0, 'pass_marks' => 0];

        $this->domainMarksConfig = $preservedConfig;
        $this->domainFullInputs = $preservedFull;
        $this->domainPassInputs = $preservedPass;

        $this->domainFullInputs[$categoryIndex] = (string) $defaultFull;
        $this->domainPassInputs[$categoryIndex] = (string) $defaultPass;
        $this->domainMarksConfig[$categoryName] = $defaultCfg;

        $this->clampAllDomainSecuredMarks();
        $this->editingDomainConfig[$categoryIndex] = false;
        $this->recomputeCompetencyMarksFromDomain();
        $this->syncCompetencyEvaluationFromCombinedMarks();
        $this->syncOverallCompetencyFromPerformance();
    }

    protected function normalizeDomainConfigInput(int $categoryIndex, bool $markCustom = false): void
    {
        $categories = array_keys($this->groupedCriteria);
        $categoryName = $categories[$categoryIndex] ?? null;

        if ($categoryName === null) {
            return;
        }

        $fullRaw = $this->domainFullInputs[$categoryIndex] ?? '';
        $passRaw = $this->domainPassInputs[$categoryIndex] ?? '';

        $full = is_numeric($fullRaw) ? max(0, (int) $fullRaw) : 0;
        $pass = is_numeric($passRaw) ? max(0, (int) $passRaw) : 0;
        $pass = min($pass, $full);

        $isCustom = $markCustom || ! empty($this->domainMarksConfig[$categoryName]['custom']);

        $this->domainFullInputs[$categoryIndex] = (string) $full;
        $this->domainPassInputs[$categoryIndex] = (string) $pass;
        $this->domainMarksConfig[$categoryName] = [
            'full_marks' => $full,
            'pass_marks' => $pass,
            'custom' => $isCustom,
        ];
    }

    protected function clampAllDomainSecuredMarks(): void
    {
        foreach (array_keys($this->groupedCriteria) as $index => $categoryName) {
            $raw = $this->domainMarks[$index] ?? '';
            $max = $this->getDomainFullMarksForCategory($categoryName);

            if ($raw === '' || $raw === null) {
                $this->domainMarks[$index] = '';
                continue;
            }

            if (! is_numeric($raw)) {
                $this->domainMarks[$index] = '';
                continue;
            }

            $clamped = max(0, min($max, (float) $raw));
            $this->domainMarks[$index] = rtrim(rtrim(number_format($clamped, 2, '.', ''), '0'), '.') ?: '0';
        }
    }

    /**
     * Parse stored domain map (legacy scalar secured OR structured snapshot).
     *
     * @param  array<string, mixed>  $map
     * @return array{secured: array<string, string>, config: array<string, array{full_marks: int, pass_marks: int}>}
     */
    protected function parseDomainMarksStorage(array $map): array
    {
        $secured = [];
        $config = [];

        foreach ($map as $category => $value) {
            $name = (string) $category;

            if (is_array($value)) {
                $full = isset($value['full_marks']) && is_numeric($value['full_marks'])
                    ? max(0, (int) $value['full_marks'])
                    : null;
                $pass = isset($value['pass_marks']) && is_numeric($value['pass_marks'])
                    ? max(0, (int) $value['pass_marks'])
                    : null;

                if ($full !== null) {
                    if ($pass === null) {
                        $pass = (int) round($full * 0.6);
                    }
                    $pass = min($pass, $full);
                    $config[$name] = [
                        'full_marks' => $full,
                        'pass_marks' => $pass,
                        'custom' => ! empty($value['custom']),
                    ];
                }

                $securedValue = $value['secured'] ?? $value['marks'] ?? null;
                if ($securedValue !== null && $securedValue !== '' && is_numeric($securedValue)) {
                    $secured[$name] = rtrim(rtrim(number_format((float) $securedValue, 2, '.', ''), '0'), '.') ?: '0';
                } else {
                    $secured[$name] = '';
                }

                continue;
            }

            if ($value === null || $value === '') {
                $secured[$name] = '';
                continue;
            }

            if (is_numeric($value)) {
                $secured[$name] = rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.') ?: '0';
            } else {
                $secured[$name] = '';
            }
        }

        return ['secured' => $secured, 'config' => $config];
    }

  protected function hydrateDomainMarksAfterCriteriaLoad(SkillGapAssessment $assessment): void
    {
        $this->refreshDomainMarksConfigFromMaster();

        $stored = is_array($assessment->domain_marks_by_category)
            ? $this->parseDomainMarksStorage($assessment->domain_marks_by_category)
            : ['secured' => [], 'config' => []];

        $roleHasDomainConfig = collect($this->domainMarksConfig)
            ->contains(fn (array $cfg): bool => ($cfg['full_marks'] ?? 0) > 0);

        // Keep snapshot config for submitted assessments, drafts whose Job Role has no domain marks configured yet,
        // or categories explicitly customized directly on the assessment form.
        foreach ($stored['config'] as $categoryName => $cfg) {
            if ($assessment->isSubmitted() || ! $roleHasDomainConfig || ! empty($cfg['custom'])) {
                $this->domainMarksConfig[$categoryName] = $cfg;
            }
        }

        $this->syncDomainConfigInputsFromConfig();
        $this->ensureDomainMarksShape();

        foreach (array_keys($this->groupedCriteria) as $index => $categoryName) {
            if (array_key_exists($categoryName, $stored['secured']) && $stored['secured'][$categoryName] !== '') {
                $this->domainMarks[$index] = $stored['secured'][$categoryName];
            }
        }

        $this->clampAllDomainSecuredMarks();
        $this->recomputeCompetencyMarksFromDomain();
    }

    /**
     * Load Domain full/pass from Skill Category master data (admin settings).
     * Categories without configured values auto-split a remainder pool of 100.
     */
    protected function refreshDomainMarksConfigFromMaster(): void
    {
        $categoryNames = array_keys($this->groupedCriteria);
        $this->domainMarksConfig = [];
        $this->editingDomainConfig = [];

        if ($categoryNames === []) {
            $this->domainFullInputs = [];
            $this->domainPassInputs = [];

            return;
        }

        foreach ($this->groupedCriteria as $name => $rows) {
            $fullSum = 0;
            $passSum = 0;

            foreach ($rows as $row) {
                $fullSum += max(0, (int) ($row['domain_max_marks'] ?? 0));
                $passSum += max(0, (int) ($row['domain_pass_marks'] ?? 0));
            }

            $passSum = min($passSum, $fullSum);

            $this->domainMarksConfig[$name] = [
                'full_marks' => $fullSum,
                'pass_marks' => $passSum,
            ];
        }

        $this->syncDomainConfigInputsFromConfig();
    }

    protected function syncDomainConfigInputsFromConfig(): void
    {
        $fulls = [];
        $passes = [];

        foreach (array_keys($this->groupedCriteria) as $index => $categoryName) {
            $full = (int) ($this->domainMarksConfig[$categoryName]['full_marks'] ?? 0);
            $pass = (int) ($this->domainMarksConfig[$categoryName]['pass_marks'] ?? 0);
            $fulls[$index] = (string) $full;
            $passes[$index] = (string) $pass;
        }

        $this->domainFullInputs = $fulls;
        $this->domainPassInputs = $passes;
    }

    protected function ensureDomainMarksShape(): void
    {
        if ($this->domainMarksConfig === [] && $this->groupedCriteria !== []) {
            $this->refreshDomainMarksConfigFromMaster();
        }

        $next = [];

        foreach (array_keys($this->groupedCriteria) as $index => $categoryName) {
            $next[$index] = (string) ($this->domainMarks[$index] ?? '');

            if (! array_key_exists($index, $this->domainFullInputs)) {
                $this->domainFullInputs[$index] = (string) ($this->domainMarksConfig[$categoryName]['full_marks'] ?? 0);
            }
            if (! array_key_exists($index, $this->domainPassInputs)) {
                $this->domainPassInputs[$index] = (string) ($this->domainMarksConfig[$categoryName]['pass_marks'] ?? 0);
            }
        }

        $this->domainMarks = $next;
    }

    public function getDomainFullMarksForCategory(string $categoryName): int
    {
        $categories = array_keys($this->groupedCriteria);
        $index = array_search($categoryName, $categories, true);

        if ($index !== false && isset($this->domainFullInputs[$index]) && is_numeric($this->domainFullInputs[$index])) {
            return max(0, (int) $this->domainFullInputs[$index]);
        }

        if (isset($this->domainMarksConfig[$categoryName]['full_marks'])) {
            return (int) $this->domainMarksConfig[$categoryName]['full_marks'];
        }

        $this->refreshDomainMarksConfigFromMaster();

        return (int) ($this->domainMarksConfig[$categoryName]['full_marks'] ?? 0);
    }

    public function getDomainPassMarksForCategory(string $categoryName): int
    {
        $categories = array_keys($this->groupedCriteria);
        $index = array_search($categoryName, $categories, true);

        if ($index !== false && isset($this->domainPassInputs[$index]) && is_numeric($this->domainPassInputs[$index])) {
            $full = $this->getDomainFullMarksForCategory($categoryName);

            return max(0, min($full, (int) $this->domainPassInputs[$index]));
        }

        if (isset($this->domainMarksConfig[$categoryName]['pass_marks'])) {
            return (int) $this->domainMarksConfig[$categoryName]['pass_marks'];
        }

        $full = $this->getDomainFullMarksForCategory($categoryName);

        return (int) round($full * 0.6);
    }

    public function isEditingDomainConfig(int $categoryIndex): bool
    {
        return (bool) ($this->editingDomainConfig[$categoryIndex] ?? false);
    }

    public function getDomainSkillGapForCategory(string $categoryName): string
    {
        $categories = array_keys($this->groupedCriteria);
        $index = array_search($categoryName, $categories, true);
        $marks = $index === false ? '' : ($this->domainMarks[$index] ?? '');

        return SkillGapAssessmentReportBuilder::skillGap(
            $marks,
            $this->getDomainPassMarksForCategory($categoryName)
        );
    }

    public function getDomainTotalFullMarks(): int
    {
        $total = 0;

        foreach (array_keys($this->groupedCriteria) as $categoryName) {
            $total += $this->getDomainFullMarksForCategory($categoryName);
        }

        return $total > 0 ? $total : 100;
    }

    public function getDomainTotalObtained(): float
    {
        $total = 0.0;

        foreach (array_keys($this->groupedCriteria) as $index => $categoryName) {
            $raw = $this->domainMarks[$index] ?? '';
            if ($raw !== '' && is_numeric($raw)) {
                $total += (float) $raw;
            }
        }

        if ($total <= 0 && ! $this->hasAnyDomainMarksEntered()
            && $this->competencyMarks !== null
            && $this->competencyMarks !== ''
            && is_numeric($this->competencyMarks)) {
            return (float) $this->competencyMarks;
        }

        return $total;
    }

    public function hasAnyDomainMarksEntered(): bool
    {
        foreach ($this->domainMarks as $value) {
            if ($value !== '' && $value !== null) {
                return true;
            }
        }

        return false;
    }

    protected function recomputeCompetencyMarksFromDomain(): void
    {
        if (! $this->hasAnyDomainMarksEntered()) {
            return;
        }

        $sum = $this->getDomainTotalObtained();
        $this->competencyMarks = rtrim(rtrim(number_format($sum, 2, '.', ''), '0'), '.') ?: '0';
    }

    /**
     * Snapshot full/pass/secured per category so each employee report keeps historical values.
     *
     * @return array<string, array{full_marks: int, pass_marks: int, secured: float|null}>
     */
    protected function domainMarksForPersist(): array
    {
        if ($this->groupedCriteria === []) {
            return [];
        }

        $this->ensureDomainMarksShape();

        // Sync config from any open edit inputs before save.
        foreach (array_keys($this->groupedCriteria) as $index => $categoryName) {
            $this->normalizeDomainConfigInput($index);
        }

        $out = [];

        foreach (array_keys($this->groupedCriteria) as $index => $categoryName) {
            $full = $this->getDomainFullMarksForCategory($categoryName);
            $pass = $this->getDomainPassMarksForCategory($categoryName);
            $raw = $this->domainMarks[$index] ?? '';
            $secured = null;

            if ($raw !== '' && $raw !== null && is_numeric($raw)) {
                $secured = max(0, min($full, (float) $raw));
            }

            $entry = [
                'full_marks' => $full,
                'pass_marks' => $pass,
                'secured' => $secured,
            ];

            if (! empty($this->domainMarksConfig[$categoryName]['custom'])) {
                $entry['custom'] = true;
            }

            $out[$categoryName] = $entry;
        }

        return $out;
    }

    public function getCanEditEmployeeDetailsProperty(): bool
    {
        return SkillGapAuthorization::canEditVendorEmployeeDetails(auth()->user());
    }

    public function getCanEditEmployeePhotoProperty(): bool
    {
        return SkillGapAuthorization::canEditVendorEmployeePhoto(auth()->user());
    }

    public function getCanEditTrainingNeedsProperty(): bool
    {
        $assessment = $this->recordId
            ? SkillGapAssessment::find($this->recordId)
            : null;

        return SkillGapAuthorization::canEditTrainingNeeds(auth()->user(), $assessment);
    }

    public function getCanViewPdfProperty(): bool
    {
        $assessment = $this->recordId
            ? SkillGapAssessment::find($this->recordId)
            : null;

        return SkillGapAuthorization::canViewAssessmentPdf(auth()->user(), $assessment);
    }

    public function getCanSaveDraftProperty(): bool
    {
        $assessment = $this->recordId
            ? SkillGapAssessment::find($this->recordId)
            : null;

        return SkillGapAuthorization::canSaveDraftAssessment(auth()->user(), $assessment);
    }

    public function getCanFinalSubmitProperty(): bool
    {
        $assessment = $this->recordId
            ? SkillGapAssessment::find($this->recordId)
            : null;

        return SkillGapAuthorization::canFinalSubmitAssessment(auth()->user(), $assessment);
    }

    public function openKnowledgeBankModal(): void
    {
        if (!$this->selectedJobRoleId) {
            session()->flash('message', 'Please select a job role to load the Skill Knowledge Bank.');

            return;
        }

        $this->resetKnowledgeBankFilters();
        $this->showKnowledgeBankModal = true;
        $this->knowledgeBankLoading = true;
        $this->knowledgeBankEntries = [];
        $this->loadKnowledgeBankEntries();
    }

    public function resetKnowledgeBankFilters(): void
    {
        $this->knowledgeBankSearch = '';
        $this->knowledgeBankSearchIn = 'all';
        $this->knowledgeBankContentFilter = 'all';
    }

    public function getFilteredKnowledgeBankEntriesProperty(): array
    {
        $search = mb_strtolower(trim($this->knowledgeBankSearch));

        return array_values(array_filter(
            $this->knowledgeBankEntries,
            function (array $entry) use ($search): bool {
                $title = mb_strtolower($entry['title'] ?? '');
                $content = mb_strtolower($entry['content'] ?? '');
                $hasContent = filled($entry['content'] ?? '');

                if ($this->knowledgeBankContentFilter === 'with_content' && !$hasContent) {
                    return false;
                }

                if ($this->knowledgeBankContentFilter === 'without_content' && $hasContent) {
                    return false;
                }

                if ($search === '') {
                    return true;
                }

                $matchTitle = str_contains($title, $search);
                $matchContent = str_contains($content, $search);

                return match ($this->knowledgeBankSearchIn) {
                    'title' => $matchTitle,
                    'content' => $matchContent,
                    default => $matchTitle || $matchContent,
                };
            }
        ));
    }

    public function loadKnowledgeBankEntries(): void
    {
        $role = JobRole::find($this->selectedJobRoleId);
        $this->knowledgeBankJobRoleLabel = $role?->name ?? '—';

        $this->knowledgeBankEntries = SkillKnowledgeBank::query()
            ->where('job_role_id', $this->selectedJobRoleId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get(['id', 'title', 'content'])
            ->map(fn (SkillKnowledgeBank $entry) => [
                'id' => $entry->id,
                'title' => $entry->title,
                'content' => $entry->content ?? '',
            ])
            ->values()
            ->all();

        $this->knowledgeBankLoading = false;
    }

    public function closeKnowledgeBankModal(): void
    {
        $this->showKnowledgeBankModal = false;
        $this->knowledgeBankEntries = [];
        $this->knowledgeBankLoading = false;
        $this->resetKnowledgeBankFilters();
    }

    public function updatedNewPhoto()
    {
        if (!$this->ensureFormIsEditable()) {
            $this->newPhoto = null;

            return;
        }

        if (!$this->canEditEmployeePhoto) {
            $this->newPhoto = null;

            return;
        }

        $this->validate([
            'newPhoto' => 'image|max:5120', // 5MB Max
        ]);

        if ($this->employee && $this->newPhoto) {
            // Delete old photo if exists
            if ($this->employee->photo_path) {
                Storage::disk('public')->delete($this->employee->photo_path);
            }

            // Store new photo
            $path = $this->newPhoto->store('employee-photos', 'public');

            // Update database record directly
            $this->employee->photo_path = $path;
            $this->employee->save();

            // Clear the temporary property
            $this->newPhoto = null;
        }
    }

    public function uploadCapturedPhoto($base64)
    {
        if (!$this->ensureFormIsEditable()) {
            return;
        }

        if (!$this->canEditEmployeePhoto || !$this->employee || !$base64) {
            return;
        }

        if (preg_match('/^data:image\/(\w+);base64,/', $base64, $type)) {
            $data = substr($base64, strpos($base64, ',') + 1);
            $type = strtolower($type[1]); // jpg, png, gif

            if (!in_array($type, [ 'jpg', 'jpeg', 'gif', 'png' ])) {
                return; // invalid image
            }

            $data = base64_decode($data);
            if ($data === false) return;

            // Delete old photo
            if ($this->employee->photo_path) {
                Storage::disk('public')->delete($this->employee->photo_path);
            }

            // Generate unique filename
            $fileName = 'employee-photos/' . Str::random(40) . '.' . $type;
            
            // Save file
            Storage::disk('public')->put($fileName, $data);

            // Update database record
            $this->employee->photo_path = $fileName;
            $this->employee->save();
        }
    }

    protected function applySavedMarksByOrder(SkillGapAssessment $assessment): void
    {
        $savedMarks = $assessment->criteria->sortBy('id')->values();

        foreach ($this->groupedCriteria as $rows) {
            foreach ($rows as $row) {
                $rowIndex = $row['row_index'];
                if (isset($savedMarks[$rowIndex])) {
                    $this->marksSecured[$rowIndex] = $this->clampMarksForRow(
                        $rowIndex,
                        $savedMarks[$rowIndex]->marks_secured
                    );
                }
            }
        }
    }

    protected function getMaxMarksForRow(int $rowIndex): int
    {
        foreach ($this->groupedCriteria as $rows) {
            foreach ($rows as $row) {
                if ($row['row_index'] === $rowIndex) {
                    return (int) ($row['max_marks'] ?? 0);
                }
            }
        }

        return 0;
    }

    protected function clampMarksForRow(int $rowIndex, $value): string
    {
        if ($value === '' || $value === null) {
            return '';
        }

        $maxMarks = $this->getMaxMarksForRow($rowIndex);
        $numeric = (int) $value;

        return (string) max(0, min($maxMarks, $numeric));
    }

    protected function isInvalidMarksForRow(int $rowIndex, $value): bool
    {
        if ($value === '' || $value === null) {
            return false;
        }

        $maxMarks = $this->getMaxMarksForRow($rowIndex);
        $numeric = (int) $value;

        return $numeric < 0 || $numeric > $maxMarks;
    }

    public function updatedMarksSecured($value, $key): void
    {
        if (!$this->ensureFormIsEditable()) {
            return;
        }

        if ($key === null) {
            return;
        }

        $rowIndex = (int) $key;
        $maxMarks = $this->getMaxMarksForRow($rowIndex);

        if ($value !== '' && $value !== null) {
            $numeric = (int) $value;
            $this->marksSecured[$rowIndex] = (string) max(0, min($maxMarks, $numeric));
        } else {
            $this->marksSecured[$rowIndex] = '';
        }

        $this->syncTrainingRecommendedFromGaps();
        $this->syncOverallCompetencyFromPerformance();
        $this->syncCompetencyEvaluationFromCombinedMarks();
    }

    public function updatedOverallCompetency(): void
    {
        if (!$this->syncingOverallCompetency) {
            $this->overallCompetencyCustomized = true;
        }
    }

    public function updatedCompetencyMarks($value): void
    {
        if (!$this->ensureFormIsEditable()) {
            return;
        }

        $this->syncCompetencyEvaluationFromCombinedMarks();
    }

    /**
     * Overall evaluation = performance level from combined Operational + Domain marks (/200 scale).
     */
    protected function syncCompetencyEvaluationFromCombinedMarks(): void
    {
        $this->competencyEvaluation = $this->getPerformanceLevel();
    }

    /**
     * Map a mark total to its competency evaluation label.
     */
    public static function competencyEvaluationForMarks($marks): ?string
    {
        if ($marks === null || $marks === '' || !is_numeric($marks)) {
            return null;
        }

        $value = (float) $marks;

        return match (true) {
            $value >= 80 => 'Excellent',
            $value >= 65 => 'Competent',
            $value >= 45 => 'Satisfactory',
            $value >= 0 => 'Needs Improvement',
            default => null,
        };
    }

    public function applyOverallCompetencySuggestion(string $level): void
    {
        if (!in_array($level, self::performanceLevelHierarchy(), true)) {
            return;
        }

        $this->overallCompetencyCustomized = true;
        $this->overallCompetency = $level;
    }

    public function applyStrengthObservedSuggestion(string $value): void
    {
        if (!in_array($value, self::strengthObservedSuggestions(), true)) {
            return;
        }

        $this->strengthObserved = $value;
    }

    public function applyAreaOfImprovementSuggestion(string $value): void
    {
        if (!in_array($value, self::areaOfImprovementSuggestions(), true)) {
            return;
        }

        $items = $this->splitCsvValues($this->areaOfImprovement);
        $key = array_search($value, $items, true);

        if ($key !== false) {
            unset($items[$key]);
        } else {
            $items[] = $value;
        }

        $this->areaOfImprovement = implode(', ', array_values($items));
    }

    public function isAreaOfImprovementSelected(string $value): bool
    {
        return in_array($value, $this->splitCsvValues($this->areaOfImprovement), true);
    }

    /** @return list<string> */
    protected function splitCsvValues(?string $raw): array
    {
        if ($raw === null || trim($raw) === '') {
            return [];
        }

        return array_values(array_filter(
            array_map('trim', explode(',', $raw)),
            fn (string $item): bool => $item !== ''
        ));
    }

    public function applyTrainingRecommendedSuggestion(string $value): void
    {
        if (! array_key_exists($value, self::trainingRecommendedSuggestions())) {
            return;
        }

        $this->trainingRecommendedCustomized = true;
        $this->trainingRecommended = $value;

        if ($value !== 'yes' && ! $this->canEditTrainingNeeds) {
            $this->trainingNeeds = '';
            $this->secondTrainingNeed = '';
        }
    }

    /** @return list<string> */
    public static function strengthObservedSuggestions(): array
    {
        return ['Excellent', 'Good', 'Average', 'Needs improvement'];
    }

    /** @return list<string> */
    public static function areaOfImprovementSuggestions(): array
    {
        return [
            'Communication',
            'Safety awareness',
            'Adaptability',
            'Leadership and supervision',
            'Professional Attitude',
            'Operation and Control skills',
            'Maintenance practices',
            'SoPs',
            'Technical knowledge',
            'Troubleshooting',
        ];
    }

    /** @return array<string, string> */
    public static function trainingRecommendedSuggestions(): array
    {
        return [
            'yes' => 'Yes',
            'no' => 'No',
            'no_already_competent' => 'No - Already Competent',
        ];
    }

    public static function trainingRecommendedLabel(string $value): string
    {
        return self::trainingRecommendedSuggestions()[$value] ?? 'No';
    }

    /**
     * Second training-need box only when it already has real content (legacy assessments).
     */
    public function hasSecondTrainingNeed(): bool
    {
        $value = trim(strip_tags((string) $this->secondTrainingNeed));

        if ($value === '') {
            return false;
        }

        return ! in_array(mb_strtolower($value), ['n/a', 'na', '-', 'nil', 'none', '.'], true);
    }

    public static function performanceLevelHierarchy(): array
    {
        return [
            'Highly Competent',
            'Competent',
            'Satisfactorily Competent',
            'Developing Competency',
            'Needs Significant Improvement',
            'NA',
        ];
    }

    public static function performanceLevelLabel(string $level): string
    {
        return match ($level) {
            'Highly Competent' => 'Highly Competent (172–200)',
            'Competent' => 'Competent (142–171)',
            'Satisfactorily Competent' => 'Satisfactorily Competent (112–141)',
            'Developing Competency' => 'Developing Competency (82–111)',
            'Needs Significant Improvement' => 'Needs Significant Improvement (0–81)',
            'NA' => 'NA',
            default => $level,
        };
    }

    public function getPerformanceLevelSuggestionsProperty(): array
    {
        $current = $this->getPerformanceLevel();
        $hierarchy = self::performanceLevelHierarchy();
        $index = array_search($current, $hierarchy, true);

        if ($index === false) {
            return $hierarchy;
        }

        return array_slice($hierarchy, $index);
    }

    protected function syncOverallCompetencyFromPerformance(): void
    {
        if ($this->overallCompetencyCustomized) {
            return;
        }

        $this->syncingOverallCompetency = true;
        $this->overallCompetency = $this->getPerformanceLevel();
        $this->syncingOverallCompetency = false;
    }

    protected function syncTrainingRecommendedFromGaps(): void
    {
        if ($this->trainingRecommendedCustomized) {
            return;
        }

        foreach ($this->groupedCriteria as $rows) {
            foreach ($rows as $row) {
                if ((int) $this->getSkillGap($row['row_index'], $row['pass_marks']) > 0) {
                    $this->trainingRecommended = 'yes';
                    return;
                }
            }
        }
    }

    public function getSkillGap(int $rowIndex, $passMarks): string
    {
        return SkillGapAssessmentReportBuilder::skillGap(
            $this->marksSecured[$rowIndex] ?? '',
            $passMarks
        );
    }

    public function getCategoryFullMarks(string $categoryName): int
    {
        $total = 0;
        foreach ($this->groupedCriteria[$categoryName] ?? [] as $row) {
            $total += (int)($row['max_marks'] ?? 0);
        }
        return $total;
    }

    public function getCategoryObtained(string $categoryName): int
    {
        $total = 0;
        foreach ($this->groupedCriteria[$categoryName] ?? [] as $row) {
            $marks = $this->marksSecured[$row['row_index']] ?? 0;
            $total += (int)($marks ?: 0);
        }
        return $total;
    }

    public function getTotalFullMarks(): int
    {
        $total = 0;
        foreach ($this->groupedCriteria as $categoryName => $rows) {
            $total += $this->getCategoryFullMarks($categoryName);
        }
        return $total;
    }

    public function getTotalObtained(): int
    {
        $total = 0;
        foreach ($this->groupedCriteria as $categoryName => $rows) {
            $total += $this->getCategoryObtained($categoryName);
        }
        return $total;
    }

    /**
     * Overall performance level from Operational + Domain Knowledge marks,
     * scored on a 200-point scale:
     * 172–200 Highly Competent, 142–171 Competent, 112–141 Satisfactorily Competent,
     * 82–111 Developing Competency, 0–81 Needs Significant Improvement.
     */
    public function getPerformanceLevel(): string
    {
        $totalFull = $this->getOverallFullMarks();
        $totalObtained = $this->getOverallObtainedMarks();

        if ($totalFull <= 0 || $totalObtained <= 0) {
            return 'NA';
        }

        // Normalize to marks out of 200 when operational full marks differ from 100.
        $scoreOutOf200 = ($totalObtained / $totalFull) * 200;

        return self::competencyRatingForScoreOutOf200($scoreOutOf200);
    }

    public static function competencyRatingForScoreOutOf200(float $scoreOutOf200): string
    {
        return match (true) {
            $scoreOutOf200 >= 172 => 'Highly Competent',
            $scoreOutOf200 >= 142 => 'Competent',
            $scoreOutOf200 >= 112 => 'Satisfactorily Competent',
            $scoreOutOf200 >= 82 => 'Developing Competency',
            $scoreOutOf200 >= 0 => 'Needs Significant Improvement',
            default => 'NA',
        };
    }

    public function getOverallFullMarks(): int
    {
        return $this->getTotalFullMarks() + $this->getDomainTotalFullMarks();
    }

    public function getOverallObtainedMarks(): float
    {
        return $this->getTotalObtained() + $this->getDomainTotalObtained();
    }

    public function saveDraft()
    {
        if (!$this->ensureFormIsEditable()) {
            return null;
        }

        return $this->persistAssessment(submit: false);
    }

    public function submit()
    {
        if (!$this->ensureFormIsEditable()) {
            return null;
        }

        return $this->persistAssessment(submit: true);
    }

    public function openReview(string $mode): void
    {
        if (!$this->ensureFormIsEditable()) {
            return;
        }

        $assessment = $this->recordId
            ? SkillGapAssessment::find($this->recordId)
            : null;

        if ($mode === 'submit') {
            if (!SkillGapAuthorization::canFinalSubmitAssessment(auth()->user(), $assessment)) {
                abort(403);
            }
        } elseif (!SkillGapAuthorization::canSaveDraftAssessment(auth()->user(), $assessment)) {
            abort(403);
        }

        $this->reviewMode = $mode === 'submit' ? 'submit' : 'draft';
        $this->buildReviewData();
        $this->showReviewModal = true;
    }

    public function closeReviewModal(): void
    {
        $this->showReviewModal = false;
    }

    public function confirmReview()
    {
        $this->showReviewModal = false;

        return $this->persistAssessment(submit: $this->reviewMode === 'submit');
    }

    protected function buildReviewData(): void
    {
        $blanks = [];
        $summary = [];

        $add = function (string $label, $value) use (&$blanks, &$summary): void {
            $text = is_string($value) ? trim($value) : $value;

            if ($text === null || $text === '') {
                $blanks[] = $label;

                return;
            }

            $summary[] = ['label' => $label, 'value' => (string) $text];
        };

        $jobRoleName = $this->selectedJobRoleId
            ? JobRole::query()->whereKey($this->selectedJobRoleId)->value('name')
            : null;

        $add('Company / BP Name', $this->companyBpName);
        $add('Job Role', $jobRoleName);
        $add('Assessment Date', $this->assessmentDate);

        if ($this->canEditEmployeeDetails) {
            $add('Employee Name', $this->empName);
            $add('Employee Ref No', $this->empRefNo);
            $add('Gate Pass No', $this->empGatePassNo);
            $add('Gender', $this->empGender);
            $add('Basic Qualification', $this->empBasicQualification);
            $add('Grade', $this->empGrade);
            $add('Plant / Area / Location', $this->empPlantAreaLocation);
            $add('Department', $this->empDepartment);
            $add('Designation', $this->empDesignation);
            $add('Trade', $this->empTrade);
            $add('ID Type', $this->empIdType);
            $add('ID Proof No', $this->empIdProofNo);
            $add('Phone Number', $this->empPhoneNumber);
            $add('Address', $this->empAddress);
        }

        $totalRows = count($this->criteriaRows);
        $filledRows = 0;

        foreach ($this->criteriaRows as $rowIndex => $row) {
            if (trim((string) ($this->marksSecured[$rowIndex] ?? '')) !== '') {
                $filledRows++;
            }
        }

        if ($totalRows > 0) {
            $missing = $totalRows - $filledRows;

            if ($missing > 0) {
                $blanks[] = $missing . ' of ' . $totalRows . ' assessment criteria marks not entered';
            } else {
                $summary[] = ['label' => 'Assessment Criteria Marks', 'value' => 'All ' . $totalRows . ' entered'];
            }
        }

        $add('Strength Observed', $this->strengthObserved);
        $add('Area of Improvement', $this->areaOfImprovement);
        $add('Overall Competency', $this->overallCompetency);
        $add('Competency Evaluation', $this->competencyEvaluation);

        $summary[] = [
            'label' => 'Training Recommended',
            'value' => match ($this->trainingRecommended) {
                'yes' => 'Yes',
                'no_already_competent' => 'No - Already Competent',
                default => 'No',
            },
        ];

        $add('Training Needs (1)', $this->trainingNeeds);
        $add('Training Needs (2)', $this->secondTrainingNeed);
        $add('Participant Remarks', $this->participantRemarks);
        $add('Assessor Remarks (internal)', $this->assessorRemarks);

        $this->reviewBlanks = $blanks;
        $this->reviewSummary = $summary;
    }

    public function getCanCreateVendorEmployeeProperty(): bool
    {
        if ($this->assignmentLocked || $this->isFormLocked) {
            return false;
        }

        return auth()->user()?->can('create', VendorEmployee::class) ?? false;
    }

    public function openCreateVendorEmployeeModal(?string $search = null): void
    {
        if (!$this->canCreateVendorEmployee) {
            return;
        }

        if (!$this->vendorId) {
            session()->flash('error', 'Please select a vendor first.');

            return;
        }

        $this->resetErrorBag(['newEmployeeName', 'newEmployeeRefNo', 'newEmployeeJobRoleId']);
        $this->newEmployeeName = trim((string) $search);
        $this->newEmployeeRefNo = '';
        $this->newEmployeeJobRoleId = null;
        $this->showCreateEmployeeModal = true;
    }

    public function closeCreateVendorEmployeeModal(): void
    {
        $this->showCreateEmployeeModal = false;
        $this->newEmployeeName = '';
        $this->newEmployeeRefNo = '';
        $this->newEmployeeJobRoleId = null;
        $this->resetErrorBag(['newEmployeeName', 'newEmployeeRefNo', 'newEmployeeJobRoleId']);
    }

    public function createVendorEmployee(): void
    {
        if (!$this->ensureFormIsEditable()) {
            return;
        }

        $this->authorize('create', VendorEmployee::class);

        if (!$this->vendorId) {
            session()->flash('error', 'Please select a vendor first.');

            return;
        }

        $this->validate([
            'newEmployeeName' => ['required', 'string', 'max:255'],
            'newEmployeeRefNo' => [
                'required',
                'string',
                'max:100',
                \Illuminate\Validation\Rule::unique('vendor_employees', 'employee_ref_no')
                    ->where(fn ($query) => $query->where('vendor_id', $this->vendorId)),
            ],
            'newEmployeeJobRoleId' => ['nullable', 'integer', 'exists:job_roles,id'],
        ], [
            'newEmployeeName.required' => 'Employee name is required.',
            'newEmployeeRefNo.required' => 'Employee ID / Ref. No is required.',
            'newEmployeeRefNo.unique' => 'This Employee ID already exists for this vendor. Please use a different ID.',
        ]);

        // Extra safety: case-insensitive duplicate check for the same vendor.
        $refNo = trim($this->newEmployeeRefNo);
        $alreadyExists = VendorEmployee::query()
            ->where('vendor_id', $this->vendorId)
            ->whereRaw('LOWER(employee_ref_no) = ?', [strtolower($refNo)])
            ->exists();

        if ($alreadyExists) {
            $this->addError(
                'newEmployeeRefNo',
                'This Employee ID already exists for this vendor. Please use a different ID.'
            );

            return;
        }

        $employee = VendorEmployee::query()->create([
            'vendor_id' => $this->vendorId,
            'name' => trim($this->newEmployeeName),
            'employee_ref_no' => $refNo,
            'job_role_id' => $this->newEmployeeJobRoleId,
        ]);

        $label = trim($employee->name . ($employee->employee_ref_no ? ' (' . $employee->employee_ref_no . ')' : ''));

        $this->closeCreateVendorEmployeeModal();
        $this->vendorEmployeeId = (int) $employee->id;
        $this->updatedVendorEmployeeId($this->vendorEmployeeId);

        $this->dispatch('sga-employee-created', [
            'value' => (string) $employee->id,
            'text' => $label,
            'vendorId' => (string) $this->vendorId,
        ]);

        session()->flash('message', 'Employee created and selected. Continue with the assessment.');
    }

    public function getIsFormLockedProperty(): bool
    {
        if (!$this->recordId) {
            return false;
        }

        $assessment = SkillGapAssessment::find($this->recordId);

        if (!$assessment) {
            return false;
        }

        if ($assessment->isSubmitted() && !SkillGapAuthorization::isSuperAdmin(auth()->user())) {
            return true;
        }

        return !SkillGapAuthorization::canModifyAssessment(auth()->user(), $assessment);
    }

    public function getIsViewOnlyProperty(): bool
    {
        if (!$this->recordId) {
            return false;
        }

        $assessment = SkillGapAssessment::find($this->recordId);

        if (!$assessment || !SkillGapAuthorization::canViewAssessment(auth()->user(), $assessment)) {
            return false;
        }

        return !SkillGapAuthorization::canModifyAssessment(auth()->user(), $assessment);
    }

    public function getIsAdminEditingOthersProperty(): bool
    {
        if (!$this->recordId) {
            return false;
        }

        $user = auth()->user();
        $assessment = SkillGapAssessment::with('assessor')->find($this->recordId);

        if (!$assessment || !SkillGapAuthorization::isSuperAdmin($user)) {
            return false;
        }

        return $assessment->assessor_id !== null
            && (int) $assessment->assessor_id !== (int) $user->id;
    }

    public function getCanEditAsSuperAdminProperty(): bool
    {
        return SkillGapAuthorization::isSuperAdmin(auth()->user());
    }

    public function getAssessmentStatusProperty(): ?string
    {
        if (!$this->recordId) {
            return null;
        }

        return SkillGapAssessment::find($this->recordId)?->status;
    }

    protected function persistAssessment(bool $submit)
    {
        if ($this->isFormLocked) {
            session()->flash('error', 'This assessment has been submitted and cannot be edited.');

            return null;
        }

        if ($this->recordId) {
            $assessment = SkillGapAssessment::findOrFail($this->recordId);
            $this->authorize('update', $assessment);

            if ($submit && !SkillGapAuthorization::canFinalSubmitAssessment(auth()->user(), $assessment)) {
                abort(403);
            }

            if (!$submit && !SkillGapAuthorization::canSaveDraftAssessment(auth()->user(), $assessment)) {
                abort(403);
            }
        } else {
            $this->authorize('create', SkillGapAssessment::class);

            if ($submit && !SkillGapAuthorization::canFinalSubmitAssessment(auth()->user())) {
                abort(403);
            }

            if (!$submit && !SkillGapAuthorization::canSaveDraftAssessment(auth()->user())) {
                abort(403);
            }
        }

        $this->validate([
            'vendorId'         => 'required',
            'vendorEmployeeId' => 'required',
            'assessmentDate'   => 'required',
        ]);

        if (empty($this->groupedCriteria)) {
            $this->addError('selectedJobRoleId', 'Please select a job role to load the assessment template.');

            return null;
        }

        $assessmentId = null;
        $isSuperAdmin = SkillGapAuthorization::isSuperAdmin(auth()->user());
        $before = [];

        if ($this->recordId) {
            $existing = SkillGapAssessment::with('assessor')->findOrFail($this->recordId);
            $before = $existing->only(SkillGapAssessmentChangeLogger::TRACKED_FIELDS);
        }

        DB::transaction(function () use (&$assessmentId, $submit, $isSuperAdmin, $before) {
            if ($this->employee && $this->canEditEmployeeDetails) {
                $this->employee->update([
                    'employee_ref_no' => $this->empRefNo,
                    'name' => $this->empName,
                    'gate_pass_no' => $this->empGatePassNo,
                    'gender' => $this->empGender,
                    'basic_qualification' => $this->empBasicQualification,
                    'grade' => $this->empGrade,
                    'plant_area_location' => $this->empPlantAreaLocation,
                    'department' => $this->empDepartment,
                    'designation' => $this->empDesignation,
                    'trade' => $this->empTrade,
                    'id_type' => $this->empIdType,
                    'id_proof_no' => $this->empIdProofNo,
                    'phone_number' => $this->empPhoneNumber,
                    'address' => $this->empAddress,
                ]);
            }

            $data = [
                'vendor_employee_id' => $this->vendorEmployeeId,
                'job_role_id' => $this->selectedJobRoleId,
                'company_bp_name' => $this->companyBpName,
                'assessment_date' => $this->assessmentDate,
                'strength_observed' => $this->strengthObserved,
                'area_of_improvement' => $this->areaOfImprovement,
                'overall_competency' => $this->overallCompetency,
                'competency_evaluation' => $this->getPerformanceLevel(),
                'domain_marks_by_category' => $this->domainMarksForPersist() ?: null,
                'competency_marks' => ($domainTotal = $this->getDomainTotalObtained()) > 0 || $this->hasAnyDomainMarksEntered()
                    ? round($domainTotal, 2)
                    : (
                        ($this->competencyMarks === null || $this->competencyMarks === '' || ! is_numeric($this->competencyMarks))
                            ? null
                            : (float) $this->competencyMarks
                    ),
                'training_recommended' => $this->trainingRecommended === 'yes',
                'training_recommended_status' => $this->trainingRecommended,
                'training_needs' => $this->trainingNeeds,
                'second_training_need' => $this->secondTrainingNeed,
                'participant_remarks' => $this->participantRemarks,
                'assessor_remarks' => $this->assessorRemarks,
                'status' => $submit ? SkillGapAssessment::STATUS_SUBMITTED : SkillGapAssessment::STATUS_DRAFT,
                'submitted_at' => $submit ? now() : null,
            ];

            if (!$this->recordId || !$isSuperAdmin) {
                $data['assessor_id'] = auth()->id();
            }

            $existingDomainMarksByCriteriaId = [];

            if ($this->recordId) {
                $assessment = SkillGapAssessment::with('assessor')->findOrFail($this->recordId);

                if (! $this->jobRoleChanged) {
                    $existingDomainMarksByCriteriaId = SkillGapAssessmentCriteria::query()
                        ->where('skill_gap_assessment_id', $this->recordId)
                        ->whereNotNull('domain_marks_secured')
                        ->pluck('domain_marks_secured', 'assessment_criteria_id')
                        ->all();
                }

                $assessment->update($data);
                SkillGapAssessmentCriteria::where('skill_gap_assessment_id', $this->recordId)->delete();
            } else {
                $assessment = SkillGapAssessment::create($data);
                $this->recordId = $assessment->id;
                SkillGapAssessmentChangeLogger::logCreated($assessment, auth()->user());
            }

            foreach ($this->criteriaRows as $rowIndex => $row) {
                $marks = $this->clampMarksForRow($rowIndex, $this->marksSecured[$rowIndex] ?? '');

                SkillGapAssessmentCriteria::create([
                    'skill_gap_assessment_id' => $assessment->id,
                    'assessment_criteria_id' => $row['criteria_id'],
                    'marks_secured' => $marks !== '' ? (int) $marks : 0,
                    'domain_marks_secured' => $existingDomainMarksByCriteriaId[$row['criteria_id']] ?? null,
                ]);
            }

            $assessment->refresh();
            $after = $assessment->only(SkillGapAssessmentChangeLogger::TRACKED_FIELDS);

            if ($this->recordId && $before !== []) {
                SkillGapAssessmentChangeLogger::logSave($assessment, auth()->user(), $before, $after, $submit);
            } elseif ($submit) {
                SkillGapAssessmentChangeLogger::logSave($assessment, auth()->user(), [], $after, true);
            }

            $assessmentId = $assessment->id;
            $this->syncAssignmentForAssessment($assessment, $submit);
        });

        $this->initialJobRoleId = $this->selectedJobRoleId;
        $this->jobRoleChanged = false;

        session()->flash(
            'message',
            $submit
                ? 'Assessment submitted successfully. It can no longer be edited.'
                : 'Assessment saved as draft. You can continue editing and submit when ready.'
        );

        return redirect()->to('/admin/skill-gap-assessments/' . $assessmentId . '/edit');
    }

    protected function syncAssignmentForAssessment(SkillGapAssessment $assessment, bool $submit): void
    {
        $assignmentQuery = VendorSkillGapAssignment::query();

        if ($this->assignmentId) {
            $assignmentQuery->where('id', $this->assignmentId);
        } else {
            $assessorId = $assessment->assessor_id ?: auth()->id();
            $assignmentQuery
                ->where('vendor_employee_id', $assessment->vendor_employee_id)
                ->when($assessorId, fn ($query) => $query->where('assessor_id', $assessorId))
                ->where(function ($query) use ($assessment) {
                    $query->whereNull('skill_gap_assessment_id')
                        ->orWhere('skill_gap_assessment_id', $assessment->id);
                });
        }

        if (!SkillGapAuthorization::isSuperAdmin(auth()->user()) && !$this->assignmentId) {
            $assignmentQuery->where('assessor_id', auth()->id());
        }

        $assignment = $assignmentQuery->first();

        if (!$assignment) {
            return;
        }

        $assignment->update([
            'skill_gap_assessment_id' => $assessment->id,
            'status' => $submit ? 'completed' : 'released',
        ]);

        $this->assignmentId = $assignment->id;
    }

    public function render()
    {
        $selectedJobRoleName = $this->selectedJobRoleId
            ? JobRole::query()->whereKey($this->selectedJobRoleId)->value('name')
            : null;

        $companyBpVendorId = $this->employee?->vendor_id ?? $this->vendorId;

        $assessment = $this->recordId
            ? SkillGapAssessment::with(['assessor', 'vendorEmployee.vendor'])->find($this->recordId)
            : null;

        $activeVendor = $this->vendor ?? $this->employee?->vendor ?? $assessment?->vendorEmployee?->vendor;

        return view(SkillGapAssessmentReportBuilder::resolveFormView($activeVendor), [
            'selectedJobRoleName'      => $selectedJobRoleName,
            'companyBpVendorId'        => $companyBpVendorId,
            'canEditEmployeeDetails'   => $this->canEditEmployeeDetails,
            'canEditEmployeePhoto'     => $this->canEditEmployeePhoto,
            'canEditTrainingNeeds'     => $this->canEditTrainingNeeds,
            'canViewPdf'               => $this->canViewPdf,
            'canSaveDraft'             => $this->canSaveDraft,
            'canFinalSubmit'           => $this->canFinalSubmit,
            'isFormLocked'             => $this->isFormLocked,
            'isViewOnly'               => $this->isViewOnly,
            'isAdminEditingOthers'     => $this->isAdminEditingOthers,
            'assessmentStatus'         => $this->assessmentStatus,
            'canEditAsSuperAdmin'      => $this->canEditAsSuperAdmin,
            'canCreateVendorEmployee'  => $this->canCreateVendorEmployee,
            'createEmployeeJobRoles'   => JobRole::query()->orderBy('name')->pluck('name', 'id')->all(),
            'assessorName'             => $assessment?->assessor?->name,
            'changesLog'               => $assessment
                ? SkillGapAssessmentChangeLogger::entries($assessment)
                : [],
        ]);
    }

    public function nextChangesLogPage(): void
    {
        $this->changesLogPage++;
    }

    public function prevChangesLogPage(): void
    {
        $this->changesLogPage = max(1, $this->changesLogPage - 1);
    }

    public function goToChangesLogPage(int $page): void
    {
        $this->changesLogPage = max(1, $page);
    }
}
