<?php

namespace App\Filament\Resources\Designations\Schemas;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;

class DesignationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required()
                    ->maxLength(255),
                TextInput::make('level')
                    ->numeric()
                    ->default(0)
                    ->helperText('Higher number means higher seniority'),
            ]);
    }
}
