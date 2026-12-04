<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AuthenticationLogs\Pages\ListAuthenticationLogs;
use App\Filament\Resources\AuthenticationLogs\Pages\ViewAuthenticationLog;
use App\Models\AuthenticationLog;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AuthenticationLogResource extends Resource
{
    protected static ?string $model = AuthenticationLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFingerPrint;

    protected static string|\UnitEnum|null $navigationGroup = 'Smart Attendance & Security';

    protected static ?string $navigationLabel = 'Authentication Logs';

    protected static ?int $navigationSort = 6;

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
            Section::make('Authentication Attempt Details')
                ->columns(3)
                ->schema([
                    TextEntry::make('created_at')->label('Timestamp')->dateTime('d M Y, H:i:s'),
                    TextEntry::make('student.roll_no')->label('Roll No')->placeholder('Unidentified (1:N)'),
                    TextEntry::make('student.user.name')->label('Student')->placeholder('-'),
                    TextEntry::make('channel')->badge()->color('info'),
                    TextEntry::make('auth_outcome')
                        ->badge()
                        ->color(fn (string $state): string => $state === 'SUCCESS' ? 'success' : 'danger'),
                    TextEntry::make('similarity_score')->label('SFace Similarity')->placeholder('-'),
                    TextEntry::make('attendanceDevice.device_name')->label('Device')->placeholder('-'),
                    TextEntry::make('ip_address')->label('Client IP'),
                    TextEntry::make('livenessVerification.liveness_score')->label('Liveness Score')->placeholder('-'),
                    IconEntry::make('livenessVerification.liveness_passed')->label('Liveness Passed')->boolean(),
                    TextEntry::make('livenessVerification.suspected_attack_type')->label('Attack Vector')->placeholder('NONE'),
                    KeyValueEntry::make('failure_details')->label('Diagnostic Details (Non-PII)')->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Time')
                    ->dateTime('d M Y, H:i:s')
                    ->sortable(),

                TextColumn::make('student.roll_no')
                    ->label('Roll No')
                    ->searchable()
                    ->placeholder('Unknown'),

                TextColumn::make('student.user.name')
                    ->label('Student')
                    ->searchable()
                    ->placeholder('Unidentified'),

                TextColumn::make('channel')
                    ->badge()
                    ->color('info'),

                TextColumn::make('auth_outcome')
                    ->label('Outcome')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'SUCCESS' => 'success',
                        'GPS_SPOOF', 'LIVENESS_FAIL', 'NONCE_REPLAY' => 'danger',
                        'FACE_MISMATCH', 'GPS_OUT_OF_BOUNDS', 'STATE_CONFLICT', 'POLICY_DENIED' => 'warning',
                        default => 'gray',
                    }),

                TextColumn::make('similarity_score')
                    ->label('Score')
                    ->placeholder('-'),

                TextColumn::make('livenessVerification.suspected_attack_type')
                    ->label('Attack')
                    ->badge()
                    ->color(fn (?string $state): string => ($state && $state !== 'NONE') ? 'danger' : 'gray')
                    ->placeholder('NONE'),

                TextColumn::make('attendanceDevice.device_name')
                    ->label('Device')
                    ->placeholder('-'),

                TextColumn::make('ip_address')
                    ->label('IP')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('auth_outcome')
                    ->options([
                        'SUCCESS' => 'Success',
                        'FACE_MISMATCH' => 'Face Mismatch',
                        'LIVENESS_FAIL' => 'Liveness Fail (Spoof)',
                        'GPS_SPOOF' => 'GPS Spoof',
                        'GPS_OUT_OF_BOUNDS' => 'GPS Out of Bounds',
                        'NONCE_REPLAY' => 'Nonce Replay',
                        'POLICY_DENIED' => 'Policy Denied',
                        'STATE_CONFLICT' => 'State Conflict',
                    ]),
                SelectFilter::make('channel')
                    ->options([
                        'MOBILE_APP' => 'Mobile App',
                        'WARDEN_DESK' => 'Warden Desk',
                        'PIN_FALLBACK' => 'PIN Fallback',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['student.user', 'attendanceDevice', 'livenessVerification']);
        $user = auth()->user();

        if (! $user) {
            return $query;
        }

        if ($user->hasRole(['Super Admin', 'Admin', 'super_admin', 'Director', 'director', 'attendance_admin', 'management_principal', 'security_guard'])) {
            return $query;
        }

        if ($user->hasRole(['hostel_warden', 'assistant_warden'])) {
            return $query->whereHas('student.activeAllocation.bed.room.floor.building', fn (Builder $b) => $b->where('warden_id', $user->id));
        }

        return $query->whereRaw('1 = 0');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAuthenticationLogs::route('/'),
            'view' => ViewAuthenticationLog::route('/{record}'),
        ];
    }
}
