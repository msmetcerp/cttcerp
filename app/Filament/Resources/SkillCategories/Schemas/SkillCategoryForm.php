<?php

namespace App\Filament\Resources\SkillCategories\Schemas;

use App\Models\SkillCategory;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SkillCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->rule(function (?SkillCategory $record) {
                        return function (string $attribute, mixed $value, \Closure $fail) use ($record): void {
                            $name = mb_strtolower(trim((string) $value));

                            if ($name === '') {
                                return;
                            }

                            $exists = SkillCategory::query()
                                ->when($record?->getKey(), fn ($query) => $query->whereKeyNot($record->getKey()))
                                ->whereRaw('LOWER(TRIM(name)) = ?', [$name])
                                ->exists();

                            if ($exists) {
                                $fail('This skill category already exists. Please use a different name.');
                            }
                        };
                    }),
                TextInput::make('domain_full_marks')
                    ->label('Domain Knowledge – Full Marks')
                    ->helperText('Used on Skill Gap forms for this category under Domain Knowledge Proficiency. Leave empty to auto-split 100 across categories on each form.')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(1000)
                    ->nullable(),
                TextInput::make('domain_pass_marks')
                    ->label('Domain Knowledge – Pass Marks')
                    ->helperText('Must not exceed full marks. Leave empty to use 60% of full marks.')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(1000)
                    ->nullable()
                    ->lte('domain_full_marks'),
            ]);
    }
}
