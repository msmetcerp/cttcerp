<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StudentPermissions\Pages\CreateStudentPermission;
use App\Filament\Resources\StudentPermissions\Pages\EditStudentPermission;
use App\Filament\Resources\StudentPermissions\Pages\ListStudentPermissions;
use App\Models\HostelGatePass;
use App\Models\Student;
use App\Models\StudentPermission;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StudentPermissionResource extends Resource
{
    protected static ?string $model = StudentPermission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|\UnitEnum|null $navigationGroup = 'Smart Attendance & Security';

    protected static ?string $navigationLabel = 'Gate & Curfew Permissions';

    protected static ?int $navigationSort = 8;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Permission / Curfew Exemption')
                    ->columns(2)
                    ->schema([
                        Select::make('student_id')
                            ->label('Student')
                            ->options(fn () => Student::with('user')->get()->mapWithKeys(fn ($s) => [$s->id => "{$s->roll_no} - {$s->user?->name}"]))
                            ->searchable()
                            ->required(),

                        Select::make('gate_pass_id')
                            ->label('Linked Hostel Gate Pass (Optional)')
                            ->options(fn () => HostelGatePass::query()
                                ->latest()
                                ->limit(200)
                                ->get()
                                ->mapWithKeys(fn ($gp) => [$gp->id => "{$gp->pass_number} ({$gp->destination})"]))
                            ->searchable()
                            ->nullable(),

                        Select::make('permission_type')
                            ->options([
                                'DAY_OUTING' => 'Day Outing',
                                'NIGHT_OUT' => 'Night Out',
                                'HOME_LEAVE' => 'Home Leave',
                                'MEDICAL_EXEMPTION' => 'Medical Exemption',
                                'INDUSTRIAL_VISIT' => 'Industrial Visit / Academic',
                            ])
                            ->default('DAY_OUTING')
                            ->required(),

                        Select::make('status')
                            ->options([
                                'ACTIVE' => 'Active',
                                'USED' => 'Used',
                                'EXPIRED' => 'Expired',
                                'REVOKED' => 'Revoked',
                            ])
                            ->default('ACTIVE')
                            ->required(),

                        DateTimePicker::make('valid_from')
                            ->label('Valid From')
                            ->default(now())
                            ->required(),

                        DateTimePicker::make('valid_until')
                            ->label('Valid Until / Expected Return')
                            ->default(now()->addHours(8))
                            ->required(),

                        Toggle::make('curfew_exempt')
                            ->label('Curfew Exempt (Allow Exit/Stay During Curfew)')
                            ->default(false),

                        DateTimePicker::make('parent_notified_at')
                            ->label('Parent Notified At')
                            ->nullable(),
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

                TextColumn::make('permission_type')
                    ->badge()
                    ->color('info'),

                TextColumn::make('gatePass.pass_number')
                    ->label('Gate Pass #')
                    ->placeholder('-'),

                TextColumn::make('valid_from')
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                TextColumn::make('valid_until')
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                IconColumn::make('curfew_exempt')
                    ->label('Curfew Exempt')
                    ->boolean(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'ACTIVE' => 'success',
                        'USED' => 'info',
                        'EXPIRED' => 'gray',
                        'REVOKED' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('approvedBy.name')
                    ->label('Approved By')
                    ->placeholder('-'),
            ])
            ->defaultSort('valid_from', 'desc')
            ->filters([
                SelectFilter::make('permission_type')
                    ->options([
                        'DAY_OUTING' => 'Day Outing',
                        'NIGHT_OUT' => 'Night Out',
                        'HOME_LEAVE' => 'Home Leave',
                        'MEDICAL_EXEMPTION' => 'Medical Exemption',
                        'INDUSTRIAL_VISIT' => 'Industrial Visit',
                    ]),
                SelectFilter::make('status')
                    ->options([
                        'ACTIVE' => 'Active',
                        'USED' => 'Used',
                        'EXPIRED' => 'Expired',
                        'REVOKED' => 'Revoked',
                    ]),
            ])
            ->recordActions([
                Action::make('revoke')
                    ->label('Revoke')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (StudentPermission $record): bool => $record->status === 'ACTIVE')
                    ->requiresConfirmation()
                    ->action(function (StudentPermission $record): void {
                        $record->update(['status' => 'REVOKED']);
                        Notification::make()->title('Permission revoked.')->warning()->send();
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
        $query = parent::getEloquentQuery()->with(['student.user', 'gatePass', 'approvedBy']);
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
            'index' => ListStudentPermissions::route('/'),
            'create' => CreateStudentPermission::route('/create'),
            'edit' => EditStudentPermission::route('/{record}/edit'),
        ];
    }
}
