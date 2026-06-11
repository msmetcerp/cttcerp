<?php

namespace App\Filament\Resources\AssessmentCriterias\Pages;

use App\Filament\Resources\AssessmentCriterias\AssessmentCriteriaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAssessmentCriterias extends ListRecords
{
    protected static string $resource = AssessmentCriteriaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
