<?php

namespace App\Filament\Resources\AssessmentCriterias\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class AssessmentCriteriaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                \Filament\Forms\Components\Select::make('specific_skill_id')
                    ->relationship('specificSkill', 'name')
                    ->required(),
                Textarea::make('description')
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('max_marks')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('min_marks')
                    ->numeric()
                    ->default(0),
                TextInput::make('pass_marks')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }
}
