<?php

namespace App\Filament\Widgets;

use App\Models\AttendanceTransaction;
use App\Models\AuthenticationLog;
use App\Models\HostelBuilding;
use App\Models\HostelGatePass;
use App\Models\MovementException;
use App\Models\Student;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

class WardenMovementOverviewWidget extends StatsOverviewWidget
{
    protected static ?int $sort = -5;

    protected ?string $heading = 'Hostel Movement & Security Overview';

    protected function getColumns(): int|array|null
    {
        return [
            'default' => 1,
            'sm' => 2,
            'lg' => 3,
            'xl' => 6,
        ];
    }

    public static function canView(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        return $user->hasRole([
            'Super Admin',
            'Admin',
            'super_admin',
            'Director',
            'director',
            'hostel_warden',
            'assistant_warden',
            'attendance_admin',
            'management_principal',
            'security_guard',
        ]);
    }

    protected function getStats(): array
    {
        $user = auth()->user();
        $isScopedWarden = $user && $user->hasRole(['hostel_warden', 'assistant_warden'])
            && ! $user->hasRole(['Super Admin', 'Admin', 'super_admin', 'Director', 'director', 'attendance_admin', 'management_principal']);

        $buildingIds = $isScopedWarden
            ? HostelBuilding::where('warden_id', $user->id)->pluck('id')->all()
            : [];

        $studentBase = Student::query()->whereHas('activeAllocation', function (Builder $q) use ($isScopedWarden, $buildingIds): void {
            if ($isScopedWarden) {
                $q->whereHas('bed.room.floor', fn (Builder $f) => $f->whereIn('building_id', $buildingIds ?: [0]));
            }
        });

        $totalInside = (clone $studentBase)->where('current_movement_status', 'INSIDE')->count();
        $totalOutside = (clone $studentBase)->where('current_movement_status', 'OUTSIDE')->count();

        // Students currently OUTSIDE whose active gate pass is expired OR past building curfew today
        $pastCurfewCount = (clone $studentBase)
            ->where('current_movement_status', 'OUTSIDE')
            ->where(function (Builder $q): void {
                $q->whereHas('gatePasses', fn (Builder $gp) => $gp
                    ->where('status', 'outside')
                    ->where('expected_return_time', '<', now()))
                    ->orWhereHas('movementExceptions', fn (Builder $me) => $me
                        ->where('exception_type', 'MISSING_IN')
                        ->whereIn('status', ['OPEN', 'UNDER_REVIEW']));
            })
            ->count();

        $txBase = AttendanceTransaction::query()
            ->whereDate('occurred_at', today())
            ->when($isScopedWarden, fn (Builder $q) => $q->whereIn('hostel_building_id', $buildingIds ?: [0]));

        $todayIn = (clone $txBase)->where('direction', 'IN')->count();
        $todayOut = (clone $txBase)->where('direction', 'OUT')->count();

        $failedAuths = AuthenticationLog::query()
            ->whereDate('created_at', today())
            ->where('auth_outcome', '!=', 'SUCCESS')
            ->when($isScopedWarden, fn (Builder $q) => $q->whereHas('student.activeAllocation.bed.room.floor', fn (Builder $f) => $f->whereIn('building_id', $buildingIds ?: [0])))
            ->count();

        $openExceptions = MovementException::query()
            ->whereIn('status', ['OPEN', 'UNDER_REVIEW'])
            ->when($isScopedWarden, fn (Builder $q) => $q->whereIn('hostel_building_id', $buildingIds ?: [0]))
            ->count();

        return [
            Stat::make('Total Inside', number_format($totalInside))
                ->description('Residents currently inside')
                ->descriptionIcon('heroicon-m-home')
                ->color('success'),

            Stat::make('Total Outside', number_format($totalOutside))
                ->description('Residents currently out')
                ->descriptionIcon('heroicon-m-arrow-right-on-rectangle')
                ->color('warning'),

            Stat::make('Past Curfew / Overdue', number_format($pastCurfewCount))
                ->description($pastCurfewCount > 0 ? 'Not returned past deadline' : 'Zero overdue returns')
                ->descriptionIcon('heroicon-m-bell-alert')
                ->color($pastCurfewCount > 0 ? 'danger' : 'success'),

            Stat::make("Today's IN / OUT", "{$todayIn} IN / {$todayOut} OUT")
                ->description('Verified movement events today')
                ->descriptionIcon('heroicon-m-arrows-right-left')
                ->color('info'),

            Stat::make('Failed Auth Attempts', number_format($failedAuths))
                ->description('Spoof / mismatch blocks today')
                ->descriptionIcon('heroicon-m-shield-exclamation')
                ->color($failedAuths > 0 ? 'danger' : 'gray'),

            Stat::make('Open Exceptions', number_format($openExceptions))
                ->description($openExceptions > 0 ? 'Requires Warden review' : 'Queue clear')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($openExceptions > 0 ? 'danger' : 'success'),
        ];
    }
}
