<?php

namespace App\Filament\Widgets;

use App\Support\CurrentAnnouncementBoard;
use Filament\Widgets\Widget;

class CurrentAnnouncementsWidget extends Widget
{
    protected static bool $isDiscovered = false;

    protected string $view = 'filament.widgets.current-announcements';

    protected int|string|array $columnSpan = 'full';

    public ?int $centreId = null;

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $entries = CurrentAnnouncementBoard::currentEntries($this->centreId, announcementEnabledOnly: true);
        $boardUrl = route('public.announcements', array_filter([
            'centre_id' => $this->centreId,
        ]));

        return [
            'entries' => $entries,
            'boardUrl' => $boardUrl,
            'centreId' => $this->centreId,
            'heading' => $this->centreId
                ? 'Current announcements'
                : 'Current announcements (enabled centres)',
        ];
    }
}
