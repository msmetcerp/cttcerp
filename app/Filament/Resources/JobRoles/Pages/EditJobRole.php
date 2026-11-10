<?php

namespace App\Filament\Resources\JobRoles\Pages;

use App\Filament\Resources\JobRoles\Actions\CopyJobRoleAction;
use App\Filament\Resources\JobRoles\JobRoleResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class EditJobRole extends EditRecord
{
    protected static string $resource = JobRoleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CopyJobRoleAction::make(),
            DeleteAction::make(),
        ];
    }

    public function content(Schema $schema): Schema
    {
        $wiringBoard = View::make('filament.resources.job-roles.components.skill-gap-wiring-board');

        if ($this->hasCombinedRelationManagerTabsWithContent()) {
            return $schema->components([
                $wiringBoard,
                $this->getRelationManagersContentComponent(),
            ]);
        }

        return $schema->components([
            $wiringBoard,
            $this->getFormContentComponent(),
            $this->getRelationManagersContentComponent(),
        ]);
    }
}
