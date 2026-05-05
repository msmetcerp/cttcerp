<?php

namespace App\Filament\Resources\FormSubmissions\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables;

class FormSubmissionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('form.title')
                    ->label('Form')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->color('primary'),
                
                TextColumn::make('content')
                    ->label('Response Summary')
                    ->formatStateUsing(function ($state) {
                        if (!$state) return 'No data';
                        
                        // If it's a string, try to decode it
                        if (is_string($state)) {
                            $state = json_decode($state, true);
                        }

                        if (!is_array($state)) return 'Invalid data';

                        $summary = [];
                        foreach ($state as $key => $value) {
                            if (is_array($value)) $value = implode(', ', $value);
                            $summary[] = $value;
                            if (count($summary) >= 3) break;
                        }
                        return implode(' | ', $summary) . (count($state) > 3 ? '...' : '');
                    })
                    ->wrap()
                    ->limit(50),

                TextColumn::make('user.name')
                    ->label('Submitted By')
                    ->default('Guest User')
                    ->badge()
                    ->color('gray')
                    ->searchable(),

                TextColumn::make('created_at')
                    ->label('Submission Date')
                    ->dateTime()
                    ->sortable()
                    ->description(fn ($record) => $record->created_at->diffForHumans()),
            ])
            ->filters([
                SelectFilter::make('form_id')
                    ->label('Filter by Form')
                    ->relationship('form', 'title')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                ViewAction::make(),
                \Filament\Actions\Action::make('go_to_spreadsheet')
                    ->label('Spreadsheet View')
                    ->icon('heroicon-o-table-cells')
                    ->color('success')
                    ->url(fn ($record) => "/admin/forms/{$record->form_id}/edit?activeRelationManager=0"),
            ])
            ->bulkActions([
                \Filament\Actions\BulkActionGroup::make([
                    \Filament\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
