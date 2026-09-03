<?php

namespace App\Filament\Resources\CmsNotices\Pages;

use App\Filament\Resources\CmsNotices\CmsNoticeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCmsNotice extends CreateRecord
{
    protected static string $resource = CmsNoticeResource::class;
}
