<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HostelRooms\Pages\CreateHostelRoom;
use App\Filament\Resources\HostelRooms\Pages\EditHostelRoom;
use App\Filament\Resources\HostelRooms\Pages\ListHostelRooms;
use App\Models\HostelBuilding;
use App\Models\HostelFloor;
use App\Models\HostelRoom;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class HostelRoomResource extends Resource
{
    protected static ?string $model = HostelRoom::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHomeModern;

    protected static string|\UnitEnum|null $navigationGroup = 'Hostel Management';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Room Details')
                    ->columns(2)
                    ->schema([
                        Select::make('floor_id')
                            ->label('Floor')
                            ->options(function () {
                                return HostelFloor::with('building')->get()->mapWithKeys(function ($floor) {
                                    $bName = $floor->building ? $floor->building->name : 'Unknown';
                                    return [$floor->id => "{$bName} - {$floor->floor_name}"];
                                });
                            })
                            ->searchable()
                            ->required(),

                        TextInput::make('room_number')
                            ->label('Room Number')
                            ->required()
                            ->maxLength(50),

                        Select::make('room_type')
                            ->label('Room Layout')
                            ->options([
                                'single' => 'Single Bed',
                                'double' => 'Double Sharing',
                                'triple' => 'Triple Sharing',
                                'dorm' => 'Dormitory',
                            ])
                            ->default('double')
                            ->required(),

                        Select::make('ac_type')
                            ->label('Air Conditioning')
                            ->options([
                                'ac' => 'AC Room',
                                'non_ac' => 'Non-AC Room',
                            ])
                            ->default('non_ac')
                            ->required(),

                        TextInput::make('capacity')
                            ->label('Bed Capacity')
                            ->numeric()
                            ->default(2)
                            ->required(),

                        TextInput::make('base_rent')
                            ->label('Monthly Base Rent (₹)')
                            ->numeric()
                            ->prefix('₹')
                            ->default(0.00)
                            ->required(),

                        Select::make('status')
                            ->options([
                                'active' => 'Active',
                                'maintenance' => 'Maintenance',
                                'reserved' => 'Reserved',
                                'inactive' => 'Inactive',
                            ])
                            ->default('active')
                            ->required(),

                        Textarea::make('remarks')
                            ->label('Notes / Inventory Details')
                            ->columnSpanFull()
                            ->rows(3),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('floor.building.name')
                    ->label('Building')
                    ->sortable()
                    ->badge()
                    ->color('primary'),

                TextColumn::make('floor.floor_name')
                    ->label('Floor')
                    ->sortable(),

                TextColumn::make('room_number')
                    ->label('Room No.')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('room_type')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('ac_type')
                    ->label('AC/Non-AC')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'ac' => 'info',
                        'non_ac' => 'gray',
                        default => 'gray',
                    }),

                TextColumn::make('capacity')
                    ->label('Capacity')
                    ->sortable(),

                TextColumn::make('base_rent')
                    ->label('Base Rent')
                    ->money('INR')
                    ->sortable(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'maintenance' => 'warning',
                        'reserved' => 'info',
                        'inactive' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('room_type')
                    ->options([
                        'single' => 'Single',
                        'double' => 'Double',
                        'triple' => 'Triple',
                        'dorm' => 'Dorm',
                    ]),
                SelectFilter::make('ac_type')
                    ->options([
                        'ac' => 'AC',
                        'non_ac' => 'Non-AC',
                    ]),
                SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'maintenance' => 'Maintenance',
                        'reserved' => 'Reserved',
                        'inactive' => 'Inactive',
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
            return $query->whereHas('floor.building', fn ($b) => $b->where('warden_id', $user->id));
        }

        if ($user->hasRole('student')) {
            $roomId = $user->student?->activeAllocation?->bed?->hostel_room_id;
            return $roomId ? $query->where('id', $roomId) : $query->whereRaw('1 = 0');
        }

        if ($user->hasRole('parent')) {
            $wardIds = $user->getVerifiedWardIds();
            return $query->whereHas('beds.allocations', function ($q) use ($wardIds) {
                $q->whereIn('student_id', $wardIds)->where('status', 'active');
            });
        }

        return $query;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHostelRooms::route('/'),
            'create' => CreateHostelRoom::route('/create'),
            'edit' => EditHostelRoom::route('/{record}/edit'),
        ];
    }
}
