<?php

namespace App\Filament\Resources\SkillGapAssessments\Tables;

use App\Models\SkillGapAssessment;
use App\Models\Vendor;
use App\Support\SkillGapAuthorization;
use Illuminate\Database\Eloquent\Builder;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class SkillGapAssessmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('submitted_at', 'desc')
            ->persistFiltersInSession()
            ->persistSearchInSession()
            ->columns([
                TextColumn::make('vendorEmployee.name')
                    ->label('Employee')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('vendorEmployee.employee_ref_no')
                    ->label('Ref. no')
                    ->searchable(),
                TextColumn::make('vendorEmployee.vendor.name')
                    ->label('Vendor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('vendorEmployee.jobRole.name')
                    ->label('Job role')
                    ->placeholder('—'),
                TextColumn::make('assessment_date')
                    ->label('Assessment date')
                    ->date()
                    ->sortable(),
                TextColumn::make('submitted_at')
                    ->label('Submitted')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'warning',
                        'submitted' => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'draft' => 'Draft',
                        'submitted' => 'Submitted',
                        default => $state,
                    })
                    ->sortable(),
                TextColumn::make('assessor.name')
                    ->label('Assessor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('overall_competency')
                    ->searchable(),
                IconColumn::make('training_recommended')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('assessor_id')
                    ->label('Assessor')
                    ->relationship('assessor', 'name')
                    ->searchable()
                    ->preload()
                    ->visible(fn (): bool => SkillGapAuthorization::isSuperAdmin(auth()->user())),
                SelectFilter::make('vendor_id')
                    ->label('Vendor')
                    ->options(fn (): array => Vendor::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->preload()
                    ->default(fn () => session('sga.active_vendor_id'))
                    ->query(function (Builder $query, array $data): Builder {
                        $vendorId = $data['value'] ?? null;

                        if (filled($vendorId)) {
                            session(['sga.active_vendor_id' => (int) $vendorId]);

                            return $query->whereHas(
                                'vendorEmployee',
                                fn (Builder $employeeQuery): Builder => $employeeQuery->where('vendor_id', $vendorId),
                            );
                        }

                        // Don't clear page-level vendor scope when table filter is cleared.
                        return $query;
                    })
                    ->visible(fn (): bool => SkillGapAuthorization::isSuperAdmin(auth()->user())),
                SelectFilter::make('status')
                    ->label('Assessment status')
                    ->options([
                        SkillGapAssessment::STATUS_DRAFT => 'Draft',
                        SkillGapAssessment::STATUS_SUBMITTED => 'Submitted',
                    ]),
                SelectFilter::make('overall_competency')
                    ->label('Overall competency')
                    ->options([
                        'Highly Competent' => 'Highly Competent',
                        'Competent' => 'Competent',
                        'Satisfactorily Competent' => 'Satisfactorily Competent',
                        'Developing Competency' => 'Developing Competency',
                        'Needs Significant Improvement' => 'Needs Significant Improvement',
                        'NA' => 'NA',
                        'EXCELLENT' => 'EXCELLENT (legacy)',
                        'VERY GOOD' => 'VERY GOOD (legacy)',
                        'GOOD' => 'GOOD (legacy)',
                        'AVERAGE' => 'AVERAGE (legacy)',
                        'BELOW AVERAGE' => 'BELOW AVERAGE (legacy)',
                    ]),
                TernaryFilter::make('training_recommended')
                    ->label('Training recommended')
                    ->trueLabel('Yes')
                    ->falseLabel('No'),
                Filter::make('assessment_date_range')
                    ->label('Assessment date')
                    ->form([
                        DatePicker::make('from')->label('From'),
                        DatePicker::make('until')->label('Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                filled($data['from'] ?? null),
                                fn (Builder $query): Builder => $query->whereDate('assessment_date', '>=', $data['from'])
                            )
                            ->when(
                                filled($data['until'] ?? null),
                                fn (Builder $query): Builder => $query->whereDate('assessment_date', '<=', $data['until'])
                            );
                    }),
                Filter::make('submitted_at_range')
                    ->label('Submitted date')
                    ->form([
                        DatePicker::make('from')->label('From'),
                        DatePicker::make('until')->label('Until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                filled($data['from'] ?? null),
                                fn (Builder $query): Builder => $query->whereDate('submitted_at', '>=', $data['from'])
                            )
                            ->when(
                                filled($data['until'] ?? null),
                                fn (Builder $query): Builder => $query->whereDate('submitted_at', '<=', $data['until'])
                            );
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (SkillGapAssessment $record): bool => $record->isDraft()
                        || (SkillGapAuthorization::isSuperAdmin(auth()->user()) && $record->isSubmitted())),
                ViewAction::make()
                    ->visible(fn (SkillGapAssessment $record): bool => $record->isSubmitted()
                        && !SkillGapAuthorization::isSuperAdmin(auth()->user()))
                    ->url(fn (SkillGapAssessment $record): string => \App\Filament\Resources\SkillGapAssessments\SkillGapAssessmentResource::getUrl('edit', ['record' => $record])),
                Action::make('pdf')
                    ->label('PDF')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('gray')
                    ->url(fn (SkillGapAssessment $record): string => route('skill-gap-assessments.pdf', ['skillGapAssessment' => $record]))
                    ->openUrlInNewTab(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('exportSelectedPdf')
                        ->label('Bulk Export PDF (Selected)')
                        ->icon('heroicon-o-document-duplicate')
                        ->color('success')
                        ->modalHeading('Export Selected Skill Gap Reports (PDF)')
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel('Close')
                        ->modalWidth('xl')
                        ->modalContent(fn (\Illuminate\Database\Eloquent\Collection $records) => view('filament.resources.skill-gap-assessments.modals.bulk-pdf-export', [
                            'queueVendorIds' => [],
                            'availableVendors' => [],
                            'fixedRecordIds' => $records->pluck('id')->all(),
                        ]))
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make()
                        ->visible(fn () => SkillGapAuthorization::canDeleteAssessment(auth()->user())),
                ]),
            ]);
    }
}
