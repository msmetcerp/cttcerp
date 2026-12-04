<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HostelAttendances\Pages\CreateHostelAttendance;
use App\Filament\Resources\HostelAttendances\Pages\EditHostelAttendance;
use App\Filament\Resources\HostelAttendances\Pages\ListHostelAttendances;
use App\Models\BedAllocation;
use App\Models\HostelAttendance;
use App\Models\HostelBuilding;
use App\Models\Student;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class HostelAttendanceResource extends Resource
{
    protected static ?string $model = HostelAttendance::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|\UnitEnum|null $navigationGroup = 'Hostel Management';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Attendance Entry')
                    ->columns(2)
                    ->schema([
                        Select::make('bed_allocation_id')
                            ->label('Resident Student (Bed Allocation)')
                            ->options(function () {
                                return BedAllocation::with(['student.user', 'bed.room.floor.building'])
                                    ->where('status', 'active')
                                    ->get()
                                    ->mapWithKeys(function ($alloc) {
                                        $name = $alloc->student?->user?->name ?? 'Student';
                                        $roll = $alloc->student?->roll_no ?? 'N/A';
                                        $bldg = $alloc->bed?->room?->floor?->building?->name ?? 'Hostel';
                                        $room = $alloc->bed?->room?->room_number ?? 'R';
                                        $bed = $alloc->bed?->bed_number ?? 'B';
                                        return [$alloc->id => "{$roll} - {$name} ({$bldg}, R:{$room}, B:{$bed})"];
                                    });
                            })
                            ->searchable()
                            ->required()
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set) {
                                if ($state) {
                                    $alloc = BedAllocation::find($state);
                                    if ($alloc) {
                                        $set('student_id', $alloc->student_id);
                                    }
                                }
                            }),

                        Select::make('student_id')
                            ->label('Student Profile')
                            ->options(fn () => Student::with('user')->get()->mapWithKeys(fn ($s) => [$s->id => "{$s->roll_no} - {$s->user?->name}"]))
                            ->searchable()
                            ->required(),

                        DatePicker::make('date')
                            ->label('Roll Call Date')
                            ->default(today())
                            ->required(),

                        Select::make('status')
                            ->label('Status')
                            ->options([
                                'present' => 'Present',
                                'absent' => 'Absent',
                                'on_leave' => 'On Approved Leave',
                            ])
                            ->default('present')
                            ->required(),

                        TextInput::make('remarks')
                            ->label('Remarks / Reason')
                            ->placeholder('e.g. In sick bay, approved leave pass')
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')
                    ->date()
                    ->sortable(),

                TextColumn::make('student.roll_no')
                    ->label('Roll No')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('student.user.name')
                    ->label('Student Name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('allocation.bed.room.floor.building.name')
                    ->label('Hostel')
                    ->badge()
                    ->color('primary'),

                TextColumn::make('allocation.bed.room.room_number')
                    ->label('Room'),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'present' => 'success',
                        'absent' => 'danger',
                        'on_leave' => 'warning',
                        default => 'gray',
                    }),

                TextColumn::make('verifiedBy.name')
                    ->label('Verified By')
                    ->placeholder('System / Warden'),

                TextColumn::make('remarks')
                    ->limit(30)
                    ->placeholder('-'),
            ])
            ->filters([
                Filter::make('date')
                    ->form([
                        DatePicker::make('attendance_date')
                            ->default(today()),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['attendance_date'],
                            fn (Builder $q, $date) => $q->whereDate('date', $date),
                        );
                    }),

                SelectFilter::make('status')
                    ->options([
                        'present' => 'Present',
                        'absent' => 'Absent',
                        'on_leave' => 'On Leave',
                    ]),
            ])
            ->recordActions([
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

        if ($user->hasRole(['Super Admin', 'Admin', 'super_admin', 'Director'])) {
            return $query;
        }

        if ($user->hasRole('hostel_warden')) {
            return $query->whereHas('allocation.bed.room.floor.building', fn ($b) => $b->where('warden_id', $user->id));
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
            'index' => ListHostelAttendances::route('/'),
            'create' => CreateHostelAttendance::route('/create'),
            'edit' => EditHostelAttendance::route('/{record}/edit'),
        ];
    }
}
