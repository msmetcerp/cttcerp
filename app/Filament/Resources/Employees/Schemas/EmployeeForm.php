<?php

namespace App\Filament\Resources\Employees\Schemas;

use App\Filament\Resources\Employees\Pages\CreateEmployee;
use App\Models\User;
use App\Support\SkillGapAuthorization;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                \Filament\Schemas\Components\Section::make('User Account')
                    ->description('Create a new login, link an existing account that has no employee profile, or update the linked profile.')
                    ->schema([
                        Toggle::make('use_existing_user')
                            ->label('Link existing user account')
                            ->helperText('Use this when the login was already created (e.g. a failed earlier save) and only the employee profile is missing.')
                            ->default(false)
                            ->live()
                            ->dehydrated(false)
                            ->visibleOn('create'),

                        Select::make('existing_user_id')
                            ->label('Existing user')
                            ->options(fn () => User::query()
                                ->doesntHave('employee')
                                ->orderBy('name')
                                ->get()
                                ->mapWithKeys(fn (User $user) => [
                                    $user->id => trim($user->name.' — '.$user->email.' ('.$user->username.')'),
                                ])
                                ->all())
                            ->searchable()
                            ->required(fn (Get $get): bool => (bool) $get('use_existing_user'))
                            ->visible(fn (Get $get, $livewire): bool => $livewire instanceof CreateEmployee && (bool) $get('use_existing_user'))
                            ->dehydrated(false),

                        Select::make('existing_user_roles')
                            ->label('Roles')
                            ->multiple()
                            ->options(fn () => \Spatie\Permission\Models\Role::query()
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->preload()
                            ->visible(fn (Get $get, $livewire): bool => $livewire instanceof CreateEmployee && (bool) $get('use_existing_user'))
                            ->dehydrated(false),

                        \Filament\Schemas\Components\Group::make()
                            ->relationship('user')
                            ->columns(2)
                            ->extraAttributes([
                                'class' => 'fi-employee-user-fields',
                                'style' => 'align-items: start;',
                            ])
                            ->visible(fn (Get $get, $livewire): bool => ! ($livewire instanceof CreateEmployee && (bool) $get('use_existing_user')))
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
                                TextInput::make('password')
                                    ->password()
                                    ->revealable()
                                    ->helperText(fn ($livewire): ?string => $livewire instanceof CreateEmployee
                                        ? null
                                        : 'Leave blank to keep the current password.')
                                    ->dehydrated(fn (?string $state): bool => filled($state))
                                    ->required(fn ($livewire): bool => $livewire instanceof CreateEmployee)
                                    ->default(fn ($livewire) => $livewire instanceof CreateEmployee ? 'password' : null),
                                Select::make('roles')
                                    ->multiple()
                                    ->relationship('roles', 'name')
                                    ->preload()
                                    ->columnSpanFull(),
                            ]),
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
