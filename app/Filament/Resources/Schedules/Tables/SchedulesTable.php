<?php

namespace App\Filament\Resources\Schedules\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SchedulesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('day_of_week')
                    ->sortable()
                    ->badge(),
                TextColumn::make('timeSlot.name')
                    ->label('Time Slot')
                    ->sortable(),
                TextColumn::make('batch')
                    ->label('Batch/Section')
                    ->badge()
                    ->color('info')
                    ->searchable(),
                TextColumn::make('subject.name')
                    ->label('Subject')
                    ->searchable(),
                TextColumn::make('faculty.user.name')
                    ->label('Faculty')
                    ->searchable(),
                TextColumn::make('room.name')
                    ->label('Room')
                    ->searchable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
