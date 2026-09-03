<?php

namespace App\Filament\Resources\CmsTeamMembers\Pages;

use App\Filament\Resources\CmsTeamMembers\CmsTeamMemberResource;
use Filament\Resources\Pages\ListRecords;

class ListCmsTeamMembers extends ListRecords
{
    protected static string $resource = CmsTeamMemberResource::class;
}
