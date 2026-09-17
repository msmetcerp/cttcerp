<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\MyAssessmentQueue;
use App\Models\Vendor;
use App\Models\VendorSkillGapAssignment;
use App\Support\SkillGapAuthorization;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Attributes\On;

class AssessorQueueOverview extends StatsOverviewWidget
{
    protected static ?int $sort = -10;

    protected ?string $heading = 'Skill gap assessment overview';

    protected $listeners = ['vendor-scope-changed' => '$refresh'];

    #[On('vendor-scope-changed')]
    public function refreshScope(): void
    {
        // Re-renders widget with updated session vendor scope
    }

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
            || SkillGapAuthorization::canAssess($user)
            || SkillGapAuthorization::hasAssignedAssessments($user);
    }

    protected function getStats(): array
    {
        $user = auth()->user();
        $isSuperAdmin = SkillGapAuthorization::isSuperAdmin($user);
        $activeVendorIds = session('sga.active_vendor_ids', []);
        $hasVendorFilter = session('sga.scope_confirmed', false) && is_array($activeVendorIds) && !empty($activeVendorIds);

        if ($isSuperAdmin) {
            $totalVendors = $hasVendorFilter
                ? count($activeVendorIds)
                : Vendor::count();

            $assignmentQuery = VendorSkillGapAssignment::query();
            if ($hasVendorFilter) {
                $assignmentQuery->whereIn('vendor_id', $activeVendorIds);
            }

            $totalAssignments = (clone $assignmentQuery)->count();
            $totalPending = (clone $assignmentQuery)
                ->where('status', 'released')
                ->whereNull('skill_gap_assessment_id')
                ->count();
            $totalAssessed = (clone $assignmentQuery)
                ->whereNotNull('skill_gap_assessment_id')
                ->count();

            $vendorDesc = $hasVendorFilter
                ? ($totalVendors === 1 ? 'Selected vendor' : "{$totalVendors} selected vendors")
                : 'Partner organizations';

            $candidateDesc = $hasVendorFilter
                ? 'Assigned to selected vendor(s)'
                : 'Assigned across assessors';

            return [
                Stat::make('Admin Profile', '#' . $user->id)
                    ->description($user->name . ' (Super Admin)')
                    ->descriptionIcon('heroicon-m-shield-check')
                    ->color('primary'),
                Stat::make('Total Vendors', (string) $totalVendors)
                    ->description($vendorDesc)
                    ->descriptionIcon('heroicon-m-building-office-2')
                    ->color('info'),
                Stat::make('Total Candidates', number_format($totalAssignments))
                    ->description($candidateDesc)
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
        if ($hasVendorFilter) {
            $base->whereIn('vendor_id', $activeVendorIds);
        }

        $employeeId = $user->employee?->employee_id ?? (string) $user->id;
        $vendorQuery = Vendor::query()
            ->whereHas('skillGapAssignments', fn ($q) => $q->where('assessor_id', $userId));
        if ($hasVendorFilter) {
            $vendorQuery->whereIn('id', $activeVendorIds);
        }
        $vendorCount = $vendorQuery->count();

        $all = (clone $base)->count();
        $pending = (clone $base)
            ->where('status', 'released')
            ->whereNull('skill_gap_assessment_id')
            ->count();
        $assessed = (clone $base)
            ->whereNotNull('skill_gap_assessment_id')
            ->count();

        $vendorUrlParams = ['activeTab' => 'all'];
        if ($hasVendorFilter && count($activeVendorIds) === 1) {
            $vendorUrlParams['vendor_id'] = $activeVendorIds[0];
        }

        return [
            Stat::make('Assessor ID', '#' . $employeeId)
                ->description($user->name)
                ->descriptionIcon('heroicon-m-identification')
                ->color('primary'),
            Stat::make('Assigned Vendors', (string) $vendorCount)
                ->description($vendorCount === 1 ? '1 vendor organization' : "{$vendorCount} vendor organizations")
                ->descriptionIcon('heroicon-m-building-office-2')
                ->color('info')
                ->url(MyAssessmentQueue::getUrl($vendorUrlParams)),
            Stat::make('Assigned Candidates', number_format($all))
                ->description($hasVendorFilter ? 'Candidates in selected scope' : 'Total employees assigned')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('info')
                ->url(MyAssessmentQueue::getUrl($vendorUrlParams)),
            Stat::make('Pending Assessment', number_format($pending))
                ->description($pending > 0 ? 'Click to start assessing' : 'Queue cleared')
                ->descriptionIcon('heroicon-m-clock')
                ->color($pending > 0 ? 'warning' : 'gray')
                ->url(MyAssessmentQueue::getUrl(array_merge($vendorUrlParams, ['activeTab' => 'pending']))),
            Stat::make('Completed Assessed', number_format($assessed))
                ->description('Evaluated by you')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success')
                ->url(MyAssessmentQueue::getUrl(array_merge($vendorUrlParams, ['activeTab' => 'assessed']))),
        ];
    }
}
