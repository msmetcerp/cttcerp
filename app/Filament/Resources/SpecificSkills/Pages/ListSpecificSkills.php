<?php

namespace App\Filament\Resources\SpecificSkills\Pages;

use App\Filament\Resources\SpecificSkills\SpecificSkillResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSpecificSkills extends ListRecords
{
    protected static string $resource = SpecificSkillResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
