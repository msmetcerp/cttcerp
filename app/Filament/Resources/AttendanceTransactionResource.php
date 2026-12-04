<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AttendanceTransactions\Pages\ListAttendanceTransactions;
use App\Filament\Resources\AttendanceTransactions\Pages\ViewAttendanceTransaction;
use App\Models\AttendanceTransaction;
use App\Models\HostelBuilding;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AttendanceTransactionResource extends Resource
{
    protected static ?string $model = AttendanceTransaction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|\UnitEnum|null $navigationGroup = 'Smart Attendance & Security';

    protected static ?string $navigationLabel = 'IN / OUT Movement Ledger';

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Movement Transaction Details')
                ->columns(3)
                ->schema([
                    TextEntry::make('id')->label('TX ID'),
                    TextEntry::make('idempotency_key')->label('Idempotency UUID')->copyable(),
                    TextEntry::make('direction')
                        ->badge()
                        ->color(fn (string $state): string => $state === 'OUT' ? 'warning' : 'success'),
                    TextEntry::make('student.roll_no')->label('Roll No'),
                    TextEntry::make('student.user.name')->label('Student Name'),
                    TextEntry::make('hostelBuilding.name')->label('Hostel Building'),
                    TextEntry::make('source_channel')->badge()->color('info'),
                    TextEntry::make('verification_status')
                        ->badge()
                        ->color(fn (string $state): string => match ($state) {
                            'VERIFIED' => 'success',
                            'MANUAL_OVERRIDE' => 'warning',
                            'PROVISIONAL_CONFLICT' => 'danger',
                            default => 'gray',
                        }),
                    TextEntry::make('location_method')->badge(),
                    TextEntry::make('occurred_at')->label('Occurred At (UTC)')->dateTime('d M Y, H:i:s'),
                    TextEntry::make('client_captured_at')->label('Client Captured At')->dateTime('d M Y, H:i:s'),
                    TextEntry::make('duration_outside_minutes')
                        ->label('Duration Outside')
                        ->formatStateUsing(fn (?int $state): string => $state !== null ? intdiv($state, 60) . 'h ' . ($state % 60) . 'm' : '-')
                        ->placeholder('-'),
                ]),

            Section::make('Biometric, Geofence & Policy Evidence')
                ->columns(3)
                ->schema([
                    TextEntry::make('face_match_score')->label('SFace Match Score')->placeholder('-'),
                    TextEntry::make('livenessVerification.liveness_score')->label('Liveness Score')->placeholder('-'),
                    TextEntry::make('livenessVerification.challenge_type')->label('Liveness Challenge')->placeholder('-'),
                    TextEntry::make('approvedLocation.name')->label('Matched Gate / Geofence')->placeholder('Desk / Manual'),
                    TextEntry::make('attendanceDevice.device_name')->label('Capture Device')->placeholder('-'),
                    TextEntry::make('gps_accuracy_meters')->label('GPS Accuracy (m)')->suffix(' m')->placeholder('-'),
                    TextEntry::make('latitude')->placeholder('-'),
                    TextEntry::make('longitude')->placeholder('-'),
                    IconEntry::make('is_late')->label('Late Return')->boolean(),
                    TextEntry::make('late_by_minutes')->label('Late By (min)')->suffix(' min'),
                    IconEntry::make('is_retroactive')->label('Retroactive Compensation')->boolean(),
                    TextEntry::make('studentPermission.permission_type')->label('Linked Permission')->placeholder('-'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('occurred_at')
                    ->label('Time')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),

                TextColumn::make('student.roll_no')
                    ->label('Roll No')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('student.user.name')
                    ->label('Student')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('hostelBuilding.name')
                    ->label('Hostel')
                    ->badge()
                    ->color('primary')
                    ->toggleable(),

                TextColumn::make('direction')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'OUT' ? 'warning' : 'success')
                    ->sortable(),

                TextColumn::make('source_channel')
                    ->label('Channel')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'MOBILE_APP' => 'info',
                        'WARDEN_DESK' => 'primary',
                        'OFFLINE_SYNC' => 'warning',
                        'WARDEN_MANUAL' => 'danger',
                        'PIN_FALLBACK' => 'gray',
                        default => 'gray',
                    }),

                TextColumn::make('location_method')
                    ->label('Location Proof')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('duration_outside_minutes')
                    ->label('Duration Outside')
                    ->formatStateUsing(fn (?int $state): string => $state !== null ? intdiv($state, 60) . 'h ' . ($state % 60) . 'm' : '-')
                    ->placeholder('-'),

                TextColumn::make('is_late')
                    ->label('Late Status')
                    ->badge()
                    ->formatStateUsing(fn (bool $state, AttendanceTransaction $record): string => $state ? "LATE (+{$record->late_by_minutes}m)" : 'On Time')
                    ->color(fn (bool $state): string => $state ? 'danger' : 'success'),

                TextColumn::make('verification_status')
                    ->label('Verification')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'VERIFIED' => 'success',
                        'MANUAL_OVERRIDE' => 'warning',
                        'PROVISIONAL_CONFLICT' => 'danger',
                        default => 'gray',
                    }),

                IconColumn::make('is_retroactive')
                    ->label('Retro')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('occurred_at', 'desc')
            ->filters([
                SelectFilter::make('direction')
                    ->options([
                        'OUT' => 'OUT (Exit)',
                        'IN' => 'IN (Entry)',
                    ]),
                SelectFilter::make('source_channel')
                    ->options([
                        'MOBILE_APP' => 'Mobile App',
                        'WARDEN_DESK' => 'Warden Desk',
                        'OFFLINE_SYNC' => 'Offline Sync',
                        'WARDEN_MANUAL' => 'Warden Manual',
                        'PIN_FALLBACK' => 'PIN Fallback',
                    ]),
                SelectFilter::make('location_method')
                    ->options([
                        'GPS_GEOFENCE' => 'GPS Geofence',
                        'WIFI_BSSID' => 'Wi-Fi BSSID',
                        'GATE_QR' => 'Gate Dynamic QR',
                        'DESK_FIXED' => 'Desk Fixed',
                        'MANUAL' => 'Manual',
                    ]),
                SelectFilter::make('hostel_building_id')
                    ->label('Hostel Building')
                    ->options(fn () => HostelBuilding::pluck('name', 'id')),
                TernaryFilter::make('is_late')
                    ->label('Late Returns Only'),
                Filter::make('occurred_at')
                    ->form([
                        DatePicker::make('from')->label('From Date'),
                        DatePicker::make('until')->label('Until Date'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('occurred_at', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('occurred_at', '<=', $date));
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with([
            'student.user',
            'hostelBuilding',
            'approvedLocation',
            'attendanceDevice',
            'livenessVerification',
            'studentPermission',
        ]);
        $user = auth()->user();

        if (! $user) {
            return $query;
        }

        if ($user->hasRole(['Super Admin', 'Admin', 'super_admin', 'Director', 'director', 'attendance_admin', 'management_principal', 'security_guard'])) {
            return $query;
        }

        if ($user->hasRole(['hostel_warden', 'assistant_warden'])) {
            return $query->whereHas('hostelBuilding', fn (Builder $b) => $b->where('warden_id', $user->id));
        }

        if ($user->hasRole('student')) {
            return $query->where('student_id', $user->student?->id ?? 0);
        }

        if ($user->hasRole('parent')) {
            return $query->whereIn('student_id', $user->getVerifiedWardIds());
        }

        return $query->whereRaw('1 = 0');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAttendanceTransactions::route('/'),
            'view' => ViewAttendanceTransaction::route('/{record}'),
        ];
    }
}
