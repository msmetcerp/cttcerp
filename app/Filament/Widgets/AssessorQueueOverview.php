<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\MyAssessmentQueue;
use App\Models\Vendor;
use App\Models\VendorSkillGapAssignment;
use App\Support\SkillGapAuthorization;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AssessorQueueOverview extends StatsOverviewWidget
{
    protected static ?int $sort = -10;

    protected ?string $heading = 'Skill gap assessment overview';

    protected function getColumns(): int|array|null
    {
        return [
            'default' => 1,
            'sm' => 2,
            'md' => 3,
            'xl' => 5,
        ];
    }

    public static function canView(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        return SkillGapAuthorization::isSuperAdmin($user)
            || SkillGapAuthorization::hasAssignedAssessments($user);
    }

    protected function getStats(): array
    {
        $user = auth()->user();
        $isSuperAdmin = SkillGapAuthorization::isSuperAdmin($user);

        if ($isSuperAdmin) {
            $totalVendors = Vendor::count();
            $totalAssignments = VendorSkillGapAssignment::count();
            $totalPending = VendorSkillGapAssignment::query()
                ->where('status', 'released')
                ->whereNull('skill_gap_assessment_id')
                ->count();
            $totalAssessed = VendorSkillGapAssignment::query()
                ->whereNotNull('skill_gap_assessment_id')
                ->count();

            return [
                Stat::make('Admin Profile', '#' . $user->id)
                    ->description($user->name . ' (Super Admin)')
                    ->descriptionIcon('heroicon-m-shield-check')
                    ->color('primary'),
                Stat::make('Total Vendors', (string) $totalVendors)
                    ->description('Partner organizations')
                    ->descriptionIcon('heroicon-m-building-office-2')
                    ->color('info'),
                Stat::make('Total Candidates', number_format($totalAssignments))
                    ->description('Assigned across assessors')
                    ->descriptionIcon('heroicon-m-user-group')
                    ->color('info'),
                Stat::make('Pending Assessment', number_format($totalPending))
                    ->description($totalPending > 0 ? 'Awaiting completion' : 'All completed')
                    ->descriptionIcon('heroicon-m-clock')
                    ->color($totalPending > 0 ? 'warning' : 'gray'),
                Stat::make('Completed Assessed', number_format($totalAssessed))
                    ->description('Total assessments submitted')
                    ->descriptionIcon('heroicon-m-check-circle')
                    ->color('success'),
            ];
        }

        $userId = $user->id;
        $base = VendorSkillGapAssignment::query()->where('assessor_id', $userId);

        $employeeId = $user->employee?->employee_id ?? (string) $user->id;
        $vendorCount = Vendor::query()
            ->whereHas('skillGapAssignments', fn ($q) => $q->where('assessor_id', $userId))
            ->count();

        $all = (clone $base)->count();
        $pending = (clone $base)
            ->where('status', 'released')
            ->whereNull('skill_gap_assessment_id')
            ->count();
        $assessed = (clone $base)
            ->whereNotNull('skill_gap_assessment_id')
            ->count();

        return [
            Stat::make('Assessor ID', '#' . $employeeId)
                ->description($user->name)
                ->descriptionIcon('heroicon-m-identification')
                ->color('primary'),
            Stat::make('Assigned Vendors', (string) $vendorCount)
                ->description($vendorCount === 1 ? '1 vendor organization' : "{$vendorCount} vendor organizations")
                ->descriptionIcon('heroicon-m-building-office-2')
                ->color('info')
                ->url(MyAssessmentQueue::getUrl(['activeTab' => 'all'])),
            Stat::make('Assigned Candidates', number_format($all))
                ->description('Total employees assigned')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('info')
                ->url(MyAssessmentQueue::getUrl(['activeTab' => 'all'])),
            Stat::make('Pending Assessment', number_format($pending))
                ->description($pending > 0 ? 'Click to start assessing' : 'Queue cleared')
                ->descriptionIcon('heroicon-m-clock')
                ->color($pending > 0 ? 'warning' : 'gray')
                ->url(MyAssessmentQueue::getUrl(['activeTab' => 'pending'])),
            Stat::make('Completed Assessed', number_format($assessed))
                ->description('Evaluated by you')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success')
                ->url(MyAssessmentQueue::getUrl(['activeTab' => 'assessed'])),
        ];
    }
}
