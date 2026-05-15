<?php

namespace App\Filament\Resources\Centres\RelationManagers;

use App\Models\Employee;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\CreateAction;

class RoomsRelationManager extends RelationManager
{
    protected static string $relationship = 'rooms';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Room Details')
                ->columns(2)
                ->schema([
                    TextInput::make('name')->required()->maxLength(255),
                    TextInput::make('code')->required()->unique(ignoreRecord: true)->maxLength(50),
                    Select::make('type')
                        ->options([
                            'classroom' => 'Classroom',
                            'lab' => 'Lab',
                            'seminar_hall' => 'Seminar Hall',
                            'other' => 'Other',
                        ])
                        ->required(),
                    TextInput::make('capacity')->numeric()->default(30),
                    TextInput::make('pc_count')->label('PC Count')->numeric()->default(0),
                    Toggle::make('has_ac')->label('Air Conditioned'),
                    Toggle::make('has_projector')->label('Has Projector'),
                ]),

            Section::make('Lab Incharges')
                ->schema([
                    Select::make('labIncharges')
                        ->label('Lab Incharges')
                        ->relationship('labIncharges', 'id')
                        ->getOptionLabelFromRecordUsing(fn ($record) => $record->user?->name ?? "Employee #{$record->id}")
                        ->multiple()
                        ->preload()
                        ->searchable(),
                ]),

            Section::make('Main Faculties')
                ->schema([
                    Select::make('mainFaculties')
                        ->label('Main Faculties')
                        ->relationship('mainFaculties', 'id')
                        ->getOptionLabelFromRecordUsing(fn ($record) => $record->user?->name ?? "Employee #{$record->id}")
                        ->multiple()
                        ->preload()
                        ->searchable(),
                ]),

            Section::make('Assistant Faculties')
                ->schema([
                    Select::make('assistantFaculties')
                        ->label('Assistant Faculties')
                        ->relationship('assistantFaculties', 'id')
                        ->getOptionLabelFromRecordUsing(fn ($record) => $record->user?->name ?? "Employee #{$record->id}")
                        ->multiple()
                        ->preload()
                        ->searchable(),
                ]),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('code')->badge()->color('primary'),
                TextColumn::make('type')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'lab' => 'warning',
                        'classroom' => 'success',
                        'seminar_hall' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('capacity')->label('Capacity'),
                TextColumn::make('labIncharges.user.name')
                    ->label('Lab Incharges')
                    ->listWithLineBreaks()
                    ->limitList(2),
                TextColumn::make('mainFaculties.user.name')
                    ->label('Main Faculty')
                    ->listWithLineBreaks()
                    ->limitList(2),
                IconColumn::make('has_ac')->boolean()->label('AC'),
                IconColumn::make('has_projector')->boolean()->label('Projector'),
            ])
            ->filters([])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make()])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }
}
