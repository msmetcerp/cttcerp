<?php

namespace App\Filament\Resources\Modules\Schemas;

use Filament\Schemas\Schema;

class ModuleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                \Filament\Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                \Filament\Forms\Components\TextInput::make('code')
                    ->required()
                    ->maxLength(255),
                \Filament\Forms\Components\Select::make('course_id')
                    ->relationship('course', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),
                \Filament\Forms\Components\Textarea::make('description')
                    ->columnSpanFull(),
            ]);
    }
}
