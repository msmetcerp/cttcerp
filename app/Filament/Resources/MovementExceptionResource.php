<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MovementExceptions\Pages\ListMovementExceptions;
use App\Filament\Resources\MovementExceptions\Pages\ViewMovementException;
use App\Models\AttendanceTransaction;
use App\Models\MovementException;
use App\Models\User;
use App\Models\WardenApproval;
use App\Services\SmartAttendance\AtomicAttendanceService;
use App\Services\SmartAttendance\AuditChainService;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MovementExceptionResource extends Resource
{
    protected static ?string $model = MovementException::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static string|\UnitEnum|null $navigationGroup = 'Smart Attendance & Security';

    protected static ?string $navigationLabel = 'Exceptions & Alerts';

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function exceptionTypeOptions(): array
    {
        return [
            'MISSING_OUT' => '1. Missing OUT (Returned without exit)',
            'MISSING_IN' => '2. Missing IN (Curfew / Unclosed exit)',
            'NO_MOBILE_FALLBACK' => '3. No Mobile / Dead Battery Fallback',
            'FACE_MATCH_FAILED' => '4. Face Match Failed (FRR)',
            'GPS_UNAVAILABLE' => '5a. GPS Unavailable / Weak Signal',
            'GPS_SPOOF_ATTEMPT' => '5b. GPS Mock / Spoof Attempt',
            'CAMERA_DOWN' => '6. Desk Camera Hardware Down',
            'OFFLINE_CONFLICT' => '7. Offline Sync Chronology Conflict',
            'APPEARANCE_DRIFT' => '8. Genuine Facial Appearance Drift',
            'MANUAL_OVERRIDE' => '9. Warden Manual Override / Emergency',
        ];
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Exception Summary')
                ->columns(3)
                ->schema([
                    TextEntry::make('student.roll_no')->label('Roll No'),
                    TextEntry::make('student.user.name')->label('Student'),
                    TextEntry::make('hostelBuilding.name')->label('Hostel Building'),
                    TextEntry::make('exception_type')
                        ->label('Exception Workflow Type')
                        ->formatStateUsing(fn (string $state): string => self::exceptionTypeOptions()[$state] ?? $state)
                        ->badge()
                        ->color('warning'),
                    TextEntry::make('severity')
                        ->badge()
                        ->color(fn (string $state): string => match ($state) {
                            'CRITICAL' => 'danger',
                            'HIGH' => 'danger',
                            'MEDIUM' => 'warning',
                            default => 'gray',
                        }),
                    TextEntry::make('status')
                        ->badge()
                        ->color(fn (string $state): string => match ($state) {
                            'RESOLVED' => 'success',
                            'DISMISSED' => 'gray',
                            'UNDER_REVIEW' => 'info',
                            default => 'danger',
                        }),
                    TextEntry::make('detected_at')->dateTime('d M Y, H:i:s'),
                    TextEntry::make('resolved_at')->dateTime('d M Y, H:i:s')->placeholder('Unresolved'),
                    TextEntry::make('wardenApproval.approver.name')->label('Resolved By')->placeholder('Pending'),
                ]),

            Section::make('Forensic Evidence & Approval')
                ->columns(2)
                ->schema([
                    TextEntry::make('wardenApproval.reason_code')->label('Approval Reason Code')->placeholder('-'),
                    TextEntry::make('wardenApproval.remarks')->label('Warden Remarks')->placeholder('-'),
                    TextEntry::make('sourceTransaction.id')->label('Triggering TX #')->placeholder('-'),
                    TextEntry::make('compensatingTransaction.id')->label('Compensating TX #')->placeholder('-'),
                    KeyValueEntry::make('evidence_json')->label('Evidence Snapshot')->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('detected_at')
                    ->label('Detected')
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
                    ->color('primary'),

                TextColumn::make('exception_type')
                    ->label('Exception Type')
                    ->formatStateUsing(fn (string $state): string => self::exceptionTypeOptions()[$state] ?? $state)
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'GPS_SPOOF_ATTEMPT', 'CAMERA_DOWN' => 'danger',
                        'MISSING_IN', 'MISSING_OUT', 'OFFLINE_CONFLICT' => 'warning',
                        default => 'info',
                    }),

                TextColumn::make('severity')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'CRITICAL', 'HIGH' => 'danger',
                        'MEDIUM' => 'warning',
                        default => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'OPEN' => 'danger',
                        'UNDER_REVIEW' => 'warning',
                        'RESOLVED' => 'success',
                        'DISMISSED' => 'gray',
                        default => 'gray',
                    }),

                TextColumn::make('resolved_at')
                    ->dateTime('d M, H:i')
                    ->placeholder('Pending'),
            ])
            ->defaultSort('detected_at', 'desc')
            ->filters([
                SelectFilter::make('exception_type')
                    ->options(self::exceptionTypeOptions()),
                SelectFilter::make('severity')
                    ->options([
                        'CRITICAL' => 'Critical',
                        'HIGH' => 'High',
                        'MEDIUM' => 'Medium',
                        'LOW' => 'Low',
                    ]),
                SelectFilter::make('status')
                    ->options([
                        'OPEN' => 'Open',
                        'UNDER_REVIEW' => 'Under Review',
                        'RESOLVED' => 'Resolved',
                        'DISMISSED' => 'Dismissed',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),

                Action::make('resolveAndApprove')
                    ->label('Resolve & Approve')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (MovementException $record): bool => in_array($record->status, ['OPEN', 'UNDER_REVIEW'], true))
                    ->form(function (MovementException $record): array {
                        $defaultDirection = match ($record->exception_type) {
                            'MISSING_OUT' => 'OUT',
                            'MISSING_IN' => 'IN',
                            default => $record->student?->current_movement_status === 'OUTSIDE' ? 'IN' : 'OUT',
                        };

                        return [
                            Select::make('decision')
                                ->options([
                                    'APPROVED' => 'Approve & Resolve Exception',
                                    'REJECTED' => 'Dismiss as False Alarm / Rejected',
                                ])
                                ->default('APPROVED')
                                ->required()
                                ->live(),

                            Select::make('reason_code')
                                ->options([
                                    'PHYSICAL_VERIFICATION' => 'Physical Desk Verification',
                                    'CAMERA_FAILURE' => 'Desk Camera Hardware Fault',
                                    'FORGOT_MOBILE' => 'Student Forgot Mobile / Dead Battery',
                                    'APPEARANCE_CHANGE' => 'Genuine Facial Appearance Drift',
                                    'MEDICAL_EMERGENCY' => 'Medical / Evacuation Emergency',
                                    'SYSTEM_SYNC_RECONCILED' => 'Offline Sync Sequence Reconciled',
                                    'FALSE_ALARM' => 'False Alarm / Duplicate Alert',
                                ])
                                ->default('PHYSICAL_VERIFICATION')
                                ->required(),

                            Toggle::make('create_compensating_transaction')
                                ->label('Record Compensating IN/OUT Transaction')
                                ->default(fn (): bool => in_array($record->exception_type, ['MISSING_OUT', 'MISSING_IN', 'OFFLINE_CONFLICT', 'FACE_MATCH_FAILED'], true))
                                ->live(),

                            Select::make('compensating_direction')
                                ->label('Compensating Direction')
                                ->options([
                                    'OUT' => 'OUT (Exit Hostel)',
                                    'IN' => 'IN (Return to Hostel)',
                                ])
                                ->default($defaultDirection)
                                ->visible(fn ($get): bool => (bool) $get('create_compensating_transaction')),

                            DateTimePicker::make('compensating_occurred_at')
                                ->label('Actual Event Timestamp')
                                ->default(now())
                                ->visible(fn ($get): bool => (bool) $get('create_compensating_transaction'))
                                ->live(),

                            Select::make('secondary_approver_user_id')
                                ->label('Secondary Approver (Required for >24h Retroactive Edit)')
                                ->options(fn () => User::where('id', '!=', auth()->id())->orderBy('name')->pluck('name', 'id'))
                                ->searchable()
                                ->visible(function ($get): bool {
                                    if (! $get('create_compensating_transaction') || ! $get('compensating_occurred_at')) {
                                        return false;
                                    }

                                    return Carbon::parse($get('compensating_occurred_at'))->lt(now()->subHours(24));
                                })
                                ->required(function ($get): bool {
                                    if (! $get('create_compensating_transaction') || ! $get('compensating_occurred_at')) {
                                        return false;
                                    }

                                    return Carbon::parse($get('compensating_occurred_at'))->lt(now()->subHours(24));
                                }),

                            Textarea::make('remarks')
                                ->label('Mandatory Justification Remarks')
                                ->required()
                                ->rows(3),
                        ];
                    })
                    ->action(function (MovementException $record, array $data): void {
                        DB::transaction(function () use ($record, $data): void {
                            $isRetroactiveOver24h = ! empty($data['create_compensating_transaction'])
                                && ! empty($data['compensating_occurred_at'])
                                && Carbon::parse($data['compensating_occurred_at'])->lt(now()->subHours(24));

                            $approval = WardenApproval::create([
                                'approver_user_id' => auth()->id(),
                                'secondary_approver_user_id' => $data['secondary_approver_user_id'] ?? null,
                                'approval_type' => 'EXCEPTION_RESOLUTION',
                                'auth_method' => 'FILAMENT_MFA',
                                'decision' => $data['decision'],
                                'reason_code' => $data['reason_code'],
                                'remarks' => $data['remarks'],
                                'approved_at' => now(),
                                'secondary_approved_at' => $isRetroactiveOver24h && ! empty($data['secondary_approver_user_id']) ? now() : null,
                            ]);

                            $compensatingTxId = null;

                            if ($data['decision'] === 'APPROVED' && ! empty($data['create_compensating_transaction'])) {
                                $student = $record->student()->with('activeAllocation')->first();
                                $direction = $data['compensating_direction'] ?? 'IN';
                                $occurredAt = ! empty($data['compensating_occurred_at'])
                                    ? Carbon::parse($data['compensating_occurred_at'])
                                    : now();

                                if ($student && $student->activeAllocation) {
                                    $tx = AttendanceTransaction::create([
                                        'idempotency_key' => (string) Str::uuid(),
                                        'student_id' => $student->id,
                                        'bed_allocation_id' => $student->activeAllocation->id,
                                        'hostel_building_id' => $record->hostel_building_id,
                                        'direction' => $direction,
                                        'source_channel' => 'WARDEN_MANUAL',
                                        'verification_status' => 'MANUAL_OVERRIDE',
                                        'location_method' => 'MANUAL',
                                        'is_retroactive' => $occurredAt->lt(now()->subMinutes(5)),
                                        'supersedes_transaction_id' => $record->source_transaction_id,
                                        'client_captured_at' => $occurredAt,
                                        'occurred_at' => $occurredAt,
                                    ]);

                                    $student->update([
                                        'current_movement_status' => $direction === 'OUT' ? 'OUTSIDE' : 'INSIDE',
                                        'last_transaction_id' => $tx->id,
                                    ]);

                                    $compensatingTxId = $tx->id;
                                }
                            }

                            $record->update([
                                'status' => $data['decision'] === 'APPROVED' ? 'RESOLVED' : 'DISMISSED',
                                'warden_approval_id' => $approval->id,
                                'compensating_transaction_id' => $compensatingTxId,
                                'resolved_at' => now(),
                            ]);

                            if (class_exists(AuditChainService::class)) {
                                app(AuditChainService::class)->record(
                                    action: 'MOVEMENT_EXCEPTION_' . ($data['decision'] === 'APPROVED' ? 'RESOLVED' : 'DISMISSED'),
                                    entityType: 'movement_exceptions',
                                    entityId: $record->id,
                                    oldValues: ['status' => 'OPEN'],
                                    newValues: ['status' => $record->status, 'approval_id' => $approval->id, 'compensating_tx_id' => $compensatingTxId],
                                    actorUserId: auth()->id(),
                                    actorRole: auth()->user()?->roles?->first()?->name ?? 'hostel_warden',
                                    ipAddress: request()?->ip(),
                                );
                            }
                        });

                        Notification::make()
                            ->title('Movement exception processed with audit approval.')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['student.user', 'hostelBuilding', 'wardenApproval.approver']);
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

        return $query->whereRaw('1 = 0');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMovementExceptions::route('/'),
            'view' => ViewMovementException::route('/{record}'),
        ];
    }
}
