<?php

namespace App\Filament\Resources\SkillGapAssessments\Pages;

use App\Filament\Pages\MyAssessmentQueue;
use App\Filament\Resources\SkillGapAssessments\SkillGapAssessmentResource;
use App\Models\SkillGapAssessment;
use App\Support\SkillGapAuthorization;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListSkillGapAssessments extends ListRecords
{
    protected static string $resource = SkillGapAssessmentResource::class;

    protected function getTableQuery(): ?Builder
    {
        return parent::getTableQuery()?->where('status', SkillGapAssessment::STATUS_SUBMITTED);
    }

    public function mount(): void
    {
        parent::mount();

        if (
            !SkillGapAuthorization::isSuperAdmin(auth()->user())
            && SkillGapAuthorization::hasAssignedAssessments(auth()->user())
        ) {
            $this->redirect(MyAssessmentQueue::getUrl());

            return;
        }
    }

    public function getTitle(): string
    {
        return SkillGapAuthorization::isSuperAdmin(auth()->user())
            ? 'Skill Gap Assessments'
            : 'My Assessments';
    }

    public function getSubheading(): ?string
    {
        if (SkillGapAuthorization::isSuperAdmin(auth()->user())) {
            return 'All final submissions from every assessor. Drafts remain in each assessor\'s queue until submitted.';
        }

        return 'Assessments you have finally submitted. Click a row to view the full record.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('openQueue')
                ->label('Go to My Students')
                ->icon('heroicon-o-user-group')
                ->url(MyAssessmentQueue::getUrl())
                ->visible(fn () => !SkillGapAuthorization::isSuperAdmin(auth()->user())
                    && SkillGapAuthorization::hasAssignedAssessments(auth()->user())),
            CreateAction::make()
                ->visible(fn () => SkillGapAuthorization::isSuperAdmin(auth()->user())),
        ];
    }
}
