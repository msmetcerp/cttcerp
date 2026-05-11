<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Course;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Schema;

class RealCourseSeeder extends Seeder
{
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();
        Course::truncate();
        Schema::enableForeignKeyConstraints();

        $courses = [
            // Long Term (365 days)
            ['name' => 'Technician - Machine Maintenance (Mechatronics)', 'days' => 365, 'type' => 'LT'],
            ['name' => 'ASST. OPERATOR - CONVENTIONAL MACHINES (CCMO) (NSQF Level 2.5)', 'days' => 365, 'type' => 'LT'],
            ['name' => 'Jr. Technician -Tool & Die Maker (CTDM)(NSQF Level 3.5)', 'days' => 365, 'type' => 'LT'],
            ['name' => 'Assistant Tool & Die Maker NSQF Level-4', 'days' => 365, 'type' => 'LT'],
            ['name' => 'SENIOR TOOL DESIGNER (CAD/CAM (PGDTD) (NSQF Level 6.5)', 'days' => 365, 'type' => 'LT'],
            ['name' => 'Project Coordinator (Construction)', 'days' => 365, 'type' => 'LT'],

            // Medium Term (180 days)
            ['name' => 'Technician - CNC Machining', 'days' => 180, 'type' => 'MT'],
            ['name' => 'Assistant Electrician (Domestic cum Industrial) NSQF Level-3', 'days' => 180, 'type' => 'MT'],
            ['name' => 'JR. TECHNICIAN- WELDING NSQF Level-3', 'days' => 180, 'type' => 'MT'],
            ['name' => 'Technician - Computer Hardware & Net. Mgmt. NSQF Level-4', 'days' => 180, 'type' => 'MT'],
            ['name' => 'CNC PROGRAMMER -TOOL ROOM (ADCNC)', 'days' => 180, 'type' => 'MT'],
            ['name' => 'Junior Designer CAD/CAM (MCC)', 'days' => 180, 'type' => 'MT'],
            ['name' => 'Sr.Product Manager ( Aerospace Manufacturing)', 'days' => 180, 'type' => 'MT'],
            ['name' => 'Sr. Technician - Mechatronics', 'days' => 180, 'type' => 'MT'],
            ['name' => 'SR. TECHNICIAN -MACHINE MAINTENANCE AND AUTOMATION (ADMMA)', 'days' => 180, 'type' => 'MT'],
            ['name' => 'Jr. Embedded Developer (AET)', 'days' => 180, 'type' => 'MT'],
            ['name' => 'Front Line Junior Supervisor (Construction) (ADSDA) NSQF Level-4.5', 'days' => 180, 'type' => 'MT'],
            ['name' => 'PROCESS DESIGNER AUTOMATION (MCCAPC) NSQF Level-5.5', 'days' => 180, 'type' => 'MT'],
            ['name' => 'Advanced Certificate course in Software and Application (ACCSA)', 'days' => 180, 'type' => 'MT'],
            ['name' => 'JR. TECHNICIAN - INSPECTION & QUALITY CONTROL (ACCIQC) NSQF Level 3', 'days' => 180, 'type' => 'MT'],
            ['name' => 'Full Stack Developer', 'days' => 180, 'type' => 'MT'],
            ['name' => 'Jr. Designer - Tool (MCCTD)', 'days' => 180, 'type' => 'MT'],
            ['name' => 'Artificial Intelligence Application Developer (MCCAI) NSQF Level 4.5', 'days' => 180, 'type' => 'MT'],
            ['name' => '3D Animation(MAYA)', 'days' => 180, 'type' => 'MT'],

            // Specialized durations
            ['name' => 'FILM COMPOSITOR ASSISTANT NSQF Level-4', 'days' => 120, 'type' => 'MT'],
            ['name' => 'Data Analytics Associate', 'days' => 120, 'type' => 'MT'],
            ['name' => 'CISCO Certified Network Associate (CCNA)', 'days' => 120, 'type' => 'MT'],
            ['name' => 'Jr. Technician - Computer Hardware & Network NSQF Level-3', 'days' => 90, 'type' => 'MT'],

            // Short Term (14-30 days)
            ['name' => 'AutoCAD (Mechanical)', 'days' => 30, 'type' => 'ST'],
            ['name' => 'Master CAM', 'days' => 30, 'type' => 'ST'],
            ['name' => 'CATIA', 'days' => 30, 'type' => 'ST'],
            ['name' => 'Data Analytics', 'days' => 30, 'type' => 'ST'],
            ['name' => 'PYTHON', 'days' => 30, 'type' => 'ST'],
            ['name' => 'Unigraphics', 'days' => 30, 'type' => 'ST'],
            ['name' => 'Very Large Scale Integration Design (VLSI)', 'days' => 30, 'type' => 'ST'],
            ['name' => 'Industrial Automation (PLC)', 'days' => 30, 'type' => 'ST'],
            ['name' => 'STAAD Pro', 'days' => 30, 'type' => 'ST'],
            ['name' => 'Advanced Embedded System( AES)', 'days' => 30, 'type' => 'ST'],
            ['name' => 'Hardware & Networking', 'days' => 30, 'type' => 'ST'],
            ['name' => 'SCADA', 'days' => 30, 'type' => 'ST'],
            ['name' => 'JAVA', 'days' => 30, 'type' => 'ST'],
            ['name' => 'Advance JAVA', 'days' => 30, 'type' => 'ST'],
            ['name' => 'C Programming', 'days' => 30, 'type' => 'ST'],
            ['name' => 'C++ Programming', 'days' => 30, 'type' => 'ST'],
            ['name' => 'Advance Networking', 'days' => 30, 'type' => 'ST'],
            ['name' => 'Industrial Robotics', 'days' => 30, 'type' => 'ST'],
            ['name' => 'SAP Business one', 'days' => 30, 'type' => 'ST'],
            ['name' => 'Web Design', 'days' => 30, 'type' => 'ST'],
            ['name' => 'Solid Works', 'days' => 30, 'type' => 'ST'],
            ['name' => 'Personality Development & Comm. Skills(PDCS)', 'days' => 30, 'type' => 'ST'],
            
            // Ultra Short Term (14 days)
            ['name' => 'GENERATIVE AI', 'days' => 14, 'type' => 'ST'],
            ['name' => 'MAT LAB', 'days' => 14, 'type' => 'ST'],
            ['name' => 'ANSYS', 'days' => 14, 'type' => 'ST'],
            ['name' => 'Entreprenureship Development Program (EDP)', 'days' => 14, 'type' => 'ST'],
            ['name' => 'Internet of things (IOT)', 'days' => 14, 'type' => 'ST'],
            ['name' => 'AI &ML', 'days' => 14, 'type' => 'ST'],
        ];

        foreach ($courses as $cData) {
            // Generate a unique code
            $baseCode = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $cData['name']), 0, 8));
            $code = $baseCode;
            $count = 1;
            while (Course::where('code', $code)->exists()) {
                $code = $baseCode . $count++;
            }

            Course::create([
                'name' => $cData['name'],
                'course_type' => $cData['type'],
                'code' => $code,
                'short_code' => $cData['type'] . '-' . substr($code, 0, 4),
                'duration_days' => $cData['days'],
                'description' => $cData['name'] . ' course with duration of ' . $cData['days'] . ' days.',
            ]);
        }
    }
}
