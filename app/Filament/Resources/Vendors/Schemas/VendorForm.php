<?php

namespace App\Filament\Resources\Vendors\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class VendorForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                \Filament\Forms\Components\TagsInput::make('partner_names')
                    ->label('Partner Names')
                    ->placeholder('Add partners...')
                    ->default([]),
                TextInput::make('type')
                    ->default(null),
                \Filament\Forms\Components\FileUpload::make('logo_path')
                    ->image()
                    ->disk('public')
                    ->directory('vendor-logos')
                    ->visibility('public')
                    ->imagePreviewHeight('120')
                    ->loadingIndicatorPosition('center')
                    ->panelLayout('integrated')
                    ->default(null),
                \Filament\Forms\Components\Select::make('certificate_template')
                    ->options([
                        'default' => 'Default Template',
                        'vedanta' => 'Vedanta Template',
                    ])
                    ->default('default'),
                Textarea::make('address')
                    ->default(null)
                    ->columnSpanFull(),
            ]);
    }
}
