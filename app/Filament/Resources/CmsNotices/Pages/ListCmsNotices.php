<?php

namespace App\Filament\Resources\CmsNotices\Pages;

use App\Filament\Resources\CmsNotices\CmsNoticeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCmsNotices extends ListRecords
{
    protected static string $resource = CmsNoticeResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
