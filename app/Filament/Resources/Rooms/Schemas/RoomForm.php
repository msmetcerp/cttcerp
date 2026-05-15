<?php

namespace App\Filament\Resources\Rooms\Schemas;

use App\Models\AssetMaster;
use App\Models\Employee;
use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;

class RoomForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('General Information')
                    ->columns(2)
                    ->schema([
                        Select::make('centre_id')
                            ->label('Centre')
                            ->relationship('centre', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        Select::make('type')
                            ->label('Room Type')
                            ->options(
                                fn () => \App\Models\Category::orderBy('name')
                                    ->pluck('name', 'name')
                                    ->toArray()
                            )
                            ->searchable()
                            ->required()
                            ->helperText('Room types are managed under Categories'),

                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('code')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50),
                    ]),

                Section::make('Capacity Planning')
                    ->columns(2)
                    ->schema([
                        TextInput::make('capacity')
                            ->label('Sitting Capacity')
                            ->numeric()
                            ->default(30),
                        TextInput::make('pc_count')
                            ->label('PC Capacity')
                            ->numeric()
                            ->default(0),
                    ]),

                Section::make('Equipment Details')
                    ->description('Asset types are managed under Asset Masters.')
                    ->schema([
                        Repeater::make('pc_config')
                            ->label('PCs by Brand/Configuration')
                            ->schema([
                                TextInput::make('brand')->required(),
                                TextInput::make('count')->numeric()->required(),
                                TextInput::make('specs')->label('Specifications (RAM/CPU)'),
                            ])
                            ->columns(3),

                        Repeater::make('assets')
                            ->label('Room Assets')
                            ->schema([
                                Select::make('asset_master_id')
                                    ->label('Asset Type')
                                    ->options(
                                        fn () => AssetMaster::orderBy('type')->orderBy('name')
                                            ->get()
                                            ->mapWithKeys(fn ($a) => [
                                                $a->id => "{$a->type} — {$a->name}" . ($a->brand ? " ({$a->brand})" : '')
                                            ])
                                            ->toArray()
                                    )
                                    ->searchable()
                                    ->required()
                                    ->columnSpan(2),
                                TextInput::make('count')
                                    ->label('Quantity')
                                    ->numeric()
                                    ->required()
                                    ->default(1),
                            ])
                            ->columns(3),
                    ]),

                Section::make('Amenities')
                    ->columns(2)
                    ->schema([
                        Toggle::make('has_ac')
                            ->label('Air Conditioned'),
                        Toggle::make('has_projector')
                            ->label('Projector Available'),
                    ]),

                Section::make('Staff Assignment')
                    ->description('Assign multiple staff members in each role to this room.')
                    ->schema([
                        Select::make('lab_incharge_ids')
                            ->label('Lab Incharges')
                            ->options(
                                fn () => Employee::with('user')
                                    ->get()
                                    ->mapWithKeys(fn ($e) => [$e->id => $e->user?->name ?? "Employee #{$e->id}"])
                            )
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->helperText('Select one or more Lab Incharges'),

                        Select::make('main_faculty_ids')
                            ->label('Main Faculties')
                            ->options(
                                fn () => Employee::with('user')
                                    ->get()
                                    ->mapWithKeys(fn ($e) => [$e->id => $e->user?->name ?? "Employee #{$e->id}"])
                            )
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->helperText('Select one or more Main Faculties'),

                        Select::make('assistant_faculty_ids')
                            ->label('Assistant Faculties')
                            ->options(
                                fn () => Employee::with('user')
                                    ->get()
                                    ->mapWithKeys(fn ($e) => [$e->id => $e->user?->name ?? "Employee #{$e->id}"])
                            )
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->helperText('Select one or more Assistant Faculties'),
                    ]),
            ]);
    }
}
