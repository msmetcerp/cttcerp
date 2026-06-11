<?php

namespace App\Filament\Resources\VendorEmployees;

use App\Filament\Resources\Concerns\SkillGapSetupResource;
use App\Filament\Resources\VendorEmployees\Pages\CreateVendorEmployee;
use App\Filament\Resources\VendorEmployees\Pages\EditVendorEmployee;
use App\Filament\Resources\VendorEmployees\Pages\ListVendorEmployees;
use App\Filament\Resources\VendorEmployees\Schemas\VendorEmployeeForm;
use App\Filament\Resources\VendorEmployees\Tables\VendorEmployeesTable;
use App\Models\VendorEmployee;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class VendorEmployeeResource extends Resource
{
    use SkillGapSetupResource;

    protected static ?string $model = VendorEmployee::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return VendorEmployeeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return VendorEmployeesTable::configure($table);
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
            'index' => ListVendorEmployees::route('/'),
            'create' => CreateVendorEmployee::route('/create'),
            'edit' => EditVendorEmployee::route('/{record}/edit'),
        ];
    }
}
