<?php

namespace App\Filament\Resources\CmsVideos\Pages;

use App\Filament\Resources\CmsVideos\CmsVideoResource;
use Filament\Resources\Pages\ListRecords;

class ListCmsVideos extends ListRecords
{
    protected static string $resource = CmsVideoResource::class;
}
