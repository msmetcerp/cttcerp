<?php

namespace App\Filament\Resources\SkillKnowledgeBanks\Pages;

use App\Filament\Resources\SkillKnowledgeBanks\SkillKnowledgeBankResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewSkillKnowledgeBank extends ViewRecord
{
    protected static string $resource = SkillKnowledgeBankResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            DeleteAction::make(),
        ];
    }
}
