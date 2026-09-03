<?php

namespace App\Filament\Resources\CmsGalleryAlbums\Pages;

use App\Filament\Resources\CmsGalleryAlbums\CmsGalleryAlbumResource;
use Filament\Resources\Pages\ListRecords;

class ListCmsGalleryAlbums extends ListRecords
{
    protected static string $resource = CmsGalleryAlbumResource::class;
}
