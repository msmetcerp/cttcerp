<?php

namespace App\Filament\Resources\SkillGapAssessments\Pages;

use App\Filament\Pages\MyAssessmentQueue;
use App\Filament\Resources\SkillGapAssessments\SkillGapAssessmentResource;
use App\Models\SkillGapAssessment;
use App\Support\SkillGapAuthorization;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListSkillGapAssessments extends ListRecords
{
    protected static string $resource = SkillGapAssessmentResource::class;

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
            return 'Use tabs to switch between submitted assessments and assessor drafts.';
        }

        return 'Use tabs to switch between your submitted assessments and your drafts.';
    }

    public function getTabs(): array
    {
        $baseQuery = SkillGapAssessmentResource::getEloquentQuery();

        return [
            'submitted' => Tab::make('Submitted')
                ->icon('heroicon-o-check-badge')
                ->modifyQueryUsing(
                    fn (Builder $query): Builder => $query->where('status', SkillGapAssessment::STATUS_SUBMITTED)
                )
                ->badge((clone $baseQuery)->where('status', SkillGapAssessment::STATUS_SUBMITTED)->count())
                ->badgeColor('success'),
            'draft' => Tab::make('Draft')
                ->icon('heroicon-o-document-text')
                ->modifyQueryUsing(
                    fn (Builder $query): Builder => $query->where('status', SkillGapAssessment::STATUS_DRAFT)
                )
                ->badge((clone $baseQuery)->where('status', SkillGapAssessment::STATUS_DRAFT)->count())
                ->badgeColor('warning'),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('openQueue')
                ->label('Go to My Vendor Employees')
                ->icon('heroicon-o-user-group')
                ->url(MyAssessmentQueue::getUrl())
                ->visible(fn () => !SkillGapAuthorization::isSuperAdmin(auth()->user())
                    && SkillGapAuthorization::hasAssignedAssessments(auth()->user())),
            CreateAction::make()
                ->visible(fn () => SkillGapAuthorization::isSuperAdmin(auth()->user())),
        ];
    }
}
