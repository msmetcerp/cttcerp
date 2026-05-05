<?php

namespace App\Filament\Resources\Attendances\Schemas;

use Filament\Schemas\Schema;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;

class AttendanceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('student_id')
                    ->relationship('student.user', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),
                Select::make('schedule_id')
                    ->relationship('schedule', 'batch') // Or show subject name
                    ->label('Class Slot')
                    ->searchable()
                    ->preload(),
                DatePicker::make('date')
                    ->required()
                    ->default(now()),
                Select::make('status')
                    ->options([
                        'present' => 'Present',
                        'absent' => 'Absent',
                        'late' => 'Late',
                        'on_leave' => 'On Leave',
                    ])
                    ->required()
                    ->default('present'),
                TextInput::make('remarks'),
            ]);
    }
}
