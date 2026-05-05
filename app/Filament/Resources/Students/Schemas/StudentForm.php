<?php

namespace App\Filament\Resources\Students\Schemas;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;

class StudentForm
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
                    ]),
                TextInput::make('roll_no')
                    ->required()
                    ->unique(ignoreRecord: true),
                TextInput::make('batch')
                    ->required()
                    ->placeholder('e.g. 2025-CS-A'),
                DatePicker::make('date_of_birth'),
                TextInput::make('phone')
                    ->tel(),
            ]);
    }
}
