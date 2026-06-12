<?php

namespace App\Livewire;

use App\Models\AssessmentCriteria;
use App\Models\JobRole;
use App\Models\SkillCategory;
use App\Models\SpecificSkill;
use App\Support\SkillGapAuthorization;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Livewire\Component;

class SkillGapWiringBoard extends Component
{
    use AuthorizesRequests;

    public int $jobRoleId;

    public string $search = '';

    public ?int $expandedCategoryId = null;

    public ?int $expandedSkillId = null;

    /** @var list<int> */
    public array $roleCategoryIds = [];

    public bool $showPicker = false;

    public string $pickerContext = '';

    public ?int $pickerCategoryId = null;

    public ?int $pickerSkillId = null;

    public string $pickerSearch = '';

    public function mount(?int $jobRoleId = null): void
    {
        $this->jobRoleId = $jobRoleId ?? (int) request()->route('record');
        $this->authorizeAccess();

        $stored = session()->get($this->roleCategoriesSessionKey(), []);
        $this->roleCategoryIds = is_array($stored) ? array_map('intval', $stored) : [];

        $this->syncRoleCategoriesFromAssignments();
    }

    public function openCategoryPicker(): void
    {
        $this->pickerContext = 'category';
        $this->pickerCategoryId = null;
        $this->pickerSkillId = null;
        $this->pickerSearch = '';
        $this->showPicker = true;
    }

    public function openSkillPicker(int $categoryId): void
    {
        $this->expandedCategoryId = $categoryId;
        $this->expandedSkillId = null;
        $this->pickerContext = 'skill';
        $this->pickerCategoryId = $categoryId;
        $this->pickerSkillId = null;
        $this->pickerSearch = '';
        $this->showPicker = true;
    }

    public function openCriteriaPicker(int $skillId, int $categoryId): void
    {
        $this->expandedCategoryId = $categoryId;
        $this->expandedSkillId = $skillId;
        $this->pickerContext = 'criteria';
        $this->pickerCategoryId = $categoryId;
        $this->pickerSkillId = $skillId;
        $this->pickerSearch = '';
        $this->showPicker = true;
    }

    public function closePicker(): void
    {
        $this->showPicker = false;
        $this->pickerContext = '';
        $this->pickerCategoryId = null;
        $this->pickerSkillId = null;
        $this->pickerSearch = '';
    }

    public function pickItem(int $id): void
    {
        match ($this->pickerContext) {
            'category' => $this->addCategoryToRole($id),
            'skill' => $this->addSkillToCategory($id, $this->pickerCategoryId),
            'criteria' => $this->attachCriteriaToJobRole($id),
            default => null,
        };

        $this->closePicker();
    }

    public function selectCategory(int $categoryId): void
    {
        $this->expandedCategoryId = $categoryId;
        $this->expandedSkillId = null;
        $this->dispatch('sgw-pools-redraw');
    }

    public function selectSkill(int $skillId): void
    {
        $this->expandedSkillId = $skillId;

        $skill = SpecificSkill::query()->find($skillId);
        if ($skill?->skill_category_id) {
            $this->expandedCategoryId = $skill->skill_category_id;
        }

        $this->dispatch('sgw-pools-redraw');
    }

    public function addCategoryToRole(int $categoryId): void
    {
        $this->authorizeAccess();

        if (!in_array($categoryId, $this->roleCategoryIds, true)) {
            $this->roleCategoryIds[] = $categoryId;
            $this->persistRoleCategories();
            session()->flash('wiring_message', 'Category added to job role template.');
        }

        $this->expandedCategoryId = $categoryId;
        $this->expandedSkillId = null;

        $this->dispatch('sgw-pools-redraw');
    }

    public function addSkillToCategory(int $skillId, ?int $categoryId): void
    {
        $this->authorizeAccess();

        if (!$categoryId) {
            session()->flash('wiring_error', 'Select a category first.');

            return;
        }

        $skill = SpecificSkill::query()->findOrFail($skillId);
        $skill->update(['skill_category_id' => $categoryId]);

        $this->expandedCategoryId = $categoryId;
        $this->expandedSkillId = $skillId;

        session()->flash('wiring_message', 'Specific skill linked to category.');
        $this->dispatch('sgw-pools-redraw');
    }

    public function attachCriteriaToJobRole(int $criteriaId): void
    {
        $this->authorizeAccess();

        $jobRole = JobRole::query()->findOrFail($this->jobRoleId);
        $criteria = AssessmentCriteria::query()->with('specificSkill')->findOrFail($criteriaId);

        if ($jobRole->assessmentCriterias()->whereKey($criteriaId)->exists()) {
            session()->flash('wiring_error', 'Criteria is already on this job role.');

            return;
        }

        if ($criteria->specificSkill?->skill_category_id) {
            $this->addCategoryToRole($criteria->specificSkill->skill_category_id);
        }

        if ($criteria->specific_skill_id) {
            $this->expandedSkillId = $criteria->specific_skill_id;
        }

        $nextSort = (int) ($jobRole->assessmentCriterias()->max('assessment_criteria_job_role.sort_order') ?? 0) + 1;

        $jobRole->assessmentCriterias()->attach($criteriaId, [
            'max_marks' => $criteria->max_marks ?? 0,
            'min_marks' => $criteria->min_marks ?? 0,
            'pass_marks' => $criteria->pass_marks ?? 0,
            'sort_order' => $nextSort,
        ]);

        $this->syncRoleCategoriesFromAssignments();

        session()->flash('wiring_message', 'Criteria added under the skill chain for this job role.');
        $this->dispatch('sgw-pools-redraw');
    }

    public function removeCategoryFromRole(int $categoryId): void
    {
        $this->authorizeAccess();

        $criteriaIds = AssessmentCriteria::query()
            ->whereHas('specificSkill', fn ($query) => $query->where('skill_category_id', $categoryId))
            ->pluck('id');

        JobRole::query()
            ->findOrFail($this->jobRoleId)
            ->assessmentCriterias()
            ->detach($criteriaIds);

        $this->roleCategoryIds = array_values(array_filter(
            $this->roleCategoryIds,
            fn (int $id): bool => $id !== $categoryId
        ));
        $this->persistRoleCategories();

        if ($this->expandedCategoryId === $categoryId) {
            $this->expandedCategoryId = null;
            $this->expandedSkillId = null;
        }

        session()->flash('wiring_message', 'Category and its criteria were removed from this job role.');
        $this->dispatch('sgw-pools-redraw');
    }

    public function removeSkillFromCategory(int $skillId): void
    {
        $this->authorizeAccess();

        $criteriaIds = AssessmentCriteria::query()
            ->where('specific_skill_id', $skillId)
            ->pluck('id');

        JobRole::query()
            ->findOrFail($this->jobRoleId)
            ->assessmentCriterias()
            ->detach($criteriaIds);

        if ($this->expandedSkillId === $skillId) {
            $this->expandedSkillId = null;
        }

        session()->flash('wiring_message', 'Skill branch removed from this job role.');
        $this->dispatch('sgw-pools-redraw');
    }

    public function detachCriteriaFromJobRole(int $criteriaId): void
    {
        $this->authorizeAccess();

        JobRole::query()
            ->findOrFail($this->jobRoleId)
            ->assessmentCriterias()
            ->detach($criteriaId);

        $this->syncRoleCategoriesFromAssignments();

        session()->flash('wiring_message', 'Criteria removed from job role.');
        $this->dispatch('sgw-pools-redraw');
    }

    public function render()
    {
        $jobRole = JobRole::query()
            ->with(['assessmentCriterias.specificSkill.skillCategory'])
            ->findOrFail($this->jobRoleId);

        $attachedIds = $jobRole->assessmentCriterias->pluck('id')->all();
        $search = mb_strtolower(trim($this->search));

        $this->syncRoleCategoriesFromAssignments();

        $roleCategories = $this->buildRoleCategories($jobRole, $search);
        $skills = $this->buildSkillsForCategory($roleCategories, $search);
        $criteria = $this->buildCriteriaForSkill($jobRole, $skills, $search);
        $pickerOptions = $this->buildPickerOptions($jobRole);
        $pickerParentLabel = $this->buildPickerParentLabel();

        return view('livewire.skill-gap-wiring-board', [
            'jobRole' => $jobRole,
            'roleCategories' => $roleCategories,
            'skills' => $skills,
            'criteria' => $criteria,
            'pickerOptions' => $pickerOptions,
            'pickerParentLabel' => $pickerParentLabel,
            'attachedCount' => count($attachedIds),
        ]);
    }

    private function syncRoleCategoriesFromAssignments(): void
    {
        $categoryIds = AssessmentCriteria::query()
            ->whereHas('jobRoles', fn ($query) => $query->where('job_roles.id', $this->jobRoleId))
            ->with('specificSkill')
            ->get()
            ->map(fn (AssessmentCriteria $criteria) => $criteria->specificSkill?->skill_category_id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $this->roleCategoryIds = array_values(array_unique(array_merge($this->roleCategoryIds, $categoryIds)));
        $this->persistRoleCategories();
    }

    private function roleCategoriesSessionKey(): string
    {
        return 'sgw_role_categories_' . $this->jobRoleId;
    }

    private function persistRoleCategories(): void
    {
        session()->put($this->roleCategoriesSessionKey(), $this->roleCategoryIds);
    }

    private function buildRoleCategories(JobRole $jobRole, string $search): Collection
    {
        return SkillCategory::query()
            ->whereIn('id', $this->roleCategoryIds)
            ->orderBy('name')
            ->get()
            ->map(function (SkillCategory $category) use ($jobRole, $search) {
                if ($search !== '' && !str_contains(mb_strtolower($category->name), $search)) {
                    $hasMatch = $category->specificSkills()->whereHas('assessmentCriterias.jobRoles', fn ($q) => $q->where('job_roles.id', $this->jobRoleId))->exists();
                    if (!$hasMatch) {
                        return null;
                    }
                }

                $criteriaCount = AssessmentCriteria::query()
                    ->whereHas('specificSkill', fn ($q) => $q->where('skill_category_id', $category->id))
                    ->whereHas('jobRoles', fn ($q) => $q->where('job_roles.id', $this->jobRoleId))
                    ->count();

                return [
                    'id' => $category->id,
                    'label' => $category->name,
                    'criteria_count' => $criteriaCount,
                    'skill_count' => $category->specificSkills()->count(),
                ];
            })
            ->filter()
            ->values();
    }

    private function buildSkillsForCategory(Collection $roleCategories, string $search): Collection
    {
        if (!$this->expandedCategoryId) {
            return collect();
        }

        if (!$roleCategories->contains(fn (array $category): bool => $category['id'] === $this->expandedCategoryId)) {
            return collect();
        }

        return SpecificSkill::query()
            ->where('skill_category_id', $this->expandedCategoryId)
            ->orderBy('name')
            ->get()
            ->map(function (SpecificSkill $skill) use ($search) {
                if ($search !== '' && !str_contains(mb_strtolower($skill->name), $search)) {
                    $hasMatch = $skill->assessmentCriterias()
                        ->whereHas('jobRoles', fn ($q) => $q->where('job_roles.id', $this->jobRoleId))
                        ->exists();

                    if (!$hasMatch) {
                        return null;
                    }
                }

                $criteriaCount = $skill->assessmentCriterias()
                    ->whereHas('jobRoles', fn ($q) => $q->where('job_roles.id', $this->jobRoleId))
                    ->count();

                return [
                    'id' => $skill->id,
                    'label' => $skill->name,
                    'category_id' => $skill->skill_category_id,
                    'criteria_count' => $criteriaCount,
                    'total_criteria' => $skill->assessmentCriterias()->count(),
                ];
            })
            ->filter()
            ->values();
    }

    private function buildCriteriaForSkill(JobRole $jobRole, Collection $skills, string $search): Collection
    {
        if (!$this->expandedSkillId) {
            return collect();
        }

        if (!$skills->contains(fn (array $skill): bool => $skill['id'] === $this->expandedSkillId)) {
            return collect();
        }

        $attachedIds = $jobRole->assessmentCriterias->pluck('id')->all();

        return AssessmentCriteria::query()
            ->where('specific_skill_id', $this->expandedSkillId)
            ->orderBy('description')
            ->get()
            ->map(function (AssessmentCriteria $criteria) use ($search, $attachedIds) {
                if ($search !== '' && !str_contains(mb_strtolower($criteria->description), $search)) {
                    return null;
                }

                return [
                    'id' => $criteria->id,
                    'label' => $criteria->description,
                    'attached' => in_array($criteria->id, $attachedIds, true),
                    'max_marks' => $criteria->max_marks,
                ];
            })
            ->filter()
            ->values();
    }

    private function buildPickerParentLabel(): ?string
    {
        return match ($this->pickerContext) {
            'skill' => SkillCategory::query()->whereKey($this->pickerCategoryId)->value('name'),
            'criteria' => SpecificSkill::query()->whereKey($this->pickerSkillId)->value('name'),
            default => null,
        };
    }

    private function buildPickerOptions(JobRole $jobRole): array
    {
        if (!$this->showPicker || $this->pickerContext === '') {
            return [];
        }

        $term = trim($this->pickerSearch);

        return match ($this->pickerContext) {
            'category' => SkillCategory::query()
                ->when($term !== '', fn ($q) => $q->where('name', 'like', '%' . $term . '%'))
                ->whereNotIn('id', $this->roleCategoryIds)
                ->orderBy('name')
                ->limit(50)
                ->get()
                ->map(fn (SkillCategory $category) => ['id' => $category->id, 'label' => $category->name])
                ->all(),
            'skill' => $this->pickerCategoryId
                ? SpecificSkill::query()
                    ->with('skillCategory')
                    ->when($term !== '', fn ($q) => $q->where('name', 'like', '%' . $term . '%'))
                    ->where(function ($query) {
                        $query
                            ->where('skill_category_id', $this->pickerCategoryId)
                            ->orWhereNull('skill_category_id');
                    })
                    ->orderBy('name')
                    ->limit(50)
                    ->get()
                    ->map(fn (SpecificSkill $skill) => [
                        'id' => $skill->id,
                        'label' => $skill->name,
                        'meta' => $skill->skill_category_id === $this->pickerCategoryId
                            ? $skill->assessmentCriterias()->count() . ' criteria'
                            : 'Unassigned — will link here',
                    ])
                    ->all()
                : [],
            'criteria' => $this->pickerSkillId
                ? AssessmentCriteria::query()
                    ->where('specific_skill_id', $this->pickerSkillId)
                    ->when($term !== '', fn ($q) => $q->where('description', 'like', '%' . $term . '%'))
                    ->whereDoesntHave('jobRoles', fn ($q) => $q->where('job_roles.id', $this->jobRoleId))
                    ->orderBy('description')
                    ->limit(50)
                    ->get()
                    ->map(fn (AssessmentCriteria $criteria) => [
                        'id' => $criteria->id,
                        'label' => $criteria->description,
                        'meta' => 'Max ' . ($criteria->max_marks ?? 0),
                    ])
                    ->all()
                : [],
            default => [],
        };
    }

    private function authorizeAccess(): void
    {
        $user = auth()->user();

        if (
            !$user
            || !(
                SkillGapAuthorization::isSuperAdmin($user)
                || $user->can('Update:JobRole')
                || $user->can('ViewAny:JobRole')
            )
        ) {
            abort(403);
        }
    }
}
