<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class FormSubmissionOverview extends StatsOverviewWidget
{
    protected static bool $isDiscovered = false;

    protected function getStats(): array
    {
        return [
            Stat::make('Total Forms', \App\Models\Form::count())
                ->description('Total created forms')
                ->descriptionIcon('heroicon-m-document-text')
                ->color('info'),
            Stat::make('Total Submissions', \App\Models\FormSubmission::count())
                ->description('Total responses received')
                ->descriptionIcon('heroicon-m-chat-bubble-left-right')
                ->color('success'),
            Stat::make('Recent (24h)', \App\Models\FormSubmission::where('created_at', '>=', now()->subDay())->count())
                ->description('Submissions in last 24 hours')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),
        ];
    }
}
