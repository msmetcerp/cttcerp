<?php

namespace App\Filament\Resources\Courses\Schemas;

use Filament\Schemas\Schema;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;

use Filament\Forms\Components\Toggle;

class CourseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Toggle::make('is_active')
                    ->label('Visible (Show/Hide)')
                    ->default(true)
                    ->columnSpanFull(),
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Select::make('course_type')
                    ->options([
                        'LT' => 'Long Term (LT)',
                        'MT' => 'Medium Term (MT)',
                        'ST' => 'Short Term (ST)',
                    ])
                    ->required(),
                TextInput::make('code')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(50),
                TextInput::make('short_code')
                    ->maxLength(20),
                Textarea::make('description')
                    ->rows(3)
                    ->columnSpanFull(),
                TextInput::make('duration_days')
                    ->label('Duration (Days)')
                    ->numeric()
                    ->default(1)
                    ->required(),
                Select::make('coordinators')
                    ->relationship('coordinators', 'name')
                    ->multiple()
                    ->preload()
                    ->searchable()
                    ->label('Course Coordinators'),
            ]);
    }
}
