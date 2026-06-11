<?php

namespace App\Filament\Resources\JobRoles\RelationManagers;

use Filament\Actions\AttachAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AssessmentCriteriasRelationManager extends RelationManager
{
    protected static string $relationship = 'assessmentCriterias';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('description')
                    ->required()
                    ->maxLength(255),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('description')
            ->columns([
                TextColumn::make('specificSkill.skillCategory.name')->label('Category'),
                TextColumn::make('specificSkill.name')->label('Specific Skill'),
                TextColumn::make('description')->label('Criteria')->wrap(),
                TextColumn::make('max_marks')->label('Max'),
                TextColumn::make('min_marks')->label('Min'),
                TextColumn::make('pass_marks')->label('Pass'),
            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->filters([
                //
            ])
            ->headerActions([
                \Filament\Actions\AttachAction::make()
                    ->form(fn (\Filament\Actions\AttachAction $action): array => [
                        \Filament\Forms\Components\Select::make('skill_category_id')
                            ->label('Skill Category')
                            ->options(\App\Models\SkillCategory::pluck('name', 'id'))
                            ->live()
                            ->dehydrated(false)
                            ->afterStateUpdated(fn (callable $set) => $set('specific_skill_id', null)),
                            
                        \Filament\Forms\Components\Select::make('specific_skill_id')
                            ->label('Specific Skill')
                            ->options(function (callable $get) {
                                $categoryId = $get('skill_category_id');
                                if (!$categoryId) return [];
                                return \App\Models\SpecificSkill::where('skill_category_id', $categoryId)->pluck('name', 'id');
                            })
                            ->live()
                            ->dehydrated(false)
                            ->afterStateUpdated(fn (callable $set) => $set('recordId', null)),

                        $action->getRecordSelect()
                            ->options(function (callable $get) {
                                $skillId = $get('specific_skill_id');
                                if (!$skillId) return \App\Models\AssessmentCriteria::pluck('description', 'id');
                                return \App\Models\AssessmentCriteria::where('specific_skill_id', $skillId)->pluck('description', 'id');
                            })
                            ->live()
                            ->afterStateUpdated(function (callable $set, $state) {
                                if ($state) {
                                    $criteria = \App\Models\AssessmentCriteria::find($state);
                                    if ($criteria) {
                                        $set('max_marks', $criteria->max_marks);
                                        $set('min_marks', $criteria->min_marks);
                                        $set('pass_marks', $criteria->pass_marks);
                                    }
                                }
                            })
                            ->required(),

                        TextInput::make('max_marks')->numeric()->required(),
                        TextInput::make('min_marks')->numeric()->default(0),
                        TextInput::make('pass_marks')->numeric()->required(),
                    ]),
            ])
            ->recordActions([
                \Filament\Actions\DetachAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    \Filament\Actions\DetachBulkAction::make(),
                ]),
            ]);
    }
}
