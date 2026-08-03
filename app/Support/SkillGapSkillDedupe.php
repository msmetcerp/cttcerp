<?php

namespace App\Support;

use App\Models\AssessmentCriteria;
use App\Models\JobRole;
use App\Models\SkillCategory;
use App\Models\SpecificSkill;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SkillGapSkillDedupe
{
    /**
     * Snapshot of assessment data that must remain unchanged.
     *
     * @return array{assessments:int,criteria_rows:int,marks_sum:string,submitted:int}
     */
    public static function assessmentSnapshot(): array
    {
        return [
            'assessments' => (int) DB::table('skill_gap_assessments')->count(),
            'submitted' => (int) DB::table('skill_gap_assessments')->where('status', 'submitted')->count(),
            'criteria_rows' => (int) DB::table('skill_gap_assessment_criterias')->count(),
            'marks_sum' => (string) DB::table('skill_gap_assessment_criterias')
                ->selectRaw('COALESCE(SUM(CAST(marks_secured AS DECIMAL(12,4))), 0) as total')
                ->value('total'),
        ];
    }

    /**
     * @return Collection<int, object{name:string,c:int,ids:string}>
     */
    public static function duplicateCategoryGroups(): Collection
    {
        return SkillCategory::query()
            ->orderBy('id')
            ->get(['id', 'name'])
            ->groupBy(fn (SkillCategory $category) => mb_strtolower(trim((string) $category->name)))
            ->filter(fn (Collection $group) => $group->count() > 1)
            ->map(function (Collection $group) {
                return (object) [
                    'name' => trim((string) $group->first()->name),
                    'c' => $group->count(),
                    'ids' => $group->pluck('id')->implode(','),
                ];
            })
            ->sortByDesc('c')
            ->values();
    }

    /**
     * Logical skill duplicates: same skill name + same category name.
     *
     * @return Collection<int, object>
     */
    public static function duplicateSkillGroups(): Collection
    {
        return SpecificSkill::query()
            ->with('skillCategory:id,name')
            ->orderBy('id')
            ->get(['id', 'name', 'skill_category_id'])
            ->groupBy(function (SpecificSkill $skill) {
                $skillName = mb_strtolower(trim((string) $skill->name));
                $categoryName = mb_strtolower(trim((string) ($skill->skillCategory?->name ?? '')));

                return $skillName . '|' . $categoryName;
            })
            ->filter(fn (Collection $group) => $group->count() > 1)
            ->map(function (Collection $group) {
                $first = $group->first();

                return (object) [
                    'skill_name' => trim((string) $first->name),
                    'category_name' => trim((string) ($first->skillCategory?->name ?? '')),
                    'c' => $group->count(),
                    'ids' => $group->pluck('id')->implode(','),
                    'category_ids' => $group->pluck('skill_category_id')->unique()->sort()->implode(','),
                ];
            })
            ->sortByDesc('c')
            ->values();
    }

    /**
     * @return array{
     *   categories_merged:int,
     *   category_losers_removed:int,
     *   skills_merged:int,
     *   skill_losers_removed:int,
     *   criterias_repointed:int,
     *   roles_rewired:int,
     *   before:array,
     *   after:array
     * }
     */
    public static function apply(bool $dryRun = true): array
    {
        $before = self::assessmentSnapshot();
        $stats = [
            'categories_merged' => 0,
            'category_losers_removed' => 0,
            'skills_merged' => 0,
            'skill_losers_removed' => 0,
            'criterias_repointed' => 0,
            'roles_rewired' => 0,
            'before' => $before,
            'after' => $before,
            'dry_run' => $dryRun,
        ];

        $runner = function () use (&$stats, $dryRun) {
            // Phase A: merge duplicate categories first.
            foreach (self::duplicateCategoryGroups() as $group) {
                $ids = self::idsFromList($group->ids);
                if (count($ids) < 2) {
                    continue;
                }

                $keeperId = self::pickCategoryKeeper($ids);
                $loserIds = array_values(array_filter($ids, fn (int $id) => $id !== $keeperId));

                $stats['categories_merged']++;

                if ($dryRun) {
                    continue;
                }

                SpecificSkill::query()
                    ->whereIn('skill_category_id', $loserIds)
                    ->update(['skill_category_id' => $keeperId]);

                $stats['roles_rewired'] += self::remapCategoryWiring($keeperId, $loserIds);

                foreach ($loserIds as $loserId) {
                    $remainingSkills = SpecificSkill::query()->where('skill_category_id', $loserId)->count();
                    if ($remainingSkills === 0) {
                        SkillCategory::query()->whereKey($loserId)->delete();
                        $stats['category_losers_removed']++;
                    }
                }
            }

            // Phase B: merge duplicate specific skills (same name + category name).
            foreach (self::duplicateSkillGroups() as $group) {
                $ids = self::idsFromList($group->ids);
                if (count($ids) < 2) {
                    continue;
                }

                $keeperId = self::pickSkillKeeper($ids);
                $loserIds = array_values(array_filter($ids, fn (int $id) => $id !== $keeperId));

                $stats['skills_merged']++;

                if ($dryRun) {
                    $stats['criterias_repointed'] += AssessmentCriteria::query()
                        ->whereIn('specific_skill_id', $loserIds)
                        ->count();

                    continue;
                }

                $repointed = AssessmentCriteria::query()
                    ->whereIn('specific_skill_id', $loserIds)
                    ->update(['specific_skill_id' => $keeperId]);

                $stats['criterias_repointed'] += $repointed;
                $stats['roles_rewired'] += self::remapSkillWiring($keeperId, $loserIds);

                foreach ($loserIds as $loserId) {
                    $remaining = AssessmentCriteria::query()->where('specific_skill_id', $loserId)->count();
                    if ($remaining === 0) {
                        SpecificSkill::query()->whereKey($loserId)->delete();
                        $stats['skill_losers_removed']++;
                    }
                }
            }
        };

        if ($dryRun) {
            $runner();
        } else {
            DB::transaction(function () use ($runner) {
                $runner();
            });
        }

        $stats['after'] = self::assessmentSnapshot();

        return $stats;
    }

    /**
     * @param  list<int>  $ids
     */
    public static function pickCategoryKeeper(array $ids): int
    {
        $counts = SpecificSkill::query()
            ->selectRaw('skill_category_id, COUNT(*) as c')
            ->whereIn('skill_category_id', $ids)
            ->groupBy('skill_category_id')
            ->pluck('c', 'skill_category_id');

        return collect($ids)
            ->sortBy([
                fn (int $id) => -((int) ($counts[$id] ?? 0)),
                fn (int $id) => $id,
            ])
            ->first();
    }

    /**
     * @param  list<int>  $ids
     */
    public static function pickSkillKeeper(array $ids): int
    {
        $counts = AssessmentCriteria::query()
            ->selectRaw('specific_skill_id, COUNT(*) as c')
            ->whereIn('specific_skill_id', $ids)
            ->groupBy('specific_skill_id')
            ->pluck('c', 'specific_skill_id');

        $sgaTouches = DB::table('skill_gap_assessment_criterias as sga')
            ->join('assessment_criterias as ac', 'ac.id', '=', 'sga.assessment_criteria_id')
            ->whereIn('ac.specific_skill_id', $ids)
            ->selectRaw('ac.specific_skill_id, COUNT(*) as c')
            ->groupBy('ac.specific_skill_id')
            ->pluck('c', 'specific_skill_id');

        return collect($ids)
            ->sortBy([
                fn (int $id) => -((int) ($sgaTouches[$id] ?? 0)),
                fn (int $id) => -((int) ($counts[$id] ?? 0)),
                fn (int $id) => $id,
            ])
            ->first();
    }

    /**
     * @param  list<int>  $loserIds
     */
    protected static function remapCategoryWiring(int $keeperId, array $loserIds): int
    {
        $changed = 0;

        JobRole::query()
            ->orderBy('id')
            ->chunkById(100, function ($roles) use ($keeperId, $loserIds, &$changed) {
                foreach ($roles as $role) {
                    $dirty = false;

                    $categoryOrder = is_array($role->wiring_category_order) ? $role->wiring_category_order : [];
                    $newCategoryOrder = [];
                    foreach ($categoryOrder as $categoryId) {
                        $mapped = in_array((int) $categoryId, $loserIds, true) ? $keeperId : (int) $categoryId;
                        if (! in_array($mapped, $newCategoryOrder, true)) {
                            $newCategoryOrder[] = $mapped;
                        }
                        if ($mapped !== (int) $categoryId) {
                            $dirty = true;
                        }
                    }

                    $skillOrders = is_array($role->wiring_skill_orders) ? $role->wiring_skill_orders : [];
                    $newSkillOrders = [];
                    foreach ($skillOrders as $categoryId => $skillIds) {
                        $mappedCategory = in_array((int) $categoryId, $loserIds, true) ? $keeperId : (int) $categoryId;
                        $skills = array_map('intval', is_array($skillIds) ? $skillIds : []);
                        if (! isset($newSkillOrders[$mappedCategory])) {
                            $newSkillOrders[$mappedCategory] = [];
                        }
                        foreach ($skills as $skillId) {
                            if (! in_array($skillId, $newSkillOrders[$mappedCategory], true)) {
                                $newSkillOrders[$mappedCategory][] = $skillId;
                            }
                        }
                        if ($mappedCategory !== (int) $categoryId) {
                            $dirty = true;
                        }
                    }

                    if ($dirty || $newCategoryOrder !== $categoryOrder || $newSkillOrders !== $skillOrders) {
                        $role->wiring_category_order = array_values($newCategoryOrder);
                        $role->wiring_skill_orders = $newSkillOrders;
                        $role->save();
                        $changed++;
                    }
                }
            });

        return $changed;
    }

    /**
     * @param  list<int>  $loserIds
     */
    protected static function remapSkillWiring(int $keeperId, array $loserIds): int
    {
        $changed = 0;

        JobRole::query()
            ->orderBy('id')
            ->chunkById(100, function ($roles) use ($keeperId, $loserIds, &$changed) {
                foreach ($roles as $role) {
                    $skillOrders = is_array($role->wiring_skill_orders) ? $role->wiring_skill_orders : [];
                    if ($skillOrders === []) {
                        continue;
                    }

                    $dirty = false;
                    $newSkillOrders = [];

                    foreach ($skillOrders as $categoryId => $skillIds) {
                        $skills = array_map('intval', is_array($skillIds) ? $skillIds : []);
                        $mapped = [];
                        foreach ($skills as $skillId) {
                            $next = in_array($skillId, $loserIds, true) ? $keeperId : $skillId;
                            if ($next !== $skillId) {
                                $dirty = true;
                            }
                            if (! in_array($next, $mapped, true)) {
                                $mapped[] = $next;
                            }
                        }
                        $newSkillOrders[(string) $categoryId] = $mapped;
                    }

                    if ($dirty) {
                        $role->wiring_skill_orders = $newSkillOrders;
                        $role->save();
                        $changed++;
                    }
                }
            });

        return $changed;
    }

    /**
     * @return list<int>
     */
    public static function idsFromList(string $ids): array
    {
        return collect(explode(',', $ids))
            ->map(fn ($id) => (int) trim($id))
            ->filter(fn ($id) => $id > 0)
            ->values()
            ->all();
    }
}
