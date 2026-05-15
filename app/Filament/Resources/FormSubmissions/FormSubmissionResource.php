<?php

namespace App\Filament\Resources\FormSubmissions;

use App\Filament\Resources\FormSubmissions\Pages\CreateFormSubmission;
use App\Filament\Resources\FormSubmissions\Pages\EditFormSubmission;
use App\Filament\Resources\FormSubmissions\Pages\ListFormSubmissions;
use App\Filament\Resources\FormSubmissions\Schemas\FormSubmissionForm;
use App\Filament\Resources\FormSubmissions\Tables\FormSubmissionsTable;
use App\Models\FormSubmission;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

use Illuminate\Database\Eloquent\Builder;
use App\Models\Employee;

class FormSubmissionResource extends Resource
{
    protected static ?string $model = FormSubmission::class;

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $query = parent::getEloquentQuery();

        if ($user->hasRole('Admin')) {
            return $query;
        }

        $subordinateUserIds = self::getSubordinateUserIds($user->id);

        return $query->where(function (Builder $q) use ($user, $subordinateUserIds) {
            $q->whereIn('user_id', array_merge([$user->id], $subordinateUserIds))
              ->orWhereNull('user_id');
        });
    }

    protected static function getSubordinateUserIds($userId): array
    {
        $subordinates = Employee::where('reports_to_id', $userId)->pluck('user_id')->toArray();
        
        $allSubordinates = $subordinates;
        foreach ($subordinates as $subId) {
            $allSubordinates = array_merge($allSubordinates, self::getSubordinateUserIds($subId));
        }
        
        return array_unique($allSubordinates);
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|\UnitEnum|null $navigationGroup = 'Forms & Feedback';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return FormSubmissionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FormSubmissionsTable::configure($table);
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
            'index' => ListFormSubmissions::route('/'),
            'create' => CreateFormSubmission::route('/create'),
            'edit' => EditFormSubmission::route('/{record}/edit'),
        ];
    }
}
