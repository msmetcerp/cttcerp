<?php

namespace App\Filament\Resources\JobRoles\Schemas;

use App\Models\JobRole;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class JobRoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->rule(function (?JobRole $record) {
                        return function (string $attribute, mixed $value, \Closure $fail) use ($record): void {
                            $name = mb_strtolower(trim((string) $value));

                            if ($name === '') {
                                return;
                            }

                            $exists = JobRole::query()
                                ->when($record?->getKey(), fn ($query) => $query->whereKeyNot($record->getKey()))
                                ->whereRaw('LOWER(TRIM(name)) = ?', [$name])
                                ->exists();

                            if ($exists) {
                                $fail('This job role already exists. Please use a different name.');
                            }
                        };
                    }),
            ]);
    }
}
