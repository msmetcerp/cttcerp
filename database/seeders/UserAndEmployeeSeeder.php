<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UserAndEmployeeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $password = \Illuminate\Support\Facades\Hash::make('password');
        $trgDept = \App\Models\Department::where('code', 'TRG')->first();
        $adminDept = \App\Models\Department::where('code', 'ADMIN')->first();

        // 1. Admin
        $adminUser = \App\Models\User::firstOrCreate(
            ['email' => 'admin@cttc.edu.in'],
            ['name' => 'System Admin', 'password' => $password]
        );
        $adminUser->assignRole(['Admin', 'super_admin']);
        $adminEmp = \App\Models\Employee::firstOrCreate(
            ['user_id' => $adminUser->id],
            ['employee_id' => 'EMP-001', 'department_id' => $adminDept->id ?? null, 'joining_date' => now(), 'status' => 'active']
        );

        // 2. Manager
        $managerUser = \App\Models\User::firstOrCreate(
            ['email' => 'manager@cttc.edu.in'],
            ['name' => 'Training Manager', 'password' => $password]
        );
        $managerUser->assignRole('Manager');
        $managerEmp = \App\Models\Employee::firstOrCreate(
            ['user_id' => $managerUser->id],
            [
                'employee_id' => 'EMP-002', 
                'department_id' => $trgDept->id ?? null, 
                'reports_to_id' => $adminEmp->id,
                'joining_date' => now(),
                'status' => 'active'
            ]
        );

        // 3. Course Coordinator
        $coordinatorUser = \App\Models\User::firstOrCreate(
            ['email' => 'coordinator@cttc.edu.in'],
            ['name' => 'IT Course Coordinator', 'password' => $password]
        );
        $coordinatorUser->assignRole('Course Coordinator');
        $coordinatorEmp = \App\Models\Employee::firstOrCreate(
            ['user_id' => $coordinatorUser->id],
            [
                'employee_id' => 'EMP-003', 
                'department_id' => $trgDept->id ?? null, 
                'reports_to_id' => $managerEmp->id,
                'joining_date' => now(),
                'status' => 'active'
            ]
        );

        // 4. Main Faculty
        $mainFacultyUser = \App\Models\User::firstOrCreate(
            ['email' => 'main.faculty@cttc.edu.in'],
            ['name' => 'Senior Developer (Faculty)', 'password' => $password]
        );
        $mainFacultyUser->assignRole('Main Faculty');
        $mainFacultyEmp = \App\Models\Employee::firstOrCreate(
            ['user_id' => $mainFacultyUser->id],
            [
                'employee_id' => 'EMP-004', 
                'department_id' => $trgDept->id ?? null, 
                'reports_to_id' => $coordinatorEmp->id,
                'joining_date' => now(),
                'status' => 'active'
            ]
        );

        // 5. Assistant Faculty
        $asstFacultyUser = \App\Models\User::firstOrCreate(
            ['email' => 'asst.faculty@cttc.edu.in'],
            ['name' => 'Junior Developer (Asst Faculty)', 'password' => $password]
        );
        $asstFacultyUser->assignRole('Assistant Faculty');
        $asstFacultyEmp = \App\Models\Employee::firstOrCreate(
            ['user_id' => $asstFacultyUser->id],
            [
                'employee_id' => 'EMP-005', 
                'department_id' => $trgDept->id ?? null, 
                'reports_to_id' => $mainFacultyEmp->id,
                'joining_date' => now(),
                'status' => 'active'
            ]
        );
    }
}
