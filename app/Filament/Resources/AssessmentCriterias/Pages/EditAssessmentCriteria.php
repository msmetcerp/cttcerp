<?php

namespace App\Filament\Resources\AssessmentCriterias\Pages;

use App\Filament\Resources\AssessmentCriterias\AssessmentCriteriaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAssessmentCriteria extends EditRecord
{
    protected static string $resource = AssessmentCriteriaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
