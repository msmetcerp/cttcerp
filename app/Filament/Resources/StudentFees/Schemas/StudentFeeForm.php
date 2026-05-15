<?php

namespace App\Filament\Resources\StudentFees\Schemas;

use Filament\Schemas\Schema;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;

class StudentFeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('student_id')
                    ->relationship('student.user', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),
                Select::make('fee_type_id')
                    ->relationship('feeType', 'name')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->live()
                    ->afterStateUpdated(fn ($state, $set) => $set('amount', \App\Models\FeeType::find($state)?->default_amount ?? 0)),
                TextInput::make('amount')
                    ->numeric()
                    ->required()
                    ->prefix('$'),
                TextInput::make('paid_amount')
                    ->numeric()
                    ->default(0)
                    ->prefix('$'),
                DatePicker::make('due_date')
                    ->required(),
                Select::make('status')
                    ->options([
                        'unpaid' => 'Unpaid',
                        'partially_paid' => 'Partially Paid',
                        'paid' => 'Paid',
                    ])
                    ->required()
                    ->default('unpaid'),
            ]);
    }
}
