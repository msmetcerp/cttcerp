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
            ]);
    }
}
