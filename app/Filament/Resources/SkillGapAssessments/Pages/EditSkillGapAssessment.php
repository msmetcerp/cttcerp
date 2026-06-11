<?php

namespace App\Filament\Resources\SkillGapAssessments\Pages;

use App\Filament\Resources\SkillGapAssessments\SkillGapAssessmentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\Page;

class EditSkillGapAssessment extends Page
{
    protected static string $resource = SkillGapAssessmentResource::class;
    protected string $view = 'filament.resources.skill-gap-assessments.pages.edit-skill-gap-assessment';

    public $record;

    public function mount($record): void
    {
        $this->record = \App\Models\SkillGapAssessment::findOrFail($record);
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->record($this->record)
                ->successRedirectUrl(SkillGapAssessmentResource::getUrl('index')),
        ];
    }
}
