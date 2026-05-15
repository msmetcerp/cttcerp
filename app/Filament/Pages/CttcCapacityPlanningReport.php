<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
class CttcCapacityPlanningReport extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|\UnitEnum|null $navigationGroup = 'Reports';

    protected static ?string $title = 'CTTC Capacity Planning';

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationLabel(): string
    {
        return 'CTTC Capacity Planning';
    }

    public function getView(): string
    {
        return 'filament.pages.cttc-capacity-planning';
    }

    public function getReportHeaders(): array
    {
        return [
            'department' => 'Department',
            'total_capacity' => 'Total Capacity',
            'current_utilization' => 'Current Utilization',
            'available_capacity' => 'Available Capacity',
            'utilization_rate' => 'Utilization Rate (%)',
            'status' => 'Status',
        ];
    }

    public function getViewData(): array
    {
        $form = \App\Models\Form::where('slug', 'cttc-capacity-planning')->first();
        $submissions = collect();
        if ($form) {
            $submissions = $form->submissions()->latest()->get();
        }
        return [
            'form' => $form,
            'submissions' => $submissions,
        ];
    }
}
