<?php

namespace App\Filament\Resources\AssetMasters\Pages;

use App\Filament\Resources\AssetMasters\AssetMasterResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditAssetMaster extends EditRecord
{
    protected static string $resource = AssetMasterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
