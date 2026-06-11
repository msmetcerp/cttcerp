<?php

namespace App\Filament\Resources\JobRoles\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class JobRoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
            ]);
    }
}
