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
                \Filament\Schemas\Components\Section::make('User Account')
                    ->description('Manage the user credentials and basic information.')
                    ->relationship('user')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->email()
                            ->required()
                            ->unique('users', 'email', ignoreRecord: true)
                            ->maxLength(255),
                        TextInput::make('username')
                            ->required()
                            ->unique('users', 'username', ignoreRecord: true)
                            ->maxLength(255),
                        Select::make('roles')
                            ->multiple()
                            ->relationship('roles', 'name')
                            ->preload(),
                        TextInput::make('password')
                            ->password()
                            ->required()
                            ->visibleOn('create')
                            ->default('password')
                            ->dehydrateStateUsing(fn ($state) => bcrypt($state)),
                    ]),

                \Filament\Schemas\Components\Section::make('Employee Details')
                    ->columns(2)
                    ->schema([
                        TextInput::make('employee_id')
                            ->label('Employee ID / Faculty Code')
                            ->required()
                            ->unique(ignoreRecord: true),
                        Select::make('department_id')
                            ->relationship('department', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),
                        Select::make('designation_id')
                            ->relationship('designation', 'title')
                            ->required()
                            ->searchable()
                            ->preload(),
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
                        Select::make('gender')
                            ->options([
                                'Male' => 'Male',
                                'Female' => 'Female',
                                'Other' => 'Other',
                            ]),
                        TextInput::make('phone')
                            ->tel(),
                    ]),
            ]);
    }
}
