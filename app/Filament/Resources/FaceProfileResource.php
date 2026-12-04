<?php

namespace App\Filament\Resources;

use App\Filament\Pages\FaceEnrollmentStation;
use App\Filament\Resources\FaceProfiles\Pages\ListFaceProfiles;
use App\Filament\Resources\FaceProfiles\Pages\ViewFaceProfile;
use App\Models\FaceProfile;
use App\Models\WardenApproval;
use App\Services\SmartAttendance\AuditChainService;
use App\Services\SmartAttendance\BiometricCryptoService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class FaceProfileResource extends Resource
{
    protected static ?string $model = FaceProfile::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|\UnitEnum|null $navigationGroup = 'Smart Attendance & Security';

    protected static ?string $navigationLabel = 'Face Profiles';

    protected static ?int $navigationSort = 1;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Face Profile Version History')
                ->schema([
                    ViewEntry::make('version_selector')
                        ->hiddenLabel()
                        ->view('filament.resources.face-profiles.view-version-switcher'),
                ]),

            Section::make('Student Identity & Reference Photo')
                ->schema([
                    ViewEntry::make('photo_and_profile')
                        ->hiddenLabel()
                        ->view('filament.resources.face-profiles.photo-and-profile-card'),
                ]),

            Section::make('Biometric Profile & Model Metadata')
                ->columns(3)
                ->schema([
                    TextEntry::make('version')->label('Profile Version')->badge(),
                    TextEntry::make('model_name')->label('AI Model'),
                    TextEntry::make('status')
                        ->badge()
                        ->color(fn (string $state): string => match ($state) {
                            'active' => 'success',
                            'pending_approval' => 'warning',
                            'flagged_duplicate' => 'danger',
                            'revoked' => 'danger',
                            default => 'gray',
                        }),
                    TextEntry::make('enrollment_reason')->label('Enrollment Reason')->badge(),
                    IconEntry::make('twin_disambiguation_required')
                        ->label('Twin PIN Required')
                        ->boolean(),
                    TextEntry::make('embeddings_count')
                        ->label('Stored Encrypted Vectors')
                        ->state(fn (FaceProfile $record): int => $record->embeddings()->count()),
                ]),

            Section::make('DPDP Act 2023 Consent & Governance')
                ->columns(3)
                ->schema([
                    TextEntry::make('student.biometric_consent_status')
                        ->label('Student Consent State')
                        ->badge()
                        ->color(fn (?string $state): string => match ($state) {
                            'GRANTED' => 'success',
                            'OPT_OUT_PIN' => 'info',
                            'WITHDRAWN' => 'danger',
                            default => 'warning',
                        }),
                    IconEntry::make('student.is_minor')
                        ->label('Minor (<18 Years)')
                        ->boolean(),
                    TextEntry::make('consent_version')->label('Notice Version'),
                    TextEntry::make('consentedBy.name')->label('Consented By (Student / Guardian)'),
                    TextEntry::make('consented_at')->label('Consented At')->dateTime('d M Y, h:i A'),
                    TextEntry::make('approvedByWarden.name')
                        ->label('Approved By Warden')
                        ->placeholder('Pending Approval'),
                    TextEntry::make('approved_at')
                        ->label('Approved At')
                        ->dateTime('d M Y, h:i A')
                        ->placeholder('-'),
                ]),

            Section::make('Enrolled 5-Angle Facial Vectors (OpenCV SFace 128-D)')
                ->schema([
                    ViewEntry::make('poses_breakdown')
                        ->hiddenLabel()
                        ->view('filament.resources.face-profiles.poses-infolist-entry'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.roll_no')
                    ->label('Roll No')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('student.user.name')
                    ->label('Student')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('version')
                    ->label('Ver')
                    ->badge()
                    ->color(fn (FaceProfile $record): string => match ($record->status) {
                        'active' => 'success',
                        'pending_approval' => 'warning',
                        'flagged_duplicate' => 'danger',
                        'archived' => 'gray',
                        default => 'gray',
                    })
                    ->description(function (FaceProfile $record): ?string {
                        $count = FaceProfile::where('student_id', $record->student_id)->count();
                        return $count > 1 ? "{$count} versions" : null;
                    })
                    ->action(
                        Action::make('selectVersionFromColumn')
                            ->modalHeading(fn (FaceProfile $record) => "Face Profile Versions — Roll {$record->student?->roll_no}: {$record->student?->user?->name}")
                            ->modalWidth('4xl')
                            ->modalSubmitAction(false)
                            ->modalCancelActionLabel('Close')
                            ->modalContent(fn (FaceProfile $record) => view('filament.resources.face-profiles.version-viewer', [
                                'record' => $record,
                                'student' => $record->student,
                                'allProfiles' => FaceProfile::with(['embeddings', 'approvedByWarden', 'consentedBy'])
                                    ->where('student_id', $record->student_id)
                                    ->orderBy('version', 'desc')
                                    ->get(),
                            ]))
                    )
                    ->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'pending_approval' => 'warning',
                        'flagged_duplicate' => 'danger',
                        'revoked' => 'danger',
                        'archived' => 'gray',
                        default => 'gray',
                    }),

                TextColumn::make('enrollment_reason')
                    ->label('Reason')
                    ->badge()
                    ->color('info'),

                TextColumn::make('student.biometric_consent_status')
                    ->label('DPDP Consent')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'GRANTED' => 'success',
                        'OPT_OUT_PIN' => 'info',
                        'WITHDRAWN' => 'danger',
                        default => 'warning',
                    }),

                IconColumn::make('twin_disambiguation_required')
                    ->label('Twin PIN')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('consent_version')
                    ->label('Consent Ver')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('consented_at')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('approvedByWarden.name')
                    ->label('Approved By')
                    ->placeholder('Pending')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pending_approval' => 'Pending Approval',
                        'active' => 'Active',
                        'flagged_duplicate' => 'Flagged Duplicate',
                        'archived' => 'Archived',
                        'revoked' => 'Revoked',
                    ]),
                SelectFilter::make('enrollment_reason')
                    ->options([
                        'INITIAL' => 'Initial Enrollment',
                        'APPEARANCE_CHANGE' => 'Appearance Change',
                        'QUALITY_DRIFT' => 'Quality Drift',
                        'ANNUAL_RENEWAL' => 'Annual Renewal',
                    ]),
                TernaryFilter::make('twin_disambiguation_required')
                    ->label('Twin PIN Disambiguation'),
            ])
            ->recordActions([
                Action::make('selectVersion')
                    ->label('Select Version')
                    ->icon('heroicon-o-queue-list')
                    ->color('primary')
                    ->badge(fn (FaceProfile $record): int => FaceProfile::where('student_id', $record->student_id)->count())
                    ->modalHeading(fn (FaceProfile $record) => "Face Profile Versions — Roll {$record->student?->roll_no}: {$record->student?->user?->name}")
                    ->modalWidth('4xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->modalContent(fn (FaceProfile $record) => view('filament.resources.face-profiles.version-viewer', [
                        'record' => $record,
                        'student' => $record->student,
                        'allProfiles' => FaceProfile::with(['embeddings', 'approvedByWarden', 'consentedBy'])
                            ->where('student_id', $record->student_id)
                            ->orderBy('version', 'desc')
                            ->get(),
                    ])),

                ViewAction::make(),

                Action::make('approveProfile')
                    ->label('Approve')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (FaceProfile $record): bool => in_array($record->status, ['pending_approval', 'flagged_duplicate'], true))
                    ->form([
                        Textarea::make('remarks')
                            ->label('Warden Verification Remarks')
                            ->required()
                            ->rows(2)
                            ->default('Verified student ID card and live appearance at hostel desk.'),
                    ])
                    ->action(function (FaceProfile $record, array $data): void {
                        DB::transaction(function () use ($record, $data): void {
                            FaceProfile::where('student_id', $record->student_id)
                                ->where('id', '!=', $record->id)
                                ->where('status', 'active')
                                ->update(['status' => 'archived']);

                            $record->update([
                                'status' => 'active',
                                'approved_by_warden_id' => auth()->id(),
                                'approved_at' => now(),
                            ]);

                            WardenApproval::create([
                                'approver_user_id' => auth()->id(),
                                'approval_type' => 'FACE_REENROLLMENT',
                                'auth_method' => 'FILAMENT_MFA',
                                'decision' => 'APPROVED',
                                'reason_code' => $record->enrollment_reason,
                                'remarks' => $data['remarks'],
                                'approved_at' => now(),
                            ]);

                            if (class_exists(AuditChainService::class)) {
                                app(AuditChainService::class)->record(
                                    action: 'FACE_PROFILE_APPROVED',
                                    entityType: 'face_profiles',
                                    entityId: $record->id,
                                    oldValues: ['status' => $record->getOriginal('status')],
                                    newValues: ['status' => 'active'],
                                    actorUserId: auth()->id(),
                                    actorRole: auth()->user()?->roles?->first()?->name ?? 'hostel_warden',
                                    ipAddress: request()?->ip(),
                                );
                            }
                        });

                        Notification::make()
                            ->title('Face profile approved and activated.')
                            ->success()
                            ->send();
                    }),

                Action::make('revokeProfile')
                    ->label('Revoke / Shred')
                    ->icon('heroicon-o-shield-exclamation')
                    ->color('danger')
                    ->visible(fn (FaceProfile $record): bool => $record->status !== 'revoked')
                    ->form([
                        Select::make('reason_code')
                            ->options([
                                'CONSENT_WITHDRAWN' => 'DPDP Consent Withdrawn',
                                'APPEARANCE_CHANGE' => 'Re-enrollment / Appearance Change',
                                'SECURITY_INCIDENT' => 'Security / Spoof Investigation',
                                'GRADUATED_VACATED' => 'Hostel Vacated / Graduated',
                            ])
                            ->required(),
                        Toggle::make('switch_to_pin_fallback')
                            ->label('Transition student to Non-Biometric PIN Fallback')
                            ->default(true),
                        Textarea::make('remarks')
                            ->required()
                            ->rows(2),
                    ])
                    ->action(function (FaceProfile $record, array $data): void {
                        DB::transaction(function () use ($record, $data): void {
                            if (class_exists(BiometricCryptoService::class)) {
                                app(BiometricCryptoService::class)->cryptoShredProfile($record);
                            }

                            $record->update(['status' => 'revoked']);

                            if ($data['switch_to_pin_fallback']) {
                                $record->student?->update([
                                    'biometric_consent_status' => 'WITHDRAWN',
                                ]);
                            }

                            WardenApproval::create([
                                'approver_user_id' => auth()->id(),
                                'approval_type' => 'FACE_REENROLLMENT',
                                'auth_method' => 'FILAMENT_MFA',
                                'decision' => 'REJECTED',
                                'reason_code' => $data['reason_code'],
                                'remarks' => $data['remarks'],
                                'approved_at' => now(),
                            ]);

                            if (class_exists(AuditChainService::class)) {
                                app(AuditChainService::class)->record(
                                    action: 'BIOMETRIC_CRYPTO_SHREDDED',
                                    entityType: 'face_profiles',
                                    entityId: $record->id,
                                    oldValues: ['status' => 'active'],
                                    newValues: ['status' => 'revoked', 'reason' => $data['reason_code']],
                                    actorUserId: auth()->id(),
                                    actorRole: auth()->user()?->roles?->first()?->name ?? 'hostel_warden',
                                    ipAddress: request()?->ip(),
                                );
                            }
                        });

                        Notification::make()
                            ->title('Face profile revoked and embeddings crypto-shredded.')
                            ->warning()
                            ->send();
                    }),

                Action::make('reenroll')
                    ->label('Re-Enroll')
                    ->icon('heroicon-o-camera')
                    ->color('info')
                    ->url(fn (FaceProfile $record): string => FaceEnrollmentStation::getUrl(['student_id' => $record->student_id])),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['student.user', 'consentedBy', 'approvedByWarden']);
        $user = auth()->user();

        if (! $user) {
            return $query;
        }

        if ($user->hasRole(['Super Admin', 'Admin', 'super_admin', 'Director', 'director', 'attendance_admin', 'management_principal'])) {
            return $query;
        }

        if ($user->hasRole(['hostel_warden', 'assistant_warden'])) {
            return $query->whereHas('student.activeAllocation.bed.room.floor.building', fn (Builder $b) => $b->where('warden_id', $user->id));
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
            'index' => ListFaceProfiles::route('/'),
            'view' => ViewFaceProfile::route('/{record}'),
        ];
    }
}
