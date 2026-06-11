<?php

namespace App\Filament\Resources\SkillGapAssessments\Pages;

use App\Filament\Resources\SkillGapAssessments\SkillGapAssessmentResource;
use Filament\Resources\Pages\Page;

class CreateSkillGapAssessment extends Page
{
    protected static string $resource = SkillGapAssessmentResource::class;

    protected string $view = 'filament.resources.skill-gap-assessments.pages.create-skill-gap-assessment';

    protected function getHeaderActions(): array
    {
        return [];
    }
}
