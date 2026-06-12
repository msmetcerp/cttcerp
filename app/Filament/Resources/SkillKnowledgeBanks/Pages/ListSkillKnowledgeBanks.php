<?php

namespace App\Filament\Resources\SkillKnowledgeBanks\Pages;

use App\Filament\Resources\SkillKnowledgeBanks\SkillKnowledgeBankResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSkillKnowledgeBanks extends ListRecords
{
    protected static string $resource = SkillKnowledgeBankResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
