<?php

namespace App\Filament\Resources\FormSubmissions\Schemas;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\KeyValue;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;

class FormSubmissionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Submission Metadata')
                    ->columns(2)
                    ->schema([
                        Select::make('form_id')
                            ->relationship('form', 'title')
                            ->disabled(),
                        Select::make('user_id')
                            ->relationship('user', 'name')
                            ->disabled()
                            ->placeholder('Guest Submission'),
                        TextInput::make('created_at')
                            ->label('Submitted At')
                            ->disabled(),
                        TextInput::make('ip_address')
                            ->label('IP Address')
                            ->disabled(),
                    ]),

                Section::make('Responses')
                    ->description('Answers provided by the user.')
                    ->schema(function (?\App\Models\FormSubmission $record) {
                        if (!$record || !$record->form) {
                            return [
                                KeyValue::make('content')->disabled(),
                            ];
                        }
                        
                        $fields = [];
                        foreach ($record->form->fields as $index => $field) {
                            $label = $field['data']['label'] ?? "Question " . ($index + 1);
                            $key = "content.q_" . $index;
                            
                            $fields[] = TextInput::make($key)
                                ->label($label)
                                ->required($field['data']['required'] ?? false);
                        }
                        return $fields;
                    }),
            ]);
    }
}
