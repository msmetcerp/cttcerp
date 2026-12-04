<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AttendanceDevices\Pages\CreateAttendanceDevice;
use App\Filament\Resources\AttendanceDevices\Pages\EditAttendanceDevice;
use App\Filament\Resources\AttendanceDevices\Pages\ListAttendanceDevices;
use App\Models\AttendanceDevice;
use App\Models\User;
use App\Services\SmartAttendance\AuditChainService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class AttendanceDeviceResource extends Resource
{
    protected static ?string $model = AttendanceDevice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static string|\UnitEnum|null $navigationGroup = 'Smart Attendance & Security';

    protected static ?string $navigationLabel = 'Devices & Desk Kiosks';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Device / Kiosk Provisioning')
                    ->columns(2)
                    ->schema([
                        TextInput::make('device_uuid')
                            ->label('Device UUID')
                            ->default(fn (): string => (string) Str::uuid())
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(36),

                        Select::make('device_type')
                            ->options([
                                'WARDEN_DESK_PC' => 'Warden Desk Kiosk (PC)',
                                'WARDEN_TABLET' => 'Warden Tablet Kiosk',
                                'STUDENT_MOBILE' => 'Student Mobile Device',
                            ])
                            ->default('WARDEN_DESK_PC')
                            ->required()
                            ->live(),

                        TextInput::make('device_name')
                            ->label('Device / Terminal Name')
                            ->placeholder('e.g., Block-A-Main-Desk-01 or Pixel 8')
                            ->required()
                            ->maxLength(128),

                        Select::make('status')
                            ->options([
                                'ACTIVE' => 'Active',
                                'MAINTENANCE' => 'Maintenance',
                                'LOST' => 'Lost / Compromised',
                                'REVOKED' => 'Revoked',
                            ])
                            ->default('ACTIVE')
                            ->required(),

                        Select::make('hostel_building_id')
                            ->label('Assigned Hostel Building (for Desk Kiosks)')
                            ->relationship('hostelBuilding', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Select::make('user_id')
                            ->label('Bound User (for Student Mobile)')
                            ->options(fn () => User::query()->orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->nullable(),

                        TextInput::make('device_fingerprint_hash')
                            ->label('Hardware / Attestation Fingerprint (SHA-256)')
                            ->default(fn (): string => hash('sha256', (string) Str::uuid()))
                            ->required()
                            ->maxLength(64),

                        TextInput::make('last_synced_seq')
                            ->label('Last Synced Offline Sequence')
                            ->numeric()
                            ->default(0)
                            ->disabled()
                            ->dehydrated(),

                        Textarea::make('public_key_pem')
                            ->label('Ed25519 / ECDSA Public Key (PEM) — Mandatory for Desk Offline Signing')
                            ->placeholder("-----BEGIN PUBLIC KEY-----\n...\n-----END PUBLIC KEY-----")
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('device_name')
                    ->label('Device')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('device_type')
                    ->label('Type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'WARDEN_DESK_PC' => 'primary',
                        'WARDEN_TABLET' => 'info',
                        'STUDENT_MOBILE' => 'gray',
                        default => 'gray',
                    }),

                TextColumn::make('hostelBuilding.name')
                    ->label('Hostel')
                    ->placeholder('-'),

                TextColumn::make('user.name')
                    ->label('Bound Student/User')
                    ->searchable()
                    ->placeholder('Shared Terminal'),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'ACTIVE' => 'success',
                        'MAINTENANCE' => 'warning',
                        'LOST' => 'danger',
                        'REVOKED' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('last_synced_seq')
                    ->label('Sync Seq')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('last_heartbeat_at')
                    ->label('Heartbeat')
                    ->since()
                    ->placeholder('Never')
                    ->badge()
                    ->color(function ($state): string {
                        if (! $state) {
                            return 'gray';
                        }

                        return now()->diffInMinutes($state) <= 5 ? 'success' : 'danger';
                    }),
            ])
            ->defaultSort('updated_at', 'desc')
            ->filters([
                SelectFilter::make('device_type')
                    ->options([
                        'WARDEN_DESK_PC' => 'Warden Desk PC',
                        'WARDEN_TABLET' => 'Warden Tablet',
                        'STUDENT_MOBILE' => 'Student Mobile',
                    ]),
                SelectFilter::make('status')
                    ->options([
                        'ACTIVE' => 'Active',
                        'MAINTENANCE' => 'Maintenance',
                        'LOST' => 'Lost',
                        'REVOKED' => 'Revoked',
                    ]),
            ])
            ->recordActions([
                Action::make('revokeDevice')
                    ->label('Revoke')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->visible(fn (AttendanceDevice $record): bool => $record->status !== 'REVOKED')
                    ->requiresConfirmation()
                    ->action(function (AttendanceDevice $record): void {
                        $old = $record->status;
                        $record->update(['status' => 'REVOKED']);
                        if (class_exists(AuditChainService::class)) {
                            app(AuditChainService::class)->record(
                                action: 'DEVICE_REVOKED',
                                entityType: 'attendance_devices',
                                entityId: $record->id,
                                oldValues: ['status' => $old],
                                newValues: ['status' => 'REVOKED'],
                                actorUserId: auth()->id(),
                                actorRole: auth()->user()?->roles?->first()?->name ?? 'attendance_admin',
                                ipAddress: request()?->ip(),
                            );
                        }
                        Notification::make()->title('Device revoked immediately.')->warning()->send();
                    }),

                Action::make('markMaintenance')
                    ->label('Maintenance')
                    ->icon('heroicon-o-wrench-screwdriver')
                    ->color('warning')
                    ->visible(fn (AttendanceDevice $record): bool => $record->status === 'ACTIVE')
                    ->requiresConfirmation()
                    ->action(function (AttendanceDevice $record): void {
                        $record->update(['status' => 'MAINTENANCE']);
                        Notification::make()->title('Device moved to maintenance mode.')->warning()->send();
                    }),

                Action::make('activateDevice')
                    ->label('Activate')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (AttendanceDevice $record): bool => $record->status !== 'ACTIVE')
                    ->requiresConfirmation()
                    ->action(function (AttendanceDevice $record): void {
                        $record->update(['status' => 'ACTIVE']);
                        Notification::make()->title('Device reactivated.')->success()->send();
                    }),

                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['user', 'hostelBuilding']);
        $user = auth()->user();

        if (! $user) {
            return $query;
        }

        if ($user->hasRole(['Super Admin', 'Admin', 'super_admin', 'Director', 'director', 'attendance_admin', 'management_principal'])) {
            return $query;
        }

        if ($user->hasRole(['hostel_warden', 'assistant_warden'])) {
            return $query->whereHas('hostelBuilding', fn (Builder $b) => $b->where('warden_id', $user->id));
        }

        if ($user->hasRole('student')) {
            return $query->where('user_id', $user->id);
        }

        return $query->whereRaw('1 = 0');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAttendanceDevices::route('/'),
            'create' => CreateAttendanceDevice::route('/create'),
            'edit' => EditAttendanceDevice::route('/{record}/edit'),
        ];
    }
}
