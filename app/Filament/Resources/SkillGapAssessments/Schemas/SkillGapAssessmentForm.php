<?php

namespace App\Filament\Resources\SkillGapAssessments\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SkillGapAssessmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                \Filament\Forms\Components\Select::make('vendor_employee_id')
                    ->relationship('vendorEmployee', 'name')
                    ->required()
                    ->live()
                    ->afterStateUpdated(function ($state, $set) {
                        $employee = \App\Models\VendorEmployee::with('jobRole.assessmentCriterias')->find($state);
                        if ($employee && $employee->jobRole) {
                            $criteria = $employee->jobRole->assessmentCriterias;
                            $repeaterData = [];
                            foreach($criteria as $c) {
                                $repeaterData[] = [
                                    'assessment_criteria_id' => $c->id,
                                    'marks_secured' => null,
                                ];
                            }
                            $set('criteria', $repeaterData);
                        }
                    }),
                DatePicker::make('assessment_date')
                    ->required()
                    ->default(now()),
                \Filament\Forms\Components\Select::make('assessor_id')
                    ->relationship('assessor', 'name')
                    ->default(null),
                \Filament\Forms\Components\Repeater::make('criteria')
                    ->relationship('criteria')
                    ->schema([
                        \Filament\Forms\Components\Select::make('assessment_criteria_id')
                            ->label('Criteria')
                            ->options(function (callable $get) {
                                $employeeId = $get('../../vendor_employee_id');
                                $query = \App\Models\AssessmentCriteria::with('specificSkill.skillCategory');
                                
                                if ($employeeId) {
                                    $employee = \App\Models\VendorEmployee::with('jobRole.assessmentCriterias.specificSkill.skillCategory')->find($employeeId);
                                    if ($employee && $employee->jobRole) {
                                        $criteria = $employee->jobRole->assessmentCriterias;
                                        $options = [];
                                        foreach($criteria as $c) {
                                            $categoryName = $c->specificSkill->skillCategory->name ?? 'Uncategorized';
                                            $options[$categoryName][$c->id] = $c->specificSkill->name . ' - ' . $c->description;
                                        }
                                        return $options;
                                    }
                                }
                                
                                $criteria = $query->get();
                                $options = [];
                                foreach($criteria as $c) {
                                    $categoryName = $c->specificSkill->skillCategory->name ?? 'Uncategorized';
                                    $options[$categoryName][$c->id] = $c->specificSkill->name . ' - ' . $c->description;
                                }
                                return $options;
                            })
                            ->disabled()
                            ->dehydrated()
                            ->required()
                            ->columnSpan(2),
                        \Filament\Forms\Components\TextInput::make('marks_secured')
                            ->numeric()
                            ->required()
                            ->columnSpan(1),
                    ])
                    ->addable(false)
                    ->deletable(false)
                    ->reorderable(false)
                    ->columns(3)
                    ->columnSpanFull(),
                Textarea::make('strength_observed')
                    ->default(null)
                    ->columnSpanFull(),
                Textarea::make('area_of_improvement')
                    ->default(null)
                    ->columnSpanFull(),
                TextInput::make('overall_competency')
                    ->default(null),
                Toggle::make('training_recommended')
                    ->required(),
                Textarea::make('training_needs')
                    ->default(null)
                    ->columnSpanFull(),
                Textarea::make('participant_remarks')
                    ->default(null)
                    ->columnSpanFull(),
            ]);
    }
}
