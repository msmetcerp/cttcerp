<?php

namespace App\Filament\Resources\SpecificSkills;

use App\Filament\Resources\Concerns\SkillGapSetupResource;
use App\Filament\Resources\SpecificSkills\Pages\CreateSpecificSkill;
use App\Filament\Resources\SpecificSkills\Pages\EditSpecificSkill;
use App\Filament\Resources\SpecificSkills\Pages\ListSpecificSkills;
use App\Filament\Resources\SpecificSkills\Schemas\SpecificSkillForm;
use App\Filament\Resources\SpecificSkills\Tables\SpecificSkillsTable;
use App\Models\SpecificSkill;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class SpecificSkillResource extends Resource
{
    use SkillGapSetupResource;

    protected static ?string $model = SpecificSkill::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return SpecificSkillForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SpecificSkillsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSpecificSkills::route('/'),
            'create' => CreateSpecificSkill::route('/create'),
            'edit' => EditSpecificSkill::route('/{record}/edit'),
        ];
    }
}
