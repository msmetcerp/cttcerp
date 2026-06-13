<?php

namespace App\Support;

use App\Models\AssessmentCriteria;
use App\Models\JobRole;
use Illuminate\Support\Collection;

class JobRoleCriteriaOrdering
{
    /**
     * @return list<int>
     */
    public static function categoryOrder(JobRole $jobRole): array
    {
        $stored = array_values(array_map('intval', (array) ($jobRole->wiring_category_order ?? [])));

        if ($stored !== []) {
            return $stored;
        }

        return self::inferCategoryOrder($jobRole);
    }

    /**
     * @return list<int>
     */
    public static function skillOrder(JobRole $jobRole, int $categoryId): array
    {
        $stored = (array) ($jobRole->wiring_skill_orders ?? []);
        $categorySkills = array_values(array_map('intval', (array) ($stored[(string) $categoryId] ?? $stored[$categoryId] ?? [])));

        if ($categorySkills !== []) {
            return $categorySkills;
        }

        return self::inferSkillOrder($jobRole, $categoryId);
    }

    public static function saveCategoryOrder(JobRole $jobRole, array $orderedCategoryIds): void
    {
        $jobRole->wiring_category_order = array_values(array_unique(array_map('intval', $orderedCategoryIds)));
        $jobRole->save();

        self::syncPivotSortOrders($jobRole->fresh());
    }

    public static function saveSkillOrder(JobRole $jobRole, int $categoryId, array $orderedSkillIds): void
    {
        $orders = (array) ($jobRole->wiring_skill_orders ?? []);
        $orders[(string) $categoryId] = array_values(array_unique(array_map('intval', $orderedSkillIds)));
        $jobRole->wiring_skill_orders = $orders;
        $jobRole->save();

        self::syncPivotSortOrders($jobRole->fresh());
    }

    /**
     * @param list<int> $orderedCriteriaIds Criteria IDs for one skill, in desired order.
     */
    public static function saveCriteriaOrder(JobRole $jobRole, int $skillId, array $orderedCriteriaIds): void
    {
        self::syncPivotSortOrders(
            $jobRole->fresh(),
            criteriaOrderOverrides: [$skillId => array_values(array_unique(array_map('intval', $orderedCriteriaIds)))]
        );
    }

    /**
     * @param array<int, list<int>> $criteriaOrderOverrides
     */
    public static function syncPivotSortOrders(JobRole $jobRole, array $criteriaOrderOverrides = []): void
    {
        $jobRole->load([
            'assessmentCriterias' => fn ($query) => $query
                ->with('specificSkill.skillCategory')
                ->orderByPivot('sort_order')
                ->orderBy('assessment_criterias.id'),
        ]);

        $grouped = [];

        foreach ($jobRole->assessmentCriterias as $criteria) {
            $categoryId = (int) ($criteria->specificSkill?->skill_category_id ?? 0);
            $skillId = (int) ($criteria->specific_skill_id ?? 0);
            $grouped[$categoryId][$skillId][] = $criteria;
        }

        if ($grouped === []) {
            return;
        }

        $categoryOrder = self::sortIds(array_keys($grouped), self::categoryOrder($jobRole));
        $sortOrder = 1;

        foreach ($categoryOrder as $categoryId) {
            $skills = $grouped[$categoryId] ?? [];
            $skillOrder = self::sortIds(array_keys($skills), self::skillOrder($jobRole, (int) $categoryId));

            foreach ($skillOrder as $skillId) {
                $criteriaList = collect($skills[$skillId] ?? []);

                if (isset($criteriaOrderOverrides[$skillId])) {
                    $criteriaList = self::sortModelsByIds($criteriaList, $criteriaOrderOverrides[$skillId]);
                } else {
                    $criteriaList = $criteriaList->sortBy(fn (AssessmentCriteria $criteria) => (int) ($criteria->pivot->sort_order ?? 0))->values();
                }

                foreach ($criteriaList as $criteria) {
                    $jobRole->assessmentCriterias()->updateExistingPivot($criteria->id, [
                        'sort_order' => $sortOrder++,
                    ]);
                }
            }
        }
    }

    /**
     * Build grouped criteria for forms and PDF using wiring order.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public static function buildGroupedCriteria(JobRole $jobRole, ?callable $rowMapper = null): array
    {
        $jobRole->load([
            'assessmentCriterias' => fn ($query) => $query
                ->with('specificSkill.skillCategory')
                ->orderByPivot('sort_order')
                ->orderBy('assessment_criterias.id'),
        ]);

        $grouped = [];
        $rowIndex = 0;

        foreach ($jobRole->assessmentCriterias as $criteria) {
            $categoryName = $criteria->specificSkill?->skillCategory?->name ?? 'Uncategorized';

            $row = $rowMapper
                ? $rowMapper($criteria, $rowIndex)
                : [
                    'row_index' => $rowIndex,
                    'criteria_id' => $criteria->id,
                    'specific_skill' => $criteria->specificSkill?->name ?? '',
                    'description' => $criteria->description,
                    'max_marks' => $criteria->pivot->max_marks ?? $criteria->max_marks ?? 5,
                    'pass_marks' => $criteria->pivot->pass_marks ?? $criteria->pass_marks ?? 2,
                    'min_marks' => $criteria->pivot->min_marks ?? $criteria->min_marks ?? 0,
                    'marks_secured' => null,
                ];

            $grouped[$categoryName][] = $row;
            $rowIndex++;
        }

        return $grouped;
    }

    public static function orderedCriteria(JobRole $jobRole): Collection
    {
        return $jobRole->assessmentCriterias()
            ->with('specificSkill.skillCategory')
            ->orderByPivot('sort_order')
            ->orderBy('assessment_criterias.id')
            ->get();
    }

    /**
     * @param list<int|string> $ids
     * @param list<int|string>|null $preferredOrder
     * @return list<int>
     */
    protected static function sortIds(array $ids, ?array $preferredOrder): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));

        if ($preferredOrder === null || $preferredOrder === []) {
            sort($ids);

            return $ids;
        }

        $rank = array_flip(array_values(array_map('intval', $preferredOrder)));

        usort($ids, function (int $a, int $b) use ($rank): int {
            $rankA = $rank[$a] ?? PHP_INT_MAX;
            $rankB = $rank[$b] ?? PHP_INT_MAX;

            if ($rankA === $rankB) {
                return $a <=> $b;
            }

            return $rankA <=> $rankB;
        });

        return $ids;
    }

    /**
     * @param Collection<int, AssessmentCriteria> $models
     * @param list<int> $ids
     * @return Collection<int, AssessmentCriteria>
     */
    protected static function sortModelsByIds(Collection $models, array $ids): Collection
    {
        $rank = array_flip($ids);

        return $models
            ->sortBy(fn (AssessmentCriteria $criteria) => $rank[$criteria->id] ?? PHP_INT_MAX)
            ->values();
    }

    /**
     * @return list<int>
     */
    protected static function inferCategoryOrder(JobRole $jobRole): array
    {
        $jobRole->load([
            'assessmentCriterias' => fn ($query) => $query
                ->with('specificSkill.skillCategory')
                ->orderByPivot('sort_order'),
        ]);

        $categoryRanks = [];

        foreach ($jobRole->assessmentCriterias as $criteria) {
            $categoryId = (int) ($criteria->specificSkill?->skill_category_id ?? 0);

            if ($categoryId === 0) {
                continue;
            }

            $pivotSort = (int) ($criteria->pivot->sort_order ?? PHP_INT_MAX);
            $categoryRanks[$categoryId] = min($categoryRanks[$categoryId] ?? PHP_INT_MAX, $pivotSort);
        }

        if ($categoryRanks === []) {
            return [];
        }

        asort($categoryRanks);

        return array_map('intval', array_keys($categoryRanks));
    }

    /**
     * @return list<int>
     */
    protected static function inferSkillOrder(JobRole $jobRole, int $categoryId): array
    {
        $jobRole->load([
            'assessmentCriterias' => fn ($query) => $query
                ->with('specificSkill')
                ->orderByPivot('sort_order'),
        ]);

        $skillRanks = [];

        foreach ($jobRole->assessmentCriterias as $criteria) {
            if ((int) ($criteria->specificSkill?->skill_category_id ?? 0) !== $categoryId) {
                continue;
            }

            $skillId = (int) ($criteria->specific_skill_id ?? 0);

            if ($skillId === 0) {
                continue;
            }

            $pivotSort = (int) ($criteria->pivot->sort_order ?? PHP_INT_MAX);
            $skillRanks[$skillId] = min($skillRanks[$skillId] ?? PHP_INT_MAX, $pivotSort);
        }

        if ($skillRanks === []) {
            return [];
        }

        asort($skillRanks);

        return array_map('intval', array_keys($skillRanks));
    }
}
