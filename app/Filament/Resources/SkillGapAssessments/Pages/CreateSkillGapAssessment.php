<?php

namespace App\Filament\Resources\SkillGapAssessments\Pages;

use App\Filament\Resources\SkillGapAssessments\SkillGapAssessmentResource;
use App\Models\SkillGapAssessment;
use App\Models\VendorSkillGapAssignment;
use App\Support\SkillGapAuthorization;
use Filament\Resources\Pages\Page;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class CreateSkillGapAssessment extends Page
{
    use AuthorizesRequests;

    protected static string $resource = SkillGapAssessmentResource::class;

    protected string $view = 'filament.resources.skill-gap-assessments.pages.create-skill-gap-assessment';

    public ?int $assignmentId = null;

    public function mount(): void
    {
        $this->authorize('create', SkillGapAssessment::class);
        $this->assignmentId = request()->integer('assignment') ?: null;

        if (!$this->assignmentId) {
            return;
        }

        $assignment = VendorSkillGapAssignment::query()->findOrFail($this->assignmentId);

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
        }
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
