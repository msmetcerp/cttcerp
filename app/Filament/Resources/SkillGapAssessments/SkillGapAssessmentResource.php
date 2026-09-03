<?php

namespace App\Filament\Resources\SkillGapAssessments;

use App\Support\SkillGapAuthorization;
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
use Illuminate\Database\Eloquent\Builder;

class SkillGapAssessmentResource extends Resource
{
    protected static ?string $model = SkillGapAssessment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function getNavigationGroup(): ?string
    {
        return 'Skill Gap Analysis';
    }

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        if (SkillGapAuthorization::isSuperAdmin($user)) {
            return true;
        }

        return SkillGapAuthorization::canCreateAssessment($user)
            || SkillGapAssessment::query()
                ->where('assessor_id', $user?->id)
                ->exists();
    }

    public static function getNavigationLabel(): string
    {
        return SkillGapAuthorization::isSuperAdmin(auth()->user())
            ? 'Skill Gap Assessments'
            : 'My Assessments';
    }

    public static function getNavigationSort(): ?int
    {
        return 2;
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return SkillGapAuthorization::isSuperAdmin($user)
            || SkillGapAuthorization::canAssess($user)
            || SkillGapAuthorization::hasAssignedAssessments($user);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with(['vendorEmployee.vendor', 'vendorEmployee.jobRole', 'assessor']);

        $user = auth()->user();

        if (SkillGapAuthorization::isSuperAdmin($user)) {
            return $query;
        }

        if (
            SkillGapAuthorization::canAssess($user)
            || SkillGapAuthorization::hasAssignedAssessments($user)
        ) {
            return $query->where(function (Builder $q) use ($user) {
                $q->where('assessor_id', $user->id)
                    ->orWhereHas('vendorSkillGapAssignment', function (Builder $aq) use ($user) {
                        $aq->where('assessor_id', $user->id);
                    });
            });
        }

        return $query->whereRaw('0 = 1');
    }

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
