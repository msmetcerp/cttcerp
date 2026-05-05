<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create Permissions (Examples)
        Permission::create(['name' => 'manage organization']);
        Permission::create(['name' => 'manage hr']);
        Permission::create(['name' => 'manage payroll']);
        Permission::create(['name' => 'view own profile']);

        // Create Roles and Assign Permissions
        Role::create(['name' => 'Super Admin']); // Has all by default in gate
        
        $hrManager = Role::create(['name' => 'HR Manager']);
        $hrManager->givePermissionTo(['manage hr', 'view own profile']);

        $employee = Role::create(['name' => 'Employee']);
        $employee->givePermissionTo('view own profile');
    }
}
