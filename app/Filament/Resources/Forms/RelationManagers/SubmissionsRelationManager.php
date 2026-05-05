<?php

namespace App\Filament\Resources\Forms\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;

class SubmissionsRelationManager extends RelationManager
{
    protected static string $relationship = 'submissions';

    protected static ?string $recordTitleAttribute = 'id';

    public function table(Table $table): Table
    {
        $formFields = $this->getOwnerRecord()->fields ?? [];
        $columns = [
            TextColumn::make('created_at')
                ->label('Timestamp')
                ->dateTime()
                ->sortable(),
        ];

        // Dynamically add columns for each question
        foreach ($formFields as $index => $field) {
            $label = $field['data']['label'] ?? "Question " . ($index + 1);
            $key = "q_" . $index;

            $columns[] = TextColumn::make("content.{$key}")
                ->label($label)
                ->wrap()
                ->searchable();
        }

        return $table
            ->columns($columns)
            ->filters([
                //
            ])
            ->headerActions([
                \Filament\Actions\Action::make('export_excel')
                    ->label('Export to Excel')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('success')
                    ->action(function ($livewire) {
                        $form = $livewire->getOwnerRecord();
                        $submissions = $form->submissions;
                        
                        return \Maatwebsite\Excel\Facades\Excel::download(
                            new \App\Exports\FormSubmissionsExport($submissions, $form),
                            "{$form->slug}-responses.xlsx"
                        );
                    }),
            ])
            ->actions([
                \Filament\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                \Filament\Actions\BulkActionGroup::make([
                    \Filament\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
