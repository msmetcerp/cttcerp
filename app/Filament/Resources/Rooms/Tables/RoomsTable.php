<?php

namespace App\Filament\Resources\Rooms\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RoomsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('centre.name')
                    ->label('Centre')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('primary'),

                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('code')
                    ->searchable()
                    ->badge()
                    ->color('gray'),

                TextColumn::make('type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'lab'          => 'warning',
                        'classroom'    => 'success',
                        'seminar_hall' => 'info',
                        default        => 'gray',
                    }),

                TextColumn::make('capacity')
                    ->label('Seats')
                    ->sortable(),

                TextColumn::make('pc_count')
                    ->label('PCs')
                    ->sortable(),

                TextColumn::make('labIncharges.user.name')
                    ->label('Lab Incharges')
                    ->listWithLineBreaks()
                    ->limitList(2)
                    ->expandableLimitedList(),

                TextColumn::make('mainFaculties.user.name')
                    ->label('Main Faculty')
                    ->listWithLineBreaks()
                    ->limitList(2)
                    ->expandableLimitedList(),

                TextColumn::make('assistantFaculties.user.name')
                    ->label('Asst. Faculty')
                    ->listWithLineBreaks()
                    ->limitList(2)
                    ->expandableLimitedList(),

                IconColumn::make('has_ac')
                    ->label('AC')
                    ->boolean(),

                IconColumn::make('has_projector')
                    ->label('Projector')
                    ->boolean(),
            ])
            ->filters([])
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
