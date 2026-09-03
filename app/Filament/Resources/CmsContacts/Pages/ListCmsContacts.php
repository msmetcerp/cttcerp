<?php

namespace App\Filament\Resources\CmsContacts\Pages;

use App\Filament\Resources\CmsContacts\CmsContactResource;
use Filament\Resources\Pages\ListRecords;

class ListCmsContacts extends ListRecords
{
    protected static string $resource = CmsContactResource::class;
}
