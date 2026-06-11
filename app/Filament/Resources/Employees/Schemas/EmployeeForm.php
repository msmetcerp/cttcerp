<?php

namespace App\Filament\Resources\Employees\Schemas;

use App\Support\SkillGapAuthorization;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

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

                \Filament\Schemas\Components\Section::make('Skill Gap Analysis')
                    ->description('Nominate this employee as an assessor or faculty for skill gap assessments. Only super admins can change these settings.')
                    ->columns(2)
                    ->visible(fn () => SkillGapAuthorization::canManageSetup(auth()->user()))
                    ->schema([
                        Toggle::make('is_skill_gap_assessor')
                            ->label('Nominated Assessor')
                            ->helperText('Can create and edit their own skill gap assessments.')
                            ->dehydrated(fn () => SkillGapAuthorization::canManageSetup(auth()->user())),
                        Toggle::make('is_skill_gap_faculty')
                            ->label('Nominated Faculty')
                            ->helperText('Faculty members nominated to conduct skill gap assessments.')
                            ->dehydrated(fn () => SkillGapAuthorization::canManageSetup(auth()->user())),
                    ]),
            ]);
    }
}
