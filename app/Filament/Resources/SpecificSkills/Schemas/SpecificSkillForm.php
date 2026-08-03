<?php

namespace App\Filament\Resources\SpecificSkills\Schemas;

use App\Models\SpecificSkill;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SpecificSkillForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('skill_category_id')
                    ->relationship('skillCategory', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->live(),
                TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->rule(function (?SpecificSkill $record, $get) {
                        return function (string $attribute, mixed $value, \Closure $fail) use ($record, $get): void {
                            $name = mb_strtolower(trim((string) $value));
                            $categoryId = $get('skill_category_id');

                            if ($name === '' || blank($categoryId)) {
                                return;
                            }

                            $exists = SpecificSkill::query()
                                ->when($record?->getKey(), fn ($query) => $query->whereKeyNot($record->getKey()))
                                ->where('skill_category_id', $categoryId)
                                ->whereRaw('LOWER(TRIM(name)) = ?', [$name])
                                ->exists();

                            if ($exists) {
                                $fail('This specific skill already exists in the selected category.');
                            }
                        };
                    }),
            ]);
    }
}
