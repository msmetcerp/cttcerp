<?php

namespace App\Filament\Resources\Forms\Schemas;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\View;

class FormForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1) // Force entire form to ONE column
            ->components([
                Section::make()
                    ->schema([
                        // Purple Stripe Injection
                        View::make('filament.forms.components.purple-stripe')
                            ->viewData([
                                'html' => '<div style="height: 10px; background: #673ab7; margin: -24px -24px 20px -24px; border-radius: 8px 8px 0 0;"></div>'
                            ]),

                        TextInput::make('title')
                            ->placeholder('Untitled form')
                            ->hiddenLabel()
                            ->required()
                            ->extraInputAttributes([
                                'style' => 'font-size: 2.2rem; font-weight: 500; border: none; border-bottom: 2px solid transparent; background: transparent; padding: 0; box-shadow: none !important; margin-bottom: 10px;',
                                'onfocus' => 'this.style.borderBottom="2px solid #673ab7"',
                                'onblur' => 'this.style.borderBottom="2px solid transparent"'
                            ])
                            ->maxLength(255),
                        
                        Textarea::make('description')
                            ->placeholder('Form description')
                            ->hiddenLabel()
                            ->rows(1)
                            ->autosize()
                            ->extraInputAttributes([
                                'style' => 'font-size: 1rem; border: none; border-bottom: 1px solid transparent; background: transparent; padding: 0; box-shadow: none !important;',
                                'onfocus' => 'this.style.borderBottom="1px solid #ddd"',
                                'onblur' => 'this.style.borderBottom="1px solid transparent"'
                            ])
                            ->maxLength(1000),
                    ]),

                Section::make('Configuration')
                    ->description('Sharing and Status Settings')
                    ->collapsed()
                    ->icon('heroicon-o-cog-6-tooth')
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Accepting Responses')
                            ->default(true),
                        TextInput::make('slug')
                            ->label('Public URL Slug')
                            ->prefix('/f/'),
                    ]),

                Section::make('Questions')
                    ->schema([
                        Builder::make('fields')
                            ->hiddenLabel()
                            ->blocks([
                                Builder\Block::make('text_input')
                                    ->label('Short Answer')
                                    ->icon('heroicon-o-chat-bubble-bottom-center-text')
                                    ->schema([
                                        TextInput::make('label')
                                            ->label('Question')
                                            ->placeholder('Enter your question here')
                                            ->required(),
                                        Grid::make(2)
                                            ->schema([
                                                TextInput::make('placeholder')
                                                    ->label('Hint text (optional)'),
                                                Toggle::make('required')
                                                    ->label('Required field')
                                                    ->inline(false),
                                            ]),
                                    ]),
                                
                                Builder\Block::make('textarea')
                                    ->label('Paragraph')
                                    ->icon('heroicon-o-bars-3-bottom-left')
                                    ->schema([
                                        TextInput::make('label')
                                            ->label('Question')
                                            ->required(),
                                        Grid::make(2)
                                            ->schema([
                                                TextInput::make('placeholder'),
                                                Toggle::make('required')
                                                    ->label('Required field')
                                                    ->inline(false),
                                            ]),
                                    ]),

                                Builder\Block::make('multiple_choice')
                                    ->label('Multiple Choice')
                                    ->icon('heroicon-o-list-bullet')
                                    ->schema([
                                        TextInput::make('label')
                                            ->label('Question')
                                            ->required(),
                                        Repeater::make('options')
                                            ->label('Options')
                                            ->schema([
                                                TextInput::make('option')->required()->placeholder('Option text'),
                                            ])
                                            ->reorderable()
                                            ->addActionLabel('Add Option')
                                            ->grid(1),
                                        Toggle::make('required'),
                                    ]),

                                Builder\Block::make('checkboxes')
                                    ->label('Checkboxes')
                                    ->icon('heroicon-o-check-circle')
                                    ->schema([
                                        TextInput::make('label')
                                            ->label('Question')
                                            ->required(),
                                        Repeater::make('options')
                                            ->label('Options')
                                            ->schema([
                                                TextInput::make('option')->required()->placeholder('Option text'),
                                            ])
                                            ->reorderable()
                                            ->addActionLabel('Add Option')
                                            ->grid(1),
                                        Toggle::make('required'),
                                    ]),

                                Builder\Block::make('dropdown')
                                    ->label('Dropdown')
                                    ->icon('heroicon-o-chevron-down')
                                    ->schema([
                                        TextInput::make('label')
                                            ->label('Question')
                                            ->required(),
                                        Repeater::make('options')
                                            ->label('Options')
                                            ->schema([
                                                TextInput::make('option')->required()->placeholder('Option text'),
                                            ])
                                            ->reorderable()
                                            ->addActionLabel('Add Option')
                                            ->grid(1),
                                        Toggle::make('required'),
                                    ]),

                                Builder\Block::make('date')
                                    ->label('Date')
                                    ->icon('heroicon-o-calendar')
                                    ->schema([
                                        TextInput::make('label')
                                            ->label('Question')
                                            ->required(),
                                        Toggle::make('required')
                                            ->label('Required field')
                                            ->inline(false),
                                    ]),
                            ])
                            ->addActionLabel('Add Question')
                            ->collapsible()
                            ->blockNumbers(false),
                    ]),
            ]);
    }
}
