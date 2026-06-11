<?php

namespace App\Filament\Resources\SpecificSkills\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SpecificSkillForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                \Filament\Forms\Components\Select::make('skill_category_id')
                    ->relationship('skillCategory', 'name')
                    ->required(),
                TextInput::make('name')
                    ->required(),
            ]);
    }
}
