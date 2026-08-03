<?php

namespace App\Filament\Resources\VendorEmployees\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class VendorEmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                \Filament\Forms\Components\Select::make('vendor_id')
                    ->relationship('vendor', 'name')
                    ->required(),
                \Filament\Forms\Components\Select::make('job_role_id')
                    ->relationship('jobRole', 'name')
                    ->default(null),
                TextInput::make('employee_ref_no')
                    ->label('Employee ID')
                    ->required()
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: fn ($rule, $get) => $rule->where('vendor_id', $get('vendor_id')),
                    )
                    ->validationMessages([
                        'unique' => 'This Employee ID already exists for this vendor.',
                    ]),
                TextInput::make('name')
                    ->required(),
                TextInput::make('gate_pass_no')
                    ->default(null),
                TextInput::make('gender')
                    ->default(null),
                TextInput::make('basic_qualification')
                    ->default(null),
                TextInput::make('grade')
                    ->default(null),
                TextInput::make('plant_area_location')
                    ->default(null),
                TextInput::make('department')
                    ->default(null),
                TextInput::make('designation')
                    ->default(null),
                TextInput::make('trade')
                    ->default(null),
                TextInput::make('id_type')
                    ->default(null),
                TextInput::make('id_proof_no')
                    ->default(null),
                TextInput::make('phone_number')
                    ->tel()
                    ->default(null),
                Textarea::make('address')
                    ->default(null)
                    ->columnSpanFull(),
                \Filament\Forms\Components\FileUpload::make('photo_path')
                    ->image()
                    ->disk('public')
                    ->directory('employee-photos')
                    ->visibility('public')
                    ->imagePreviewHeight('120')
                    ->loadingIndicatorPosition('center')
                    ->panelLayout('integrated')
                    ->default(null),
            ]);
    }
}
