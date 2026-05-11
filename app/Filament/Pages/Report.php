<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class Report extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static ?string $title = 'Reports';

    public static function getNavigationLabel(): string
    {
        return 'Reports';
    }

    public function getView(): string
    {
        return 'filament.pages.report';
    }

    public function getReportTypes(): array
    {
        return [
            [
                'id' => 'cttc-capacity-planning',
                'name' => 'CTTC Capacity Planning',
                'description' => 'Analyze capacity planning and resource utilization',
                'icon' => 'chart-bar',
                'route' => 'filament.admin.pages.cttc-capacity-planning-report',
            ],
            [
                'id' => 'employee-report',
                'name' => 'Employee Report',
                'description' => 'Generate employee-related reports and analytics',
                'icon' => 'users',
                'route' => '#',
            ],
            [
                'id' => 'attendance-report',
                'name' => 'Attendance Report',
                'description' => 'View attendance tracking and statistics',
                'icon' => 'calendar',
                'route' => '#',
            ],
            [
                'id' => 'form-report',
                'name' => 'Form Report',
                'description' => 'Analyze form submissions and responses',
                'icon' => 'document-text',
                'route' => '#',
            ],
        ];
    }
}
