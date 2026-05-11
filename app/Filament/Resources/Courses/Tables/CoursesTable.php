<?php

namespace App\Filament\Resources\Courses\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;

use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;

class CoursesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ToggleColumn::make('is_active')
                    ->label('Show/Hide'),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('course_type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'LT' => 'danger',
                        'MT' => 'warning',
                        'ST' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('code')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('short_code')
                    ->searchable(),
                TextColumn::make('duration_days')
                    ->label('Days')
                    ->sortable(),
                TextColumn::make('modules_count')
                    ->counts('modules')
                    ->label('Modules')
                    ->badge(),
                TextColumn::make('coordinators.name')
                    ->label('Coordinators')
                    ->listWithLineBreaks()
                    ->bulleted(),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Visibility Status')
                    ->placeholder('All Courses')
                    ->trueLabel('Visible Only')
                    ->falseLabel('Hidden Only'),
            ])
            ->actions([
                EditAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
