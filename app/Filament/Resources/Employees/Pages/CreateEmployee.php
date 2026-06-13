<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Resources\Employees\EmployeeResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class CreateEmployee extends CreateRecord
{
    protected static string $resource = EmployeeResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $userData = $this->form->getRawState()['user'] ?? [];

        $roles = $userData['roles'] ?? [];

        $user = User::create(Arr::only($userData, [
            'name',
            'email',
            'username',
            'password',
        ]));

        if ($roles !== []) {
            $user->syncRoles($roles);
        }

        $data['user_id'] = $user->id;

        return static::getModel()::create($data);
    }
}
