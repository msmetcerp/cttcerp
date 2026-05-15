<?php

namespace App\Filament\Resources\AssetMasters;

use App\Filament\Resources\AssetMasters\Pages\CreateAssetMaster;
use App\Filament\Resources\AssetMasters\Pages\EditAssetMaster;
use App\Filament\Resources\AssetMasters\Pages\ListAssetMasters;
use App\Filament\Resources\AssetMasters\Schemas\AssetMasterForm;
use App\Filament\Resources\AssetMasters\Tables\AssetMastersTable;
use App\Models\AssetMaster;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class AssetMasterResource extends Resource
{
    protected static ?string $model = AssetMaster::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static string|\UnitEnum|null $navigationGroup = 'Inventory & Assets';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return AssetMasterForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AssetMastersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAssetMasters::route('/'),
            'create' => CreateAssetMaster::route('/create'),
            'edit' => EditAssetMaster::route('/{record}/edit'),
        ];
    }
}
