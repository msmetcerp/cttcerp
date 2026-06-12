<?php

namespace App\Filament\Resources\SkillKnowledgeBanks\Pages;

use App\Filament\Resources\SkillKnowledgeBanks\SkillKnowledgeBankResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSkillKnowledgeBank extends EditRecord
{
    protected static string $resource = SkillKnowledgeBankResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
