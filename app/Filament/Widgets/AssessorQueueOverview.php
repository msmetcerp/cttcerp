<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\MyAssessmentQueue;
use App\Models\VendorSkillGapAssignment;
use App\Support\SkillGapAuthorization;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AssessorQueueOverview extends StatsOverviewWidget
{
    protected static ?int $sort = -10;

    protected ?string $heading = 'Skill gap assessment queue';

    public static function canView(): bool
    {
        $user = auth()->user();

        if (!$user || SkillGapAuthorization::isSuperAdmin($user)) {
            return false;
        }

        return SkillGapAuthorization::hasAssignedAssessments($user);
    }

    protected function getStats(): array
    {
        $userId = auth()->id();
        $base = VendorSkillGapAssignment::query()->where('assessor_id', $userId);

        $all = (clone $base)->count();
        $pending = (clone $base)
            ->where('status', 'released')
            ->whereNull('skill_gap_assessment_id')
            ->count();
        $assessed = (clone $base)
            ->whereNotNull('skill_gap_assessment_id')
            ->count();

        return [
            Stat::make('Assigned vendor employees', $all)
                ->description('Vendor employees assigned to you')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('info')
                ->url(MyAssessmentQueue::getUrl(['activeTab' => 'all'])),
            Stat::make('Pending assessment', $pending)
                ->description($pending > 0 ? 'Click to start assessing' : 'No pending vendor employees')
                ->descriptionIcon('heroicon-m-clock')
                ->color($pending > 0 ? 'warning' : 'gray')
                ->url(MyAssessmentQueue::getUrl(['activeTab' => 'pending'])),
            Stat::make('Assessed', $assessed)
                ->description('Completed by you')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success')
                ->url(MyAssessmentQueue::getUrl(['activeTab' => 'assessed'])),
        ];
    }
}
