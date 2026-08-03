<?php

namespace App\Console\Commands;

use App\Models\AssessmentCriteria;
use App\Models\SpecificSkill;
use App\Support\SkillGapSkillDedupe;
use Illuminate\Console\Command;

class DedupeSkillGapSkills extends Command
{
    protected $signature = 'skill-gap:dedupe-skills
        {--apply : Actually merge duplicates. Without this flag the command only reports (dry-run).}';

    protected $description = 'Safely merge duplicate skill categories and specific skills without changing assessment marks or criteria IDs.';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');

        $this->info('Mode: ' . ($apply ? 'APPLY (writes changes)' : 'DRY-RUN (no changes)'));
        $this->newLine();

        $before = SkillGapSkillDedupe::assessmentSnapshot();
        $this->table(
            ['Metric', 'Count'],
            [
                ['Assessments', $before['assessments']],
                ['Submitted assessments', $before['submitted']],
                ['Assessment criteria rows', $before['criteria_rows']],
                ['Marks sum (must stay same)', $before['marks_sum']],
            ]
        );
        $this->newLine();

        $categoryGroups = SkillGapSkillDedupe::duplicateCategoryGroups();
        $skillGroups = SkillGapSkillDedupe::duplicateSkillGroups();

        $this->warn('Duplicate skill categories: ' . $categoryGroups->count());
        foreach ($categoryGroups as $group) {
            $ids = SkillGapSkillDedupe::idsFromList($group->ids);
            $keeper = SkillGapSkillDedupe::pickCategoryKeeper($ids);
            $this->line("  Category \"{$group->name}\" x{$group->c} → keep #{$keeper}, merge [" . implode(',', array_diff($ids, [$keeper])) . ']');
        }
        $this->newLine();

        $this->warn('Duplicate specific skills (same name + category name): ' . $skillGroups->count());
        foreach ($skillGroups as $group) {
            $ids = SkillGapSkillDedupe::idsFromList($group->ids);
            $keeper = SkillGapSkillDedupe::pickSkillKeeper($ids);
            $losers = array_values(array_diff($ids, [$keeper]));
            $ac = AssessmentCriteria::query()->whereIn('specific_skill_id', $losers)->count();
            $this->line("  [{$group->category_name}] \"{$group->skill_name}\" x{$group->c} → keep #{$keeper}, merge [" . implode(',', $losers) . "] (repoint {$ac} criteria)");
        }
        $this->newLine();

        if ($categoryGroups->isEmpty() && $skillGroups->isEmpty()) {
            $this->info('No duplicates found. Nothing to do.');

            return self::SUCCESS;
        }

        if (! $apply) {
            $preview = SkillGapSkillDedupe::apply(dryRun: true);
            $this->info('Dry-run summary:');
            $this->line("  Category groups to merge: {$preview['categories_merged']}");
            $this->line("  Skill groups to merge: {$preview['skills_merged']}");
            $this->line("  Assessment criteria rows that would be re-pointed (IDs unchanged): {$preview['criterias_repointed']}");
            $this->newLine();
            $this->comment('Assessment marks / assessment_criteria_id values are NOT changed.');
            $this->comment('Review above, then run: php artisan skill-gap:dedupe-skills --apply');

            return self::SUCCESS;
        }

        if (! $this->confirm('Apply safe merge now? Assessment marks will not be changed.', true)) {
            $this->warn('Aborted. No changes written.');

            return self::SUCCESS;
        }

        $stats = SkillGapSkillDedupe::apply(dryRun: false);

        $this->newLine();
        $this->info('Apply complete.');
        $this->table(
            ['Metric', 'Value'],
            [
                ['Category groups merged', $stats['categories_merged']],
                ['Category losers removed', $stats['category_losers_removed']],
                ['Skill groups merged', $stats['skills_merged']],
                ['Skill losers removed', $stats['skill_losers_removed']],
                ['Criteria re-pointed to keeper skill', $stats['criterias_repointed']],
                ['Job roles rewired', $stats['roles_rewired']],
            ]
        );

        $this->newLine();
        $this->info('Assessment data integrity check:');
        $this->table(
            ['Metric', 'Before', 'After', 'Status'],
            [
                ['Assessments', $stats['before']['assessments'], $stats['after']['assessments'], $stats['before']['assessments'] === $stats['after']['assessments'] ? 'OK' : 'CHANGED'],
                ['Submitted', $stats['before']['submitted'], $stats['after']['submitted'], $stats['before']['submitted'] === $stats['after']['submitted'] ? 'OK' : 'CHANGED'],
                ['Criteria rows', $stats['before']['criteria_rows'], $stats['after']['criteria_rows'], $stats['before']['criteria_rows'] === $stats['after']['criteria_rows'] ? 'OK' : 'CHANGED'],
                ['Marks sum', $stats['before']['marks_sum'], $stats['after']['marks_sum'], (string) $stats['before']['marks_sum'] === (string) $stats['after']['marks_sum'] ? 'OK' : 'CHANGED'],
            ]
        );

        $remainingCategories = SkillGapSkillDedupe::duplicateCategoryGroups()->count();
        $remainingSkills = SkillGapSkillDedupe::duplicateSkillGroups()->count();
        $remainingSkillsStrict = SpecificSkill::query()
            ->selectRaw('name, skill_category_id, COUNT(*) as c')
            ->groupBy('name', 'skill_category_id')
            ->havingRaw('COUNT(*) > 1')
            ->count();

        if ($remainingCategories === 0 && $remainingSkills === 0) {
            $this->info('Verification: no duplicate category/skill groups remain.');
        } else {
            $this->warn("Verification: categories left={$remainingCategories}, logical skills left={$remainingSkills}, strict skills left={$remainingSkillsStrict}");
        }

        if (
            $stats['before']['assessments'] !== $stats['after']['assessments']
            || $stats['before']['criteria_rows'] !== $stats['after']['criteria_rows']
            || (string) $stats['before']['marks_sum'] !== (string) $stats['after']['marks_sum']
        ) {
            $this->error('Integrity check failed. Restore from backup immediately.');

            return self::FAILURE;
        }

        $this->info('Integrity check passed. Assessment data unchanged.');

        return self::SUCCESS;
    }
}
