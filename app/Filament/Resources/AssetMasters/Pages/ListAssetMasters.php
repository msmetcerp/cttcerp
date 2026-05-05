<?php

namespace App\Filament\Resources\AssetMasters\Pages;

use App\Filament\Resources\AssetMasters\AssetMasterResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAssetMasters extends ListRecords
{
    protected static string $resource = AssetMasterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
