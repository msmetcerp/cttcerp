<?php

namespace App\Filament\Resources\SkillGapAssessments\Tables;

use App\Models\SkillGapAssessment;
use App\Models\Vendor;
use App\Support\SkillGapAuthorization;
use Illuminate\Database\Eloquent\Builder;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SkillGapAssessmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('submitted_at', 'desc')
            ->columns([
                TextColumn::make('vendorEmployee.name')
                    ->label('Employee')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('vendorEmployee.vendor.name')
                    ->label('Vendor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('vendorEmployee.jobRole.name')
                    ->label('Job role')
                    ->placeholder('—'),
                TextColumn::make('assessment_date')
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
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['value'] ?? null),
                        fn (Builder $query): Builder => $query->whereHas(
                            'vendorEmployee',
                            fn (Builder $employeeQuery): Builder => $employeeQuery->where('vendor_id', $data['value']),
                        ),
                    ))
                    ->visible(fn (): bool => SkillGapAuthorization::isSuperAdmin(auth()->user())),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (SkillGapAssessment $record): bool => $record->isDraft()
                        || (SkillGapAuthorization::isSuperAdmin(auth()->user()) && $record->isSubmitted())),
                ViewAction::make()
                    ->visible(fn (SkillGapAssessment $record): bool => $record->isSubmitted()
                        && !SkillGapAuthorization::isSuperAdmin(auth()->user()))
                    ->url(fn (SkillGapAssessment $record): string => \App\Filament\Resources\SkillGapAssessments\SkillGapAssessmentResource::getUrl('edit', ['record' => $record])),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->visible(fn () => SkillGapAuthorization::isSuperAdmin(auth()->user())),
                ]),
            ]);
    }
}
