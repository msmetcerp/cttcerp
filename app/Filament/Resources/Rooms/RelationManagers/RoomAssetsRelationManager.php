<?php

namespace App\Filament\Resources\Rooms\RelationManagers;

use Filament\Actions\AssociateAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DissociateAction;
use Filament\Actions\DissociateBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RoomAssetsRelationManager extends RelationManager
{
    protected static string $relationship = 'roomAssets';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('asset_master_id')
                    ->relationship('assetMaster', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),
                TextInput::make('quantity')
                    ->numeric()
                    ->default(1)
                    ->required(),
                Select::make('condition')
                    ->options([
                        'good' => 'Good',
                        'fair' => 'Fair',
                        'poor' => 'Poor',
                        'broken' => 'Broken',
                    ])
                    ->default('good')
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('assetMaster.name')
            ->columns([
                TextColumn::make('assetMaster.name')
                    ->label('Asset')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('assetMaster.category')
                    ->label('Category')
                    ->badge(),
                TextColumn::make('quantity')
                    ->sortable(),
                TextColumn::make('condition')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'good' => 'success',
                        'fair' => 'warning',
                        'poor' => 'danger',
                        'broken' => 'gray',
                    }),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make(),
                // AssociateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                // DissociateAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // DissociateBulkAction::make(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
