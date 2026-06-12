<?php

namespace App\Filament\Resources\SkillKnowledgeBanks;

use App\Filament\Resources\Concerns\SkillGapSetupResource;
use App\Filament\Resources\SkillKnowledgeBanks\Pages\CreateSkillKnowledgeBank;
use App\Filament\Resources\SkillKnowledgeBanks\Pages\EditSkillKnowledgeBank;
use App\Filament\Resources\SkillKnowledgeBanks\Pages\ListSkillKnowledgeBanks;
use App\Filament\Resources\SkillKnowledgeBanks\Pages\ViewSkillKnowledgeBank;
use App\Filament\Resources\SkillKnowledgeBanks\Schemas\SkillKnowledgeBankForm;
use App\Filament\Resources\SkillKnowledgeBanks\Tables\SkillKnowledgeBanksTable;
use App\Models\SkillKnowledgeBank;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class SkillKnowledgeBankResource extends Resource
{
    use SkillGapSetupResource;

    protected static ?string $model = SkillKnowledgeBank::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $navigationLabel = 'Skill Knowledge Bank';

    protected static ?string $modelLabel = 'Knowledge Bank Entry';

    protected static ?string $pluralModelLabel = 'Knowledge Bank Entries';

    protected static ?int $navigationSort = 15;

    public static function form(Schema $schema): Schema
    {
        return SkillKnowledgeBankForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SkillKnowledgeBanksTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSkillKnowledgeBanks::route('/'),
            'create' => CreateSkillKnowledgeBank::route('/create'),
            'view' => ViewSkillKnowledgeBank::route('/{record}'),
            'edit' => EditSkillKnowledgeBank::route('/{record}/edit'),
        ];
    }
}
