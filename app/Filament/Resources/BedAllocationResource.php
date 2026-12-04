<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BedAllocations\Pages\CreateBedAllocation;
use App\Filament\Resources\BedAllocations\Pages\EditBedAllocation;
use App\Filament\Resources\BedAllocations\Pages\ListBedAllocations;
use App\Models\BedAllocation;
use App\Models\HostelBed;
use App\Models\HostelBuilding;
use App\Models\HostelFloor;
use App\Models\HostelRoom;
use App\Models\Student;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BedAllocationResource extends Resource
{
    protected static ?string $model = BedAllocation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static string|\UnitEnum|null $navigationGroup = 'Hostel Management';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Student & Session')
                    ->columns(2)
                    ->schema([
                        Select::make('student_id')
                            ->label('Student')
                            ->options(function () {
                                return Student::with('user')->get()->mapWithKeys(function ($student) {
                                    $name = $student->user?->name ?? 'Unknown';
                                    return [$student->id => "{$student->roll_no} - {$name}"];
                                });
                            })
                            ->searchable()
                            ->required(),

                        TextInput::make('academic_year')
                            ->label('Academic Session')
                            ->default('2026-2027')
                            ->required()
                            ->maxLength(20),
                    ]),

                Section::make('Dynamic Hostel & Bed Selection')
                    ->columns(2)
                    ->schema([
                        Select::make('building_id')
                            ->label('Hostel Building')
                            ->options(fn () => HostelBuilding::where('status', 'active')->pluck('name', 'id'))
                            ->live()
                            ->dehydrated(false)
                            ->afterStateUpdated(function (callable $set) {
                                $set('floor_id', null);
                                $set('room_id', null);
                                $set('bed_id', null);
                            }),

                        Select::make('floor_id')
                            ->label('Floor')
                            ->options(function (Get $get) {
                                $buildingId = $get('building_id');
                                if (! $buildingId) {
                                    return [];
                                }
                                return HostelFloor::where('building_id', $buildingId)->pluck('floor_name', 'id');
                            })
                            ->live()
                            ->dehydrated(false)
                            ->afterStateUpdated(function (callable $set) {
                                $set('room_id', null);
                                $set('bed_id', null);
                            }),

                        Select::make('room_id')
                            ->label('Room')
                            ->options(function (Get $get) {
                                $floorId = $get('floor_id');
                                if (! $floorId) {
                                    return [];
                                }
                                return HostelRoom::where('floor_id', $floorId)
                                    ->pluck('room_number', 'id');
                            })
                            ->live()
                            ->dehydrated(false)
                            ->afterStateUpdated(fn (callable $set) => $set('bed_id', null)),

                        Select::make('bed_id')
                            ->label('Allocated Bed')
                            ->options(function (Get $get, ?BedAllocation $record) {
                                $roomId = $get('room_id');
                                if ($roomId) {
                                    $query = HostelBed::where('hostel_room_id', $roomId);
                                    if ($record && $record->bed_id) {
                                        $query->where(fn ($q) => $q->where('status', 'available')->orWhere('id', $record->bed_id));
                                    } else {
                                        $query->where('status', 'available');
                                    }
                                    return $query->pluck('bed_number', 'id');
                                }

                                return HostelBed::with('room')->get()->mapWithKeys(function ($bed) {
                                    $rNo = $bed->room?->room_number ?? 'R';
                                    return [$bed->id => "Room {$rNo} - Bed {$bed->bed_number} ({$bed->status})"];
                                });
                            })
                            ->searchable()
                            ->required(),
                    ]),

                Section::make('Allocation Terms & Status')
                    ->columns(2)
                    ->schema([
                        DatePicker::make('allocation_date')
                            ->label('Move-In / Allocation Date')
                            ->default(now())
                            ->required(),

                        DatePicker::make('vacating_date')
                            ->label('Vacating / Exit Date')
                            ->nullable(),

                        TextInput::make('deposit_amount')
                            ->label('Caution / Security Deposit (₹)')
                            ->numeric()
                            ->prefix('₹')
                            ->default(5000.00)
                            ->required(),

                        Select::make('status')
                            ->options([
                                'active' => 'Active Occupancy',
                                'vacated' => 'Vacated',
                                'transferred' => 'Transferred',
                                'cancelled' => 'Cancelled',
                            ])
                            ->default('active')
                            ->required(),

                        TextInput::make('vacated_reason')
                            ->label('Vacating Reason')
                            ->nullable()
                            ->maxLength(255),

                        Textarea::make('notes')
                            ->columnSpanFull()
                            ->rows(3),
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
                    ->label('Student Name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('bed.room.floor.building.name')
                    ->label('Building')
                    ->badge()
                    ->color('primary'),

                TextColumn::make('bed.room.room_number')
                    ->label('Room'),

                TextColumn::make('bed.bed_number')
                    ->label('Bed')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('academic_year')
                    ->label('Academic Year'),

                TextColumn::make('allocation_date')
                    ->date()
                    ->sortable(),

                TextColumn::make('deposit_amount')
                    ->label('Deposit')
                    ->money('INR'),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'vacated' => 'danger',
                        'transferred' => 'warning',
                        'cancelled' => 'gray',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'vacated' => 'Vacated',
                        'transferred' => 'Transferred',
                        'cancelled' => 'Cancelled',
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
            return $query->whereHas('bed.room.floor.building', fn ($b) => $b->where('warden_id', $user->id));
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
            'index' => ListBedAllocations::route('/'),
            'create' => CreateBedAllocation::route('/create'),
            'edit' => EditBedAllocation::route('/{record}/edit'),
        ];
    }
}
