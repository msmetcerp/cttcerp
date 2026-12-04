<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\AttendanceDeviceResource;
use App\Models\AttendanceDevice;
use App\Models\AttendanceTransaction;
use App\Models\MovementException;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class DeviceHealthWidget extends TableWidget
{
    protected static ?int $sort = -4;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Desk Kiosk Heartbeats & Offline Queue Health';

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
        ]);
    }

    public function table(Table $table): Table
    {
        $user = auth()->user();
        $isScopedWarden = $user && $user->hasRole(['hostel_warden', 'assistant_warden'])
            && ! $user->hasRole(['Super Admin', 'Admin', 'super_admin', 'Director', 'director', 'attendance_admin', 'management_principal']);

        return $table
            ->query(
                AttendanceDevice::query()
                    ->with(['hostelBuilding'])
                    ->whereIn('device_type', ['WARDEN_DESK_PC', 'WARDEN_TABLET'])
                    ->when($isScopedWarden, fn (Builder $q) => $q->whereHas('hostelBuilding', fn (Builder $b) => $b->where('warden_id', $user->id)))
                    ->orderBy('device_name')
            )
            ->columns([
                TextColumn::make('device_name')
                    ->label('Desk Terminal')
                    ->weight('bold')
                    ->searchable(),

                TextColumn::make('hostelBuilding.name')
                    ->label('Hostel Building')
                    ->placeholder('Campus Gate'),

                TextColumn::make('device_type')
                    ->label('Hardware')
                    ->badge()
                    ->color('info'),

                TextColumn::make('status')
                    ->label('Trust State')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'ACTIVE' => 'success',
                        'MAINTENANCE' => 'warning',
                        default => 'danger',
                    }),

                TextColumn::make('heartbeat_health')
                    ->label('Heartbeat Status')
                    ->state(function (AttendanceDevice $record): string {
                        if (! $record->last_heartbeat_at) {
                            return 'No Heartbeat';
                        }

                        $mins = now()->diffInMinutes($record->last_heartbeat_at);

                        return $mins <= 5
                            ? 'ONLINE (' . $record->last_heartbeat_at->diffForHumans() . ')'
                            : 'STALE / OFFLINE (' . $record->last_heartbeat_at->diffForHumans() . ')';
                    })
                    ->badge()
                    ->color(function (AttendanceDevice $record): string {
                        if (! $record->last_heartbeat_at) {
                            return 'gray';
                        }

                        return now()->diffInMinutes($record->last_heartbeat_at) <= 5 ? 'success' : 'danger';
                    }),

                TextColumn::make('last_synced_seq')
                    ->label('Last Synced Seq')
                    ->numeric(),

                TextColumn::make('pending_offline_conflicts')
                    ->label('Offline Queue / Conflicts')
                    ->state(function (AttendanceDevice $record): string {
                        $syncedToday = AttendanceTransaction::where('attendance_device_id', $record->id)
                            ->where('source_channel', 'OFFLINE_SYNC')
                            ->whereDate('created_at', today())
                            ->count();

                        $openConflicts = MovementException::where('hostel_building_id', $record->hostel_building_id ?? 0)
                            ->whereIn('exception_type', ['OFFLINE_CONFLICT', 'CAMERA_DOWN'])
                            ->whereIn('status', ['OPEN', 'UNDER_REVIEW'])
                            ->count();

                        return "{$syncedToday} synced today / {$openConflicts} alerts";
                    })
                    ->badge()
                    ->color('warning'),
            ])
            ->headerActions([
                Action::make('manageDevices')
                    ->label('Manage All Devices')
                    ->url(AttendanceDeviceResource::getUrl('index')),
            ])
            ->paginated(false);
    }
}
