<?php

namespace App\Filament\Resources\VendorEmployees\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class VendorEmployeesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('vendor.name')
                    ->label('Vendor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('jobRole.name')
                    ->label('Job Role')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('employee_ref_no')
                    ->searchable(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('gate_pass_no')
                    ->searchable(),
                TextColumn::make('gender')
                    ->searchable(),
                TextColumn::make('basic_qualification')
                    ->searchable(),
                TextColumn::make('grade')
                    ->searchable(),
                TextColumn::make('plant_area_location')
                    ->searchable(),
                TextColumn::make('department')
                    ->searchable(),
                TextColumn::make('designation')
                    ->searchable(),
                TextColumn::make('trade')
                    ->searchable(),
                TextColumn::make('id_type')
                    ->searchable(),
                TextColumn::make('id_proof_no')
                    ->searchable(),
                TextColumn::make('phone_number')
                    ->searchable(),
                TextColumn::make('photo_path')
                    ->searchable(),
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
