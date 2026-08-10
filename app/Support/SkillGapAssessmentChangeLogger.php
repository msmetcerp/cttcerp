<?php

namespace App\Support;

use App\Models\SkillGapAssessment;
use App\Models\User;

class SkillGapAssessmentChangeLogger
{
    /** @var list<string> */
    public const TRACKED_FIELDS = [
        'assessment_date',
        'strength_observed',
        'area_of_improvement',
        'overall_competency',
        'competency_evaluation',
        'competency_marks',
        'domain_marks_by_category',
        'training_recommended_status',
        'training_needs',
        'second_training_need',
        'participant_remarks',
        'assessor_remarks',
        'status',
    ];

    public static function logAccess(SkillGapAssessment $assessment, ?User $user): void
    {
        if (!$user) {
            return;
        }

        $isOwner = $assessment->assessor_id === null
            || (int) $assessment->assessor_id === (int) $user->id;

        $note = $isOwner
            ? 'Opened assessment'
            : (SkillGapAuthorization::isSuperAdmin($user)
                ? 'Admin opened assessment (read-only or edit access)'
                : 'Viewed assessment (read-only — assessed by another user)');

        self::append($assessment, [
            'action' => 'accessed',
            'note' => $note,
        ], $user);
    }

    public static function logCreated(SkillGapAssessment $assessment, ?User $user): void
    {
        if (!$user) {
            return;
        }

        self::append($assessment, [
            'action' => 'created',
            'note' => 'Assessment created',
        ], $user, persist: false);

        $assessment->changes_log = self::entries($assessment);
        $assessment->saveQuietly();
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public static function logSave(
        SkillGapAssessment $assessment,
        ?User $user,
        array $before,
        array $after,
        bool $submit,
    ): void {
        if (!$user) {
            return;
        }

        $changes = self::diffFields($before, $after);
        $isAdminEditingOthers = SkillGapAuthorization::isSuperAdmin($user)
            && $assessment->assessor_id !== null
            && (int) $assessment->assessor_id !== (int) $user->id;

        $action = $submit ? 'submitted' : 'draft_saved';
        $note = match (true) {
            $submit && $isAdminEditingOthers => 'Admin submitted assessment on behalf of assessor',
            $submit => 'Assessment submitted',
            $isAdminEditingOthers => 'Admin modified assessment — original assessor unchanged',
            default => 'Draft saved',
        };

        $entry = [
            'action' => $action,
            'note' => $note,
        ];

        if ($changes !== []) {
            $entry['changes'] = $changes;
        }

        if ($isAdminEditingOthers) {
            $entry['admin_override'] = true;
            $entry['original_assessor_id'] = $assessment->assessor_id;
            $entry['original_assessor_name'] = $assessment->assessor?->name;
        }

        self::append($assessment, $entry, $user);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function entries(SkillGapAssessment $assessment): array
    {
        $log = $assessment->changes_log;

        return is_array($log) ? $log : [];
    }

    /**
     * @param  array<string, mixed>  $entry
     */
    protected static function append(
        SkillGapAssessment $assessment,
        array $entry,
        User $user,
        bool $persist = true,
    ): void {
        $entry['at'] = now()->toIso8601String();
        $entry['user_id'] = $user->id;
        $entry['user_name'] = $user->name;

        $log = self::entries($assessment);
        $log[] = $entry;

        $assessment->changes_log = $log;

        if ($persist) {
            $assessment->saveQuietly();
        }
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array<string, array{from: mixed, to: mixed}>
     */
    public static function diffFields(array $before, array $after): array
    {
        $changes = [];

        foreach (self::TRACKED_FIELDS as $field) {
            $from = $before[$field] ?? null;
            $to = $after[$field] ?? null;

            if (self::normalizeValue($from) !== self::normalizeValue($to)) {
                $changes[$field] = [
                    'from' => $from,
                    'to' => $to,
                ];
            }
        }

        return $changes;
    }

    protected static function normalizeValue(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        return (string) $value;
    }

    public static function fieldLabel(string $field): string
    {
        return match ($field) {
            'assessment_date' => 'Assessment date',
            'strength_observed' => 'Strength observed',
            'area_of_improvement' => 'Area of improvement',
            'overall_competency' => 'Overall competency',
            'competency_evaluation' => 'Competency evaluation',
            'competency_marks' => 'Competency marks',
            'domain_marks_by_category' => 'Domain marks by category',
            'training_recommended_status' => 'Training recommended',
            'training_needs' => 'Training needs (1)',
            'second_training_need' => 'Training needs (2)',
            'participant_remarks' => 'Participant remarks',
            'assessor_remarks' => 'Assessor remarks',
            'status' => 'Status',
            default => str($field)->headline()->toString(),
        };
    }

    public static function actionLabel(string $action): string
    {
        return match ($action) {
            'accessed' => 'Accessed',
            'created' => 'Created',
            'draft_saved' => 'Draft saved',
            'submitted' => 'Submitted',
            default => str($action)->headline()->toString(),
        };
    }
}
