<?php

namespace App\Filament\Resources\CmsNotices\Pages;

use App\Filament\Resources\CmsNotices\CmsNoticeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCmsNotice extends EditRecord
{
    protected static string $resource = CmsNoticeResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
