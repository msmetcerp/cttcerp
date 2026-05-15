<?php

namespace App\Filament\Resources\AssetMasters\Schemas;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\KeyValue;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;

class AssetMasterForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Asset Details')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Asset Name')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('e.g. Ceiling Fan, LED Light, Desktop PC'),

                        TextInput::make('type')
                            ->label('Asset Type')
                            ->required()
                            ->maxLength(100)
                            ->placeholder('e.g. Fan, Light, PC, Projector, Whiteboard')
                            ->helperText('This value will appear as a selectable type in Room forms'),

                        TextInput::make('brand')
                            ->maxLength(255)
                            ->placeholder('e.g. Havells, Samsung, HP'),

                        TextInput::make('unit')
                            ->label('Unit of Measurement')
                            ->default('units')
                            ->maxLength(50)
                            ->placeholder('e.g. units, sets, pieces'),

                        Select::make('category_id')
                            ->relationship('category', 'name')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->label('Category'),
                    ]),

                Section::make('Additional Details')
                    ->schema([
                        Textarea::make('description')
                            ->rows(3)
                            ->columnSpanFull(),

                        KeyValue::make('specifications')
                            ->label('Technical Specifications')
                            ->keyLabel('Spec Name')
                            ->valueLabel('Value')
                            ->helperText('e.g. Wattage: 60W, Speed: 3-speed'),
                    ]),
            ]);
    }
}
