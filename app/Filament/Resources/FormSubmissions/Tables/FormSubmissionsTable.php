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
        $columns = [
            TextColumn::make('form.title')
                ->label('Form')
                ->searchable()
                ->sortable()
                ->weight('bold')
                ->color('primary')
                ->visible(fn (\Livewire\Component $livewire) => empty($livewire->activeTab) || $livewire->activeTab === 'all'),
        ];

        // Dynamically add columns for all forms
        try {
            $forms = \App\Models\Form::all();
            foreach ($forms as $form) {
                if (empty($form->fields)) continue;
                
                foreach ($form->fields as $index => $field) {
                    $label = $field['data']['label'] ?? "Question " . ($index + 1);
                    $key = "q_" . $index;

                    $columns[] = TextColumn::make("form_{$form->id}_q_{$index}")
                        ->label(fn (\Livewire\Component $livewire) => ($livewire->activeTab === 'all' || empty($livewire->activeTab)) ? "{$form->title} - {$label}" : $label)
                        ->getStateUsing(function ($record) use ($key) {
                            $data = is_string($record->content) ? json_decode($record->content, true) : $record->content;
                            if (!is_array($data)) return '';
                            $value = $data[$key] ?? '';
                            return is_array($value) ? implode(', ', $value) : $value;
                        })
                        ->visible(fn (\Livewire\Component $livewire) => empty($livewire->activeTab) || $livewire->activeTab === 'all' || $livewire->activeTab === $form->slug)
                        ->wrap()
                        ->limit(50)
                        ->toggleable();
                }
            }
        } catch (\Exception $e) {
            // Ignore during migrations or initial setup
        }

        // Add standard columns at the end
        $columns[] = TextColumn::make('user.name')
            ->label('Submitted By')
            ->default('Guest User')
            ->badge()
            ->color('gray')
            ->searchable();

        $columns[] = TextColumn::make('created_at')
            ->label('Date')
            ->dateTime()
            ->sortable()
            ->description(fn ($record) => $record->created_at->diffForHumans())
            ->toggleable();

        return $table
            ->columns($columns)
            ->filters([
                SelectFilter::make('form_id')
                    ->label('Filter by Form')
                    ->relationship('form', 'title')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->bulkActions([
                \Filament\Actions\BulkActionGroup::make([
                    \Filament\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
