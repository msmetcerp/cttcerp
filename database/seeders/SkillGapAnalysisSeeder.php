<?php

namespace Database\Seeders;

use App\Models\AssessmentCriteria;
use App\Models\JobRole;
use App\Models\SkillCategory;
use App\Models\SpecificSkill;
use App\Models\Vendor;
use App\Models\VendorEmployee;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SkillGapAnalysisSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create Vendor
        $vendor = Vendor::firstOrCreate([
            'name' => 'Lizmontagens India Private Limited',
        ], [
            'type' => 'Company',
        ]);

        // Create Job Role
        $jobRole = JobRole::firstOrCreate([
            'name' => 'CARBON OPERATION & MAINTENANCE'
        ]);

        // Create Vendor Employee
        VendorEmployee::firstOrCreate([
            'employee_ref_no' => 'EMP0092',
        ], [
            'vendor_id' => $vendor->id,
            'job_role_id' => $jobRole->id,
            'name' => 'Prateek Sahu',
            'gate_pass_no' => '1603753',
            'gender' => 'Male',
            'basic_qualification' => 'B.Tech',
            'grade' => 'Other',
            'plant_area_location' => 'CARBON 3',
            'department' => 'ABF 3',
            'designation' => 'SHIFT INCHARGE',
            'trade' => 'ELECTRICAL & ELECTRONICS',
            'id_type' => 'Aadhaar Card',
            'id_proof_no' => '839584986719',
            'phone_number' => '8839689598',
            'address' => 'Chhattisgarh',
        ]);

        // Define Categories, Skills, and Criteria
        $data = [
            'Safety & Compliance Competency' => [
                'Safety Awareness & Compliance' => [
                    ['desc' => 'Evaluates compliance with plant safety procedures, PPE usage, LOTO practices, and hazard identification protocols.', 'max' => 5, 'pass' => 2],
                ],
                'Technical Safety Knowledge' => [
                    ['desc' => 'Assesses understanding of core technical principles, plant systems, and overall process flow.', 'max' => 5, 'pass' => 2],
                ],
                'SOP & Permit Compliance' => [
                    ['desc' => 'Evaluates knowledge and proper execution of work permits, including Hot Work, Cold Work, Confined Space, and Work at Height.', 'max' => 5, 'pass' => 2],
                ],
                'Emergency Handling' => [
                    ['desc' => 'Assesses ability to respond effectively to abnormal and emergency situations, including evacuation procedures.', 'max' => 5, 'pass' => 2],
                ],
            ],
            'Behavioral Competency' => [
                'Decision-Making & Problem-Solving Leadership' => [
                    ['desc' => 'Evaluates decision-making capability in routine, abnormal, and emergency scenarios with accuracy and timeliness.', 'max' => 5, 'pass' => 2],
                ],
                'Team Guidance, Mentoring & Motivation' => [
                    ['desc' => 'Assesses leadership capability in guiding, mentoring, and supporting team members to achieve performance and safety objectives.', 'max' => 5, 'pass' => 2],
                ],
                'Conflict Resolution & Workforce Harmony' => [
                    ['desc' => 'Evaluates ability to manage conflicts, maintain discipline, and sustain a productive work environment.', 'max' => 5, 'pass' => 2],
                ],
                'Initiative, Proactiveness & Improvement Mindset' => [
                    ['desc' => 'Assesses initiative, problem anticipation, and contribution to operational improvements and innovation.', 'max' => 5, 'pass' => 2],
                ],
            ],
            'Technical & Functional Competency' => [
                'MIS Reporting & Data Management' => [
                    ['desc' => 'Ability to prepare, maintain, and manage daily, weekly, and monthly MIS reports accurately and efficiently.', 'max' => 10, 'pass' => 5],
                ],
                'Dashboard Development & Process Automation' => [
                    ['desc' => 'Capability to create dashboards and automate repetitive MIS tasks for improved efficiency and monitoring.', 'max' => 10, 'pass' => 6],
                ],
                'Report Preparation & Presentation' => [
                    ['desc' => 'Skill in preparing professional reports and presenting key insights for management review.', 'max' => 10, 'pass' => 6],
                ],
                'Documentation & Record Management' => [
                    ['desc' => 'Maintaining proper documentation, records, and MIS files in an organized manner.', 'max' => 10, 'pass' => 6],
                ],
            ],
            'Quality Management Competency' => [
                'Attention to Detail and Accuracy' => [
                    ['desc' => 'Evaluates attention to detail and ability to perform tasks with precision and minimal errors.', 'max' => 5, 'pass' => 3],
                ],
                'Adherence to Quality Standards and Procedures' => [
                    ['desc' => 'Assesses compliance with established quality standards and procedures.', 'max' => 5, 'pass' => 2],
                ],
                'Continuous Quality Improvement' => [
                    ['desc' => 'Evaluates ability to identify and implement quality and process improvements.', 'max' => 5, 'pass' => 2],
                ],
                'Quality Monitoring and Feedback Mechanisms' => [
                    ['desc' => 'Assesses effectiveness in monitoring quality and utilizing feedback for continuous improvement.', 'max' => 5, 'pass' => 2],
                ],
            ],
        ];

        $criteriaPivotData = [];

        foreach ($data as $categoryName => $skills) {
            $category = SkillCategory::firstOrCreate(['name' => $categoryName]);

            foreach ($skills as $skillName => $criterias) {
                $skill = SpecificSkill::firstOrCreate([
                    'skill_category_id' => $category->id,
                    'name' => $skillName
                ]);

                foreach ($criterias as $criteriaData) {
                    $criteria = AssessmentCriteria::firstOrCreate([
                        'specific_skill_id' => $skill->id,
                        'description' => $criteriaData['desc'],
                    ], [
                        'max_marks' => $criteriaData['max'],
                        'min_marks' => 0,
                        'pass_marks' => $criteriaData['pass'],
                    ]);

                    $criteriaPivotData[$criteria->id] = [
                        'max_marks' => $criteriaData['max'],
                        'pass_marks' => $criteriaData['pass'],
                        'min_marks' => 0,
                    ];
                }
            }
        }

        // Map all these criteria to the specific job role with marks
        $jobRole->assessmentCriterias()->syncWithoutDetaching($criteriaPivotData);
    }
}
