<?php

namespace App\Filament\Resources\SkillGapAssessments\Pages;

use App\Filament\Resources\SkillGapAssessments\SkillGapAssessmentResource;
use App\Support\SkillGapAuthorization;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\Page;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class EditSkillGapAssessment extends Page
{
    use AuthorizesRequests;
    protected static string $resource = SkillGapAssessmentResource::class;
    protected string $view = 'filament.resources.skill-gap-assessments.pages.edit-skill-gap-assessment';

    public $record;

    public function mount($record): void
    {
        $this->record = \App\Models\SkillGapAssessment::findOrFail($record);
        $user = auth()->user();

        if (!SkillGapAuthorization::canViewAssessment($user, $this->record)) {
            abort(403);
        }

        if (SkillGapAuthorization::canModifyAssessment($user, $this->record)) {
            $this->authorize('update', $this->record);
        } else {
            $this->authorize('view', $this->record);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pdf')
                ->label('Print / PDF')
                ->icon('heroicon-o-printer')
                ->url(fn () => route('skill-gap-assessments.pdf', ['skillGapAssessment' => $this->record->id]))
                ->openUrlInNewTab()
                ->visible(fn () => SkillGapAuthorization::canViewAssessmentPdf(auth()->user(), $this->record)),
            DeleteAction::make()
                ->record($this->record)
                ->visible(fn () => auth()->user()?->can('delete', $this->record) ?? false)
                ->successRedirectUrl(SkillGapAssessmentResource::getUrl('index')),
        ];
    }
}
