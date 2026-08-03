<?php

namespace App\Filament\Resources\Centres\Pages;

use App\Filament\Resources\Centres\CentreResource;
use App\Filament\Widgets\CurrentAnnouncementsWidget;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCentre extends EditRecord
{
    protected static string $resource = CentreResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('live_announcements')
                ->label('Live announcements')
                ->icon('heroicon-o-tv')
                ->color('gray')
                ->url(fn (): string => route('public.announcements', ['centre_id' => $this->record->id]))
                ->openUrlInNewTab()
                ->visible(fn (): bool => (bool) $this->record->show_on_announcement),
            DeleteAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        if (! $this->record->show_on_announcement) {
            return [];
        }

        return [
            CurrentAnnouncementsWidget::make([
                'centreId' => $this->record->id,
            ]),
        ];
    }
}
