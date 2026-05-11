<?php

namespace App\Filament\Resources\Employees\Schemas;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;

class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->createOptionForm([
                        TextInput::make('name')->required(),
                        TextInput::make('email')->email()->required()->unique('users', 'email'),
                        TextInput::make('password')->password()->required()->default('password')->dehydrateStateUsing(fn ($state) => bcrypt($state)),
                        Select::make('roles')
                            ->multiple()
                            ->relationship('roles', 'name')
                            ->preload(),
                    ]),
                TextInput::make('employee_id')
                    ->label('Employee ID / Faculty Code')
                    ->required()
                    ->unique(ignoreRecord: true),
                Select::make('department_id')
                    ->relationship('department', 'name')
                    ->required(),
                Select::make('designation_id')
                    ->relationship('designation', 'title')
                    ->required(),
                Select::make('reports_to_id')
                    ->label('Reports To (Manager/Coordinator)')
                    ->relationship('reportsTo', 'name')
                    ->searchable()
                    ->preload(),
                DatePicker::make('joining_date')
                    ->required()
                    ->default(now()),
                TextInput::make('salary')
                    ->numeric()
                    ->prefix('$'),
                Select::make('status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                        'on_leave' => 'On Leave',
                    ])
                    ->default('active')
                    ->required(),
            ]);
    }
}
