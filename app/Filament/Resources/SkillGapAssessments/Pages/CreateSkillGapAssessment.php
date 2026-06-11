<?php

namespace App\Filament\Resources\SkillGapAssessments\Pages;

use App\Filament\Resources\SkillGapAssessments\SkillGapAssessmentResource;
use App\Models\SkillGapAssessment;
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
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
