<?php

namespace App\Filament\Resources\Subjects\Schemas;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;

class SubjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('code')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(50),
                TextInput::make('credit_hours')
                    ->numeric()
                    ->default(3)
                    ->required(),
            ]);
    }
}
