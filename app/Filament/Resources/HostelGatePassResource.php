<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HostelGatePasses\Pages\CreateHostelGatePass;
use App\Filament\Resources\HostelGatePasses\Pages\EditHostelGatePass;
use App\Filament\Resources\HostelGatePasses\Pages\ListHostelGatePasses;
use App\Models\HostelGatePass;
use App\Models\Student;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class HostelGatePassResource extends Resource
{
    protected static ?string $model = HostelGatePass::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowRightOnRectangle;

    protected static string|\UnitEnum|null $navigationGroup = 'Hostel Management';

    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Gate Pass Request')
                    ->columns(2)
                    ->schema([
                        TextInput::make('pass_number')
                            ->label('Pass Number')
                            ->default(fn () => 'GP-' . date('Y') . '-' . strtoupper(substr(uniqid(), -5)))
                            ->disabled()
                            ->dehydrated()
                            ->required(),

                        Select::make('student_id')
                            ->label('Student')
                            ->options(fn () => Student::with('user')->get()->mapWithKeys(fn ($s) => [$s->id => "{$s->roll_no} - {$s->user?->name}"]))
                            ->searchable()
                            ->required()
                            ->default(fn () => auth()->user()?->student?->id),

                        DateTimePicker::make('departure_time')
                            ->label('Scheduled Departure')
                            ->required()
                            ->default(now()),

                        DateTimePicker::make('expected_return_time')
                            ->label('Expected Return Curfew')
                            ->required()
                            ->default(now()->addHours(6)),

                        TextInput::make('destination')
                            ->label('Destination')
                            ->placeholder('e.g. Home, Market, City Centre')
                            ->required()
                            ->maxLength(255),

                        Textarea::make('purpose')
                            ->label('Purpose of Visit')
                            ->required()
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),

                Section::make('Parent Consent & Warden Approval')
                    ->columns(2)
                    ->schema([
                        Toggle::make('parent_consent')
                            ->label('Parent Verbal / Written Consent Obtained')
                            ->default(false),

                        TextInput::make('parent_consent_notes')
                            ->label('Parent Verification Notes')
                            ->placeholder('Spoke to father/mother')
                            ->maxLength(255),

                        Select::make('approval_status')
                            ->options([
                                'pending' => 'Pending Approval',
                                'approved' => 'Approved',
                                'rejected' => 'Rejected',
                                'cancelled' => 'Cancelled',
                            ])
                            ->default('pending')
                            ->required(),

                        Textarea::make('approval_remarks')
                            ->label('Warden Remarks')
                            ->rows(2),
                    ]),

                Section::make('Security Gate Check-In / Check-Out Log')
                    ->columns(2)
                    ->schema([
                        DateTimePicker::make('security_guard_out_time')
                            ->label('Actual Exit Time (Gate Out)')
                            ->disabled(),

                        DateTimePicker::make('security_guard_in_time')
                            ->label('Actual Return Time (Gate In)')
                            ->disabled(),

                        Select::make('status')
                            ->options([
                                'inside' => 'Inside Hostel',
                                'outside' => 'Outside Campus',
                                'late' => 'Returned Late / Overdue',
                                'expired' => 'Expired',
                            ])
                            ->default('inside')
                            ->required(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('pass_number')
                    ->label('Pass #')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('student.roll_no')
                    ->label('Roll No')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('student.user.name')
                    ->label('Student')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('destination')
                    ->limit(20)
                    ->searchable(),

                TextColumn::make('departure_time')
                    ->dateTime('d M, h:i A')
                    ->sortable(),

                TextColumn::make('expected_return_time')
                    ->dateTime('d M, h:i A')
                    ->sortable(),

                TextColumn::make('approval_status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'pending' => 'warning',
                        'rejected' => 'danger',
                        'cancelled' => 'gray',
                        default => 'gray',
                    }),

                TextColumn::make('status')
                    ->label('Location Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'inside' => 'success',
                        'outside' => 'warning',
                        'late' => 'danger',
                        'expired' => 'gray',
                        default => 'gray',
                    }),

                TextColumn::make('approver.name')
                    ->label('Approved By')
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('approval_status')
                    ->options([
                        'pending' => 'Pending',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                    ]),
                SelectFilter::make('status')
                    ->options([
                        'inside' => 'Inside',
                        'outside' => 'Outside',
                        'late' => 'Late Return',
                    ]),
            ])
            ->recordActions([
                // Warden Approval Action
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (HostelGatePass $record) => $record->approval_status === 'pending')
                    ->requiresConfirmation()
                    ->action(function (HostelGatePass $record) {
                        $record->update([
                            'approval_status' => 'approved',
                            'approved_by' => auth()->id(),
                            'approved_at' => now(),
                        ]);
                        Notification::make()->title('Gate pass approved')->success()->send();
                    }),

                // Warden Reject Action
                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->visible(fn (HostelGatePass $record) => $record->approval_status === 'pending')
                    ->form([
                        TextInput::make('rejection_reason')->required(),
                    ])
                    ->action(function (HostelGatePass $record, array $data) {
                        $record->update([
                            'approval_status' => 'rejected',
                            'approved_by' => auth()->id(),
                            'approval_remarks' => $data['rejection_reason'],
                        ]);
                        Notification::make()->title('Gate pass rejected')->warning()->send();
                    }),

                // Security Guard: Record Exit
                Action::make('recordExit')
                    ->label('Gate Exit')
                    ->icon('heroicon-o-arrow-right-start-on-rectangle')
                    ->color('warning')
                    ->visible(fn (HostelGatePass $record) => $record->approval_status === 'approved' && $record->status === 'inside')
                    ->requiresConfirmation()
                    ->action(function (HostelGatePass $record) {
                        $record->update([
                            'security_guard_out_time' => now(),
                            'security_guard_out_id' => auth()->id(),
                            'status' => 'outside',
                        ]);
                        Notification::make()->title('Student exit recorded at gate.')->success()->send();
                    }),

                // Security Guard: Record Entry
                Action::make('recordEntry')
                    ->label('Gate Entry')
                    ->icon('heroicon-o-arrow-left-start-on-rectangle')
                    ->color('success')
                    ->visible(fn (HostelGatePass $record) => $record->status === 'outside')
                    ->requiresConfirmation()
                    ->action(function (HostelGatePass $record) {
                        $now = now();
                        $isLate = $now->isAfter($record->expected_return_time);

                        $record->update([
                            'actual_return_time' => $now,
                            'security_guard_in_time' => $now,
                            'security_guard_in_id' => auth()->id(),
                            'status' => $isLate ? 'late' : 'inside',
                        ]);

                        if ($isLate) {
                            Notification::make()
                                ->title('Student returned after curfew! Marked as LATE.')
                                ->danger()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('Student return recorded safely inside.')
                                ->success()
                                ->send();
                        }
                    }),

                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if (! $user) {
            return $query;
        }

        if ($user->hasRole(['Super Admin', 'Admin', 'super_admin', 'Director', 'security_guard'])) {
            return $query;
        }

        if ($user->hasRole('hostel_warden')) {
            return $query->whereHas('student.activeAllocation.bed.room.floor.building', fn ($b) => $b->where('warden_id', $user->id));
        }

        if ($user->hasRole('student')) {
            return $query->where('student_id', $user->student?->id ?? 0);
        }

        if ($user->hasRole('parent')) {
            return $query->whereIn('student_id', $user->getVerifiedWardIds());
        }

        return $query;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHostelGatePasses::route('/'),
            'create' => CreateHostelGatePass::route('/create'),
            'edit' => EditHostelGatePass::route('/{record}/edit'),
        ];
    }
}
