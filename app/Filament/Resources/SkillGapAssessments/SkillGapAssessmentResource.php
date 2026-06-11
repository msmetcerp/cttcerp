<?php

namespace App\Filament\Resources\SkillGapAssessments;

use App\Filament\Resources\SkillGapAssessments\Pages\CreateSkillGapAssessment;
use App\Filament\Resources\SkillGapAssessments\Pages\EditSkillGapAssessment;
use App\Filament\Resources\SkillGapAssessments\Pages\ListSkillGapAssessments;
use App\Filament\Resources\SkillGapAssessments\Schemas\SkillGapAssessmentForm;
use App\Filament\Resources\SkillGapAssessments\Tables\SkillGapAssessmentsTable;
use App\Models\SkillGapAssessment;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class SkillGapAssessmentResource extends Resource
{
    protected static ?string $model = SkillGapAssessment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return SkillGapAssessmentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SkillGapAssessmentsTable::configure($table);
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
            'index' => ListSkillGapAssessments::route('/'),
            'create' => CreateSkillGapAssessment::route('/create'),
            'edit' => EditSkillGapAssessment::route('/{record}/edit'),
        ];
    }
}
