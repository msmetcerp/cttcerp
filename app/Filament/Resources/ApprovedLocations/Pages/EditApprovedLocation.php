<?php

namespace App\Filament\Resources\ApprovedLocations\Pages;

use App\Filament\Resources\ApprovedLocationResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditApprovedLocation extends EditRecord
{
    protected static string $resource = ApprovedLocationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
