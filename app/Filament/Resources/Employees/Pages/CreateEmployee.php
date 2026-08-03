<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Resources\Employees\EmployeeResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateEmployee extends CreateRecord
{
    protected static string $resource = EmployeeResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): Model {
            $raw = $this->form->getRawState();
            $useExisting = (bool) ($raw['use_existing_user'] ?? false);

            if ($useExisting) {
                $userId = $raw['existing_user_id'] ?? null;
                $user = User::query()
                    ->doesntHave('employee')
                    ->find($userId);

                if (! $user) {
                    throw ValidationException::withMessages([
                        'existing_user_id' => 'Select a user account that does not already have an employee profile.',
                    ]);
                }

                $roleIds = array_values(array_filter(
                    Arr::wrap($raw['existing_user_roles'] ?? []),
                    fn ($id) => filled($id) && is_numeric($id)
                ));

                if ($roleIds !== []) {
                    $user->roles()->sync($roleIds);
                    $user->forgetCachedPermissions();
                }

                $data['user_id'] = $user->id;

                return static::getModel()::create($data);
            }

            $userData = $raw['user'] ?? [];

            $roleIds = array_values(array_filter(
                Arr::wrap($userData['roles'] ?? []),
                fn ($id) => filled($id) && is_numeric($id)
            ));

            $user = User::create(Arr::only($userData, [
                'name',
                'email',
                'username',
                'password',
            ]));

            // Role select returns IDs. Use BelongsToMany sync (not syncRoles names).
            if ($roleIds !== []) {
                $user->roles()->sync($roleIds);
                $user->forgetCachedPermissions();
            }

            $data['user_id'] = $user->id;

            return static::getModel()::create($data);
        });
    }
}
