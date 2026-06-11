<?php

namespace App\Filament\Resources\AssessmentCriterias;

use App\Filament\Resources\Concerns\SkillGapSetupResource;
use App\Filament\Resources\AssessmentCriterias\Pages\CreateAssessmentCriteria;
use App\Filament\Resources\AssessmentCriterias\Pages\EditAssessmentCriteria;
use App\Filament\Resources\AssessmentCriterias\Pages\ListAssessmentCriterias;
use App\Filament\Resources\AssessmentCriterias\Schemas\AssessmentCriteriaForm;
use App\Filament\Resources\AssessmentCriterias\Tables\AssessmentCriteriasTable;
use App\Models\AssessmentCriteria;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class AssessmentCriteriaResource extends Resource
{
    use SkillGapSetupResource;

    protected static ?string $model = AssessmentCriteria::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return AssessmentCriteriaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AssessmentCriteriasTable::configure($table);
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
            'index' => ListAssessmentCriterias::route('/'),
            'create' => CreateAssessmentCriteria::route('/create'),
            'edit' => EditAssessmentCriteria::route('/{record}/edit'),
        ];
    }
}
