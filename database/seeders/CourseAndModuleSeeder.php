<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Models\Course;
use App\Models\Module;
use App\Models\User;

class CourseAndModuleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        \Illuminate\Support\Facades\Schema::disableForeignKeyConstraints();
        Course::truncate();
        Module::truncate();
        \Illuminate\Support\Facades\DB::table('course_coordinator')->truncate();
        \Illuminate\Support\Facades\Schema::enableForeignKeyConstraints();

        $coordinators = User::role('Course Coordinator')->get();

        $courses = [
            [
                'name' => 'Advanced Java Programming',
                'code' => 'JAVA-ADV',
                'short_code' => 'JA',
                'course_type' => 'LT',
                'duration' => 84, // 12 weeks
                'modules' => ['OOP Concepts', 'JDBC & Hibernate', 'Spring Boot Basics']
            ],
            [
                'name' => 'Machine Learning with Python',
                'code' => 'ML-PY',
                'short_code' => 'ML',
                'course_type' => 'MT',
                'duration' => 112, // 16 weeks
                'modules' => ['Numpy & Pandas', 'Supervised Learning', 'Neural Networks']
            ],
            [
                'name' => 'Web Development with Laravel',
                'code' => 'WEB-LAR',
                'short_code' => 'WD',
                'course_type' => 'ST',
                'duration' => 70, // 10 weeks
                'modules' => ['MVC Architecture', 'Eloquent ORM', 'Livewire & Filament']
            ],
        ];

        foreach ($courses as $cData) {
            $course = Course::create([
                'name' => $cData['name'],
                'course_type' => $cData['course_type'],
                'code' => $cData['code'],
                'short_code' => $cData['short_code'],
                'duration_days' => $cData['duration'],
            ]);

            foreach ($cData['modules'] as $mName) {
                Module::create([
                    'course_id' => $course->id,
                    'name' => $mName,
                    'code' => $course->code . '-' . strtoupper(substr($mName, 0, 3)),
                ]);
            }

            if ($coordinators->count() > 0) {
                // Assign 1-2 random coordinators
                $course->coordinators()->attach(
                    $coordinators->random(rand(1, min(2, $coordinators->count())))->pluck('id')
                );
            }
        }
    }
}
