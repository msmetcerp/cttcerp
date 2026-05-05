<?php

namespace App\Filament\Resources\Rooms\Schemas;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;

class RoomForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('General Information')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('code')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50),
                        Select::make('type')
                            ->options([
                                'classroom' => 'Classroom',
                                'lab' => 'Lab',
                                'seminar_hall' => 'Seminar Hall',
                                'other' => 'Other',
                            ])
                            ->required(),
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
                            ->label('Room Assets (Lights, Fans, Boards)')
                            ->schema([
                                Select::make('type')
                                    ->options([
                                        'light' => 'Light/LED',
                                        'fan' => 'Fan',
                                        'whiteboard' => 'Whiteboard',
                                        'smartboard' => 'Smart Board',
                                        'other' => 'Other',
                                    ])
                                    ->required(),
                                TextInput::make('count')->numeric()->required(),
                            ])
                            ->columns(2),
                    ]),

                Section::make('Amenities')
                    ->columns(2)
                    ->schema([
                        Toggle::make('has_ac')
                            ->label('Air Conditioned'),
                        Toggle::make('has_projector')
                            ->label('Projector Available'),
                    ]),
            ]);
    }
}
