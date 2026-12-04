<?php

namespace App\Livewire;

use App\Models\AssessmentCriteria;
use App\Models\JobRole;
use App\Models\SkillCategory;
use App\Models\SpecificSkill;
use App\Support\JobRoleCriteriaOrdering;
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

    public string $newItemName = '';

    public string $newCriteriaDescription = '';

    public int $newCriteriaMinMarks = 0;

    public int $newCriteriaMaxMarks = 0;

    public int $newCriteriaPassMarks = 0;

    public function mount(?int $jobRoleId = null): void
    {
        $this->jobRoleId = $jobRoleId ?? (int) request()->route('record');
        $this->authorizeAccess();

        $stored = session()->get($this->roleCategoriesSessionKey(), []);
        $sessionIds = is_array($stored) ? array_map('intval', $stored) : [];

        $jobRole = JobRole::query()->find($this->jobRoleId);
        $dbIds = array_map('intval', (array) ($jobRole?->wiring_category_order ?? []));

        $this->roleCategoryIds = $dbIds !== [] ? $dbIds : $sessionIds;

        $this->syncRoleCategoriesFromAssignments();

        $jobRole = JobRole::query()->find($this->jobRoleId);

        if ($jobRole && $this->roleCategoryIds !== []) {
            if (empty($jobRole->wiring_category_order)) {
                JobRoleCriteriaOrdering::saveCategoryOrder($jobRole, $this->roleCategoryIds);
            } else {
                JobRoleCriteriaOrdering::syncPivotSortOrders($jobRole);
            }
        }
    }

    public function openCategoryPicker(): void
    {
        $this->pickerContext = 'category';
        $this->pickerCategoryId = null;
        $this->pickerSkillId = null;
        $this->pickerSearch = '';
        $this->resetCreateForm();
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
        $this->resetCreateForm();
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
        $this->resetCreateForm();
        $this->showPicker = true;
    }

    public function closePicker(): void
    {
        $this->showPicker = false;
        $this->pickerContext = '';
        $this->pickerCategoryId = null;
        $this->pickerSkillId = null;
        $this->pickerSearch = '';
        $this->resetCreateForm();
    }

    public function createCategory(): void
    {
        $this->authorizeAccess();

        $name = trim($this->newItemName !== '' ? $this->newItemName : $this->pickerSearch);

        if ($name === '') {
            session()->flash('wiring_error', 'Enter a category name to create.');

            return;
        }

        $existing = SkillCategory::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
            ->first();

        if ($existing) {
            session()->flash(
                'wiring_error',
                "Category \"{$existing->name}\" already exists. Please select it from the list above instead of creating again."
            );

            return;
        }

        $category = SkillCategory::query()->create(['name' => $name]);
        $this->addCategoryToRole($category->id);
        $this->closePicker();

        session()->flash('wiring_message', "Category \"{$name}\" created and added to this job role.");
    }

    public function createSkill(): void
    {
        $this->authorizeAccess();

        if (!$this->pickerCategoryId) {
            session()->flash('wiring_error', 'Select a category first.');

            return;
        }

        $name = trim($this->newItemName !== '' ? $this->newItemName : $this->pickerSearch);

        if ($name === '') {
            session()->flash('wiring_error', 'Enter a skill name to create.');

            return;
        }

        $existing = SpecificSkill::query()
            ->where('skill_category_id', $this->pickerCategoryId)
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
            ->first();

        if ($existing) {
            session()->flash(
                'wiring_error',
                "Skill \"{$existing->name}\" already exists in this category. Please select it from the list above instead of creating again."
            );

            return;
        }

        $skill = SpecificSkill::query()->create([
            'name' => $name,
            'skill_category_id' => $this->pickerCategoryId,
        ]);

        $this->addSkillToCategory($skill->id, $this->pickerCategoryId);
        $this->closePicker();

        session()->flash('wiring_message', "Skill \"{$name}\" created and linked to the category.");
    }

    public function createCriteria(): void
    {
        $this->authorizeAccess();

        if (!$this->pickerSkillId) {
            session()->flash('wiring_error', 'Select a skill first.');

            return;
        }

        $description = trim($this->newCriteriaDescription !== '' ? $this->newCriteriaDescription : $this->pickerSearch);

        if ($description === '') {
            session()->flash('wiring_error', 'Enter a criteria description to create.');

            return;
        }

        if ($this->newCriteriaMinMarks > $this->newCriteriaMaxMarks && $this->newCriteriaMaxMarks > 0) {
            session()->flash('wiring_error', 'Min marks cannot be greater than max marks.');

            return;
        }

        if ($this->newCriteriaPassMarks > $this->newCriteriaMaxMarks && $this->newCriteriaMaxMarks > 0) {
            session()->flash('wiring_error', 'Pass marks cannot be greater than max marks.');

            return;
        }

        $existing = AssessmentCriteria::query()
            ->where('specific_skill_id', $this->pickerSkillId)
            ->whereRaw('LOWER(TRIM(description)) = ?', [mb_strtolower($description)])
            ->first();

        if ($existing) {
            session()->flash(
                'wiring_error',
                'This assessment criteria already exists under this skill. Please select it from the list above instead of creating again.'
            );

            return;
        }

        $criteria = AssessmentCriteria::query()->create([
            'specific_skill_id' => $this->pickerSkillId,
            'description' => $description,
            'min_marks' => max(0, $this->newCriteriaMinMarks),
            'max_marks' => max(0, $this->newCriteriaMaxMarks),
            'pass_marks' => max(0, $this->newCriteriaPassMarks),
        ]);

        $this->attachCriteriaToJobRole($criteria->id, useFormMarks: true);
        $this->closePicker();

        session()->flash('wiring_message', 'Criteria created and added to this job role.');
    }

    private function resetCreateForm(): void
    {
        $this->newItemName = '';
        $this->newCriteriaDescription = '';
        $this->newCriteriaMinMarks = 0;
        $this->newCriteriaMaxMarks = 0;
        $this->newCriteriaPassMarks = 0;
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

        $jobRole = JobRole::query()->findOrFail($this->jobRoleId);
        $storedOrder = JobRoleCriteriaOrdering::skillOrder($jobRole, $categoryId);

        if (!in_array($skillId, $storedOrder, true)) {
            JobRoleCriteriaOrdering::saveSkillOrder($jobRole, $categoryId, [...$storedOrder, $skillId]);
        }

        $this->expandedCategoryId = $categoryId;
        $this->expandedSkillId = $skillId;

        session()->flash('wiring_message', 'Specific skill linked to category.');
        $this->dispatch('sgw-pools-redraw');
    }

    public function attachCriteriaToJobRole(int $criteriaId, bool $useFormMarks = false): void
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
            'max_marks' => $useFormMarks ? max(0, $this->newCriteriaMaxMarks) : 0,
            'min_marks' => $useFormMarks ? max(0, $this->newCriteriaMinMarks) : 0,
            'pass_marks' => $useFormMarks ? max(0, $this->newCriteriaPassMarks) : 0,
            'domain_min_marks' => 0,
            'domain_max_marks' => 0,
            'domain_pass_marks' => 0,
            'sort_order' => $nextSort,
        ]);

        $this->syncRoleCategoriesFromAssignments();

        session()->flash('wiring_message', 'Criteria added under the skill chain for this job role.');
        JobRoleCriteriaOrdering::syncPivotSortOrders($jobRole->fresh());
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

        $jobRole = JobRole::query()->findOrFail($this->jobRoleId);

        $jobRole->assessmentCriterias()->detach($criteriaIds);

        $categoryId = SpecificSkill::query()->whereKey($skillId)->value('skill_category_id');

        if ($categoryId) {
            $storedOrder = array_values(array_filter(
                JobRoleCriteriaOrdering::skillOrder($jobRole, (int) $categoryId),
                fn (int $id): bool => $id !== $skillId
            ));

            JobRoleCriteriaOrdering::saveSkillOrder($jobRole, (int) $categoryId, $storedOrder);
        }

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

    public function updateCriteriaMarks(int $criteriaId, string $field, $value): void
    {
        $this->authorizeAccess();

        if (!in_array($field, ['min_marks', 'max_marks', 'pass_marks'], true)) {
            return;
        }

        $jobRole = JobRole::query()->findOrFail($this->jobRoleId);
        $attached = $jobRole->assessmentCriterias()->whereKey($criteriaId)->first();

        if (!$attached) {
            session()->flash('wiring_error', 'Criteria is not attached to this job role.');

            return;
        }

        $marks = [
            'min_marks' => (int) ($attached->pivot->min_marks ?? $attached->min_marks ?? 0),
            'max_marks' => (int) ($attached->pivot->max_marks ?? $attached->max_marks ?? 0),
            'pass_marks' => (int) ($attached->pivot->pass_marks ?? $attached->pass_marks ?? 0),
        ];

        $marks[$field] = max(0, (int) $value);

        if ($marks['min_marks'] > $marks['max_marks'] && $marks['max_marks'] > 0) {
            session()->flash('wiring_error', 'Min marks cannot be greater than max marks.');

            return;
        }

        if ($marks['pass_marks'] > $marks['max_marks'] && $marks['max_marks'] > 0) {
            session()->flash('wiring_error', 'Pass marks cannot be greater than max marks.');

            return;
        }

        $jobRole->assessmentCriterias()->updateExistingPivot($criteriaId, $marks);

        session()->flash('wiring_message', 'Marks saved for this criteria on the job role.');
        $this->dispatch('sgw-pools-redraw');
    }

   public function updateCriteriaDomainMarks(int $criteriaId, string $field, $value): void
    {
        $this->authorizeAccess();

        if (!in_array($field, ['min_marks', 'max_marks', 'pass_marks'], true)) {
            return;
        }

        $jobRole = JobRole::query()->findOrFail($this->jobRoleId);
        $attached = $jobRole->assessmentCriterias()->whereKey($criteriaId)->first();

        if (!$attached) {
            session()->flash('wiring_error', 'Criteria is not attached to this job role.');

            return;
        }

        $marks = [
            'domain_min_marks' => (int) ($attached->pivot->domain_min_marks ?? 0),
            'domain_max_marks' => (int) ($attached->pivot->domain_max_marks ?? 0),
            'domain_pass_marks' => (int) ($attached->pivot->domain_pass_marks ?? 0),
        ];

        $marks['domain_' . $field] = max(0, (int) $value);

        if ($marks['domain_min_marks'] > $marks['domain_max_marks'] && $marks['domain_max_marks'] > 0) {
            session()->flash('wiring_error', 'Domain min marks cannot be greater than domain max marks.');

            return;
        }

        if ($marks['domain_pass_marks'] > $marks['domain_max_marks'] && $marks['domain_max_marks'] > 0) {
            session()->flash('wiring_error', 'Domain pass marks cannot be greater than domain max marks.');

            return;
        }

        $jobRole->assessmentCriterias()->updateExistingPivot($criteriaId, $marks);

        session()->flash('wiring_message', 'Domain Knowledge marks saved for this criteria on the job role.');
        $this->dispatch('sgw-pools-redraw');
    }

    /** @param list<int|string> $orderedIds */
    public function reorderCategories(array $orderedIds): void
    {
        $this->authorizeAccess();

        $orderedIds = array_values(array_unique(array_map('intval', $orderedIds)));
        $current = array_values($this->roleCategoryIds);

        if ($orderedIds === [] || count($orderedIds) !== count($current)) {
            return;
        }

        $this->roleCategoryIds = array_values(array_filter(
            $orderedIds,
            fn (int $id): bool => in_array($id, $current, true)
        ));

        $jobRole = JobRole::query()->findOrFail($this->jobRoleId);
        JobRoleCriteriaOrdering::saveCategoryOrder($jobRole, $this->roleCategoryIds);

        session()->flash('wiring_message', 'Category order updated. Report serial will follow this order.');
        $this->dispatch('sgw-pools-redraw');
    }

    /** @param list<int|string> $orderedIds */
    public function reorderSkills(array $orderedIds, int $categoryId): void
    {
        $this->authorizeAccess();

        if ($categoryId !== $this->expandedCategoryId) {
            return;
        }

        $orderedIds = array_values(array_unique(array_map('intval', $orderedIds)));

        if ($orderedIds === []) {
            return;
        }

        $jobRole = JobRole::query()->findOrFail($this->jobRoleId);
        JobRoleCriteriaOrdering::saveSkillOrder($jobRole, $categoryId, $orderedIds);

        session()->flash('wiring_message', 'Skill order updated. Report serial will follow this order.');
        $this->dispatch('sgw-pools-redraw');
    }

    /** @param list<int|string> $orderedIds */
    public function reorderCriteria(array $orderedIds): void
    {
        $this->authorizeAccess();

        if (!$this->expandedSkillId || $orderedIds === []) {
            return;
        }

        $jobRole = JobRole::query()->findOrFail($this->jobRoleId);
        JobRoleCriteriaOrdering::saveCriteriaOrder(
            $jobRole,
            $this->expandedSkillId,
            array_values(array_unique(array_map('intval', $orderedIds)))
        );

        session()->flash('wiring_message', 'Criteria order updated. Report serial will follow this order.');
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
        $skills = $this->buildSkillsForCategory($jobRole, $roleCategories, $search);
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

        JobRole::query()
            ->whereKey($this->jobRoleId)
            ->update(['wiring_category_order' => $this->roleCategoryIds]);
    }

    private function buildRoleCategories(JobRole $jobRole, string $search): Collection
    {
        $order = array_flip(JobRoleCriteriaOrdering::categoryOrder($jobRole));

        return SkillCategory::query()
            ->whereIn('id', $this->roleCategoryIds)
            ->get()
            ->sortBy(fn (SkillCategory $category) => $order[$category->id] ?? 999)
            ->values()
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

                $alignedSkillIds = $this->alignedSkillIdsForCategory($jobRole, $category->id);

                $domainMarks = $jobRole->domain_marks_by_category[$category->id] ?? [];

                return [
                    'id' => $category->id,
                    'label' => $category->name,
                    'criteria_count' => $criteriaCount,
                    'skill_count' => count($alignedSkillIds),
                    'min_marks' => $domainMarks['min_marks'] ?? 0,
                    'max_marks' => $domainMarks['max_marks'] ?? ($category->domain_full_marks ?? 0),
                    'pass_marks' => $domainMarks['pass_marks'] ?? ($category->domain_pass_marks ?? 0),
                ];
            })
            ->filter()
            ->filter(function (array $category): bool {
                return $category['criteria_count'] > 0
                    || $category['skill_count'] > 0
                    || $this->expandedCategoryId === $category['id'];
            })
            ->values();
    }

    private function buildSkillsForCategory(JobRole $jobRole, Collection $roleCategories, string $search): Collection
    {
        if (!$this->expandedCategoryId) {
            return collect();
        }

        if (!$roleCategories->contains(fn (array $category): bool => $category['id'] === $this->expandedCategoryId)) {
            return collect();
        }

        $alignedSkillIds = $this->alignedSkillIdsForCategory($jobRole, $this->expandedCategoryId);

        if ($alignedSkillIds === []) {
            return collect();
        }

        $skillOrder = JobRoleCriteriaOrdering::skillOrder($jobRole, $this->expandedCategoryId);

        $skills = SpecificSkill::query()
            ->whereIn('id', $alignedSkillIds)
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
                ];
            })
            ->filter()
            ->values();

        if ($skillOrder !== []) {
            $orderMap = array_flip($skillOrder);

            return $skills
                ->sortBy(fn (array $skill) => $orderMap[$skill['id']] ?? 999)
                ->values();
        }

        return $skills->sortBy('label')->values();
    }

    private function buildCriteriaForSkill(JobRole $jobRole, Collection $skills, string $search): Collection
    {
        if (!$this->expandedSkillId) {
            return collect();
        }

        if (!$skills->contains(fn (array $skill): bool => $skill['id'] === $this->expandedSkillId)) {
            return collect();
        }

        $criteria = JobRoleCriteriaOrdering::orderedCriteria($jobRole)
            ->where('specific_skill_id', $this->expandedSkillId)
            ->map(function (AssessmentCriteria $criteria) use ($search) {
                if ($search !== '' && !str_contains(mb_strtolower($criteria->description), $search)) {
                    return null;
                }

                return [
                    'id' => $criteria->id,
                    'label' => $criteria->description,
                    'min_marks' => (int) ($criteria->pivot->min_marks ?? 0),
                    'max_marks' => (int) ($criteria->pivot->max_marks ?? 0),
                    'pass_marks' => (int) ($criteria->pivot->pass_marks ?? 0),
                    'domain_min_marks' => (int) ($criteria->pivot->domain_min_marks ?? 0),
                    'domain_max_marks' => (int) ($criteria->pivot->domain_max_marks ?? 0),
                    'domain_pass_marks' => (int) ($criteria->pivot->domain_pass_marks ?? 0),
                ];
            })
            ->filter()
            ->values();

        return $criteria;
    }

    /** @return list<int> */
    private function alignedSkillIdsForCategory(JobRole $jobRole, int $categoryId): array
    {
        $storedOrder = array_map('intval', JobRoleCriteriaOrdering::skillOrder($jobRole, $categoryId));

        $criteriaSkillIds = AssessmentCriteria::query()
            ->whereHas('jobRoles', fn ($query) => $query->where('job_roles.id', $this->jobRoleId))
            ->whereHas('specificSkill', fn ($query) => $query->where('skill_category_id', $categoryId))
            ->pluck('specific_skill_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->all();

        return array_values(array_unique([...$storedOrder, ...$criteriaSkillIds]));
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
                    ->whereNotIn('id', $this->alignedSkillIdsForCategory($jobRole, $this->pickerCategoryId))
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
                        'meta' => 'Min ' . ($criteria->min_marks ?? 0) . ' · Max ' . ($criteria->max_marks ?? 0) . ' · Pass ' . ($criteria->pass_marks ?? 0),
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
