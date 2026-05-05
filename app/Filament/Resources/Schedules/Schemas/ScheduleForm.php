<?php

namespace App\Filament\Resources\Schedules\Schemas;

use Filament\Schemas\Schema;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

class ScheduleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('day_of_week')
                    ->options([
                        'Monday' => 'Monday',
                        'Tuesday' => 'Tuesday',
                        'Wednesday' => 'Wednesday',
                        'Thursday' => 'Thursday',
                        'Friday' => 'Friday',
                        'Saturday' => 'Saturday',
                        'Sunday' => 'Sunday',
                    ])
                    ->required(),
                Select::make('time_slot_id')
                    ->relationship('timeSlot', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),
                Select::make('room_id')
                    ->relationship('room', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),
                Select::make('subject_id')
                    ->relationship('subject', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),
                Select::make('faculty_id')
                    ->relationship('faculty.user', 'name') // Linked to employee -> user
                    ->required()
                    ->searchable()
                    ->preload(),
                TextInput::make('batch')
                    ->required()
                    ->placeholder('e.g. CS-2025-A'),
            ]);
    }
}
