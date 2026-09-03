<?php

namespace App\Filament\Resources\CmsEnquiries\Pages;

use App\Filament\Resources\CmsEnquiries\CmsEnquiryResource;
use Filament\Resources\Pages\ListRecords;

class ListCmsEnquiries extends ListRecords
{
    protected static string $resource = CmsEnquiryResource::class;
}
