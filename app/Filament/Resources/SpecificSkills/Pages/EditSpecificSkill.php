<?php

namespace App\Filament\Resources\SpecificSkills\Pages;

use App\Filament\Resources\SpecificSkills\SpecificSkillResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSpecificSkill extends EditRecord
{
    protected static string $resource = SpecificSkillResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
