<?php

namespace App\Filament\Resources\Employees;

use App\Filament\Resources\Employees\Pages\CreateEmployee;
use App\Filament\Resources\Employees\Pages\EditEmployee;
use App\Filament\Resources\Employees\Pages\ListEmployees;
use App\Filament\Resources\Employees\Schemas\EmployeeForm;
use App\Filament\Resources\Employees\Tables\EmployeesTable;
use App\Models\Employee;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

use Illuminate\Database\Eloquent\Builder;

class EmployeeResource extends Resource
{
    protected static ?string $model = Employee::class;

    protected static string|\UnitEnum|null $navigationGroup = 'Human Resources';

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $query = parent::getEloquentQuery();

        if ($user && $user->hasRole(['Admin', 'Super Admin', 'super_admin', 'HR Manager'])) {
            return $query;
        }

        $subordinateUserIds = self::getSubordinateUserIds($user->id);

        return $query->whereIn('user_id', array_merge([$user->id], $subordinateUserIds));
    }

    protected static function getSubordinateUserIds($userId): array
    {
        // reports_to_id stores the manager's users.id (see Employee::reportsTo()).
        $subordinates = Employee::query()
            ->where('reports_to_id', $userId)
            ->get();

        $subordinateUserIds = $subordinates->pluck('user_id')->filter()->all();

        foreach ($subordinates as $subordinate) {
            if ($subordinate->user_id) {
                $subordinateUserIds = array_merge(
                    $subordinateUserIds,
                    self::getSubordinateUserIds($subordinate->user_id)
                );
            }
        }

        return array_values(array_unique($subordinateUserIds));
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUser;

    public static function form(Schema $schema): Schema
    {
        return EmployeeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EmployeesTable::configure($table);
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
            'index' => ListEmployees::route('/'),
            'create' => CreateEmployee::route('/create'),
            'edit' => EditEmployee::route('/{record}/edit'),
        ];
    }
}
