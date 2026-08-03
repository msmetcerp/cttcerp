<?php

namespace App\Filament\Resources\Centres\Pages;

use App\Filament\Resources\Centres\CentreResource;
use App\Filament\Widgets\CurrentAnnouncementsWidget;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCentres extends ListRecords
{
    protected static string $resource = CentreResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('live_announcements')
                ->label('Live announcements')
                ->icon('heroicon-o-tv')
                ->color('gray')
                ->url(route('public.announcements'))
                ->openUrlInNewTab(),
            CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            CurrentAnnouncementsWidget::class,
        ];
    }
}
