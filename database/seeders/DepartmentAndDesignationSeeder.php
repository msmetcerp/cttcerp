<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DepartmentAndDesignationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $departments = [
            ['name' => 'IT Department', 'code' => 'IT'],
            ['name' => 'Training Division', 'code' => 'TRG'],
            ['name' => 'Production Division', 'code' => 'PRD'],
            ['name' => 'Administration', 'code' => 'ADMIN'],
        ];

        foreach ($departments as $dept) {
            \App\Models\Department::firstOrCreate(['code' => $dept['code']], ['name' => $dept['name']]);
        }

        $designations = [
            ['title' => 'General Manager', 'level' => 1],
            ['title' => 'Course Coordinator', 'level' => 2],
            ['title' => 'Senior Faculty', 'level' => 3],
            ['title' => 'Assistant Faculty', 'level' => 4],
            ['title' => 'System Administrator', 'level' => 2],
        ];

        foreach ($designations as $desig) {
            \App\Models\Designation::firstOrCreate(['title' => $desig['title']], ['level' => $desig['level']]);
        }
    }
}
