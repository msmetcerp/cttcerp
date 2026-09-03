<?php

namespace App\Filament\Resources\SkillGapAssessments\Pages;

use App\Filament\Resources\SkillGapAssessments\SkillGapAssessmentResource;
use App\Models\SkillGapAssessment;
use App\Models\VendorSkillGapAssignment;
use App\Support\SkillGapAuthorization;
use Filament\Resources\Pages\Page;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;

class CreateSkillGapAssessment extends Page
{
    use AuthorizesRequests;

    protected static string $resource = SkillGapAssessmentResource::class;

    protected string $view = 'filament.resources.skill-gap-assessments.pages.create-skill-gap-assessment';

    public ?int $assignmentId = null;

    /** @var array<int, array{id:int, assessor_name:string, status:string, assessment_date:?string, updated_at:?string}> */
    public array $existingAssessments = [];

    public bool $forceNew = false;

    public ?string $employeeName = null;

    public function mount(): void
    {
        $this->authorize('create', SkillGapAssessment::class);
        $this->assignmentId = request()->integer('assignment') ?: null;
        $this->forceNew = request()->boolean('force');

        if (!$this->assignmentId) {
            return;
        }

        $assignment = VendorSkillGapAssignment::query()
            ->with('vendorEmployee')
            ->findOrFail($this->assignmentId);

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
            $this->redirect(
                SkillGapAssessmentResource::getUrl('edit', ['record' => $assignment->skill_gap_assessment_id])
            );

            return;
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

            $this->redirect(
                SkillGapAssessmentResource::getUrl('edit', ['record' => $existingAssessment->id])
            );

            return;
        }

        $this->employeeName = $assignment->vendorEmployee?->name;

        if ($this->forceNew) {
            return;
        }

        $this->existingAssessments = $this->findExistingAssessments($assignment);
    }

    /**
     * @return array<int, array{id:int, assessor_name:string, status:string, assessment_date:?string, updated_at:?string}>
     */
    protected function findExistingAssessments(VendorSkillGapAssignment $assignment): array
    {
        /** @var Collection<int, SkillGapAssessment> $assessments */
        $assessments = SkillGapAssessment::startedByOtherAssessors(
            (int) $assignment->vendor_employee_id,
            (int) $assignment->assessor_id,
        );

        return $assessments
            ->map(fn (SkillGapAssessment $assessment): array => [
                'id' => (int) $assessment->id,
                'assessor_name' => $assessment->assessor?->name ?? 'Unknown assessor',
                'status' => $assessment->isSubmitted() ? 'Submitted' : 'Draft',
                'assessment_date' => $assessment->assessment_date?->format('d-m-Y'),
                'updated_at' => $assessment->updated_at?->format('d-m-Y H:i'),
            ])
            ->values()
            ->all();
    }

    public function getHasExistingAssessmentsProperty(): bool
    {
        return count($this->existingAssessments) > 0 && !$this->forceNew;
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
