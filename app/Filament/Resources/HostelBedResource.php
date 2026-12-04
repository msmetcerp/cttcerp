<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HostelBeds\Pages\CreateHostelBed;
use App\Filament\Resources\HostelBeds\Pages\EditHostelBed;
use App\Filament\Resources\HostelBeds\Pages\ListHostelBeds;
use App\Models\HostelBed;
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

class HostelBedResource extends Resource
{
    protected static ?string $model = HostelBed::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static string|\UnitEnum|null $navigationGroup = 'Hostel Management';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Bed Information')
                    ->columns(2)
                    ->schema([
                        Select::make('hostel_room_id')
                            ->label('Hostel Room')
                            ->options(function () {
                                return HostelRoom::with('floor.building')->get()->mapWithKeys(function ($room) {
                                    $bName = $room->floor?->building?->name ?? 'Hostel';
                                    $fName = $room->floor?->floor_name ?? 'Floor';
                                    return [$room->id => "{$bName} - {$fName} - Room {$room->room_number}"];
                                });
                            })
                            ->searchable()
                            ->required(),

                        TextInput::make('bed_number')
                            ->label('Bed Label / Number')
                            ->placeholder('e.g. Bed-A, Bed-B, 1, 2')
                            ->required()
                            ->maxLength(50),

                        Select::make('status')
                            ->options([
                                'available' => 'Available',
                                'occupied' => 'Occupied',
                                'maintenance' => 'Under Maintenance',
                                'reserved' => 'Reserved',
                            ])
                            ->default('available')
                            ->required(),

                        TextInput::make('monthly_rent')
                            ->label('Custom Monthly Rent (₹)')
                            ->numeric()
                            ->prefix('₹')
                            ->helperText('Leave blank to use Room base rent')
                            ->nullable(),

                        Textarea::make('notes')
                            ->label('Condition / Inventory Notes')
                            ->columnSpanFull()
                            ->rows(3),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('room.floor.building.name')
                    ->label('Building')
                    ->sortable()
                    ->badge()
                    ->color('primary'),

                TextColumn::make('room.room_number')
                    ->label('Room No.')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('bed_number')
                    ->label('Bed')
                    ->sortable()
                    ->searchable()
                    ->weight('bold'),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'available' => 'success',
                        'occupied' => 'danger',
                        'maintenance' => 'warning',
                        'reserved' => 'info',
                        default => 'gray',
                    }),

                TextColumn::make('currentStudent.user.name')
                    ->label('Occupant')
                    ->placeholder('Vacant')
                    ->searchable(),

                TextColumn::make('monthly_rent')
                    ->label('Custom Rent')
                    ->money('INR')
                    ->placeholder('Default'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'available' => 'Available',
                        'occupied' => 'Occupied',
                        'maintenance' => 'Under Maintenance',
                        'reserved' => 'Reserved',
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
            return $query->whereHas('room.floor.building', fn ($b) => $b->where('warden_id', $user->id));
        }

        if ($user->hasRole('student')) {
            $bedId = $user->student?->activeAllocation?->bed_id;
            return $bedId ? $query->where('id', $bedId) : $query->whereRaw('1 = 0');
        }

        if ($user->hasRole('parent')) {
            $wardIds = $user->getVerifiedWardIds();
            return $query->whereHas('allocations', function ($q) use ($wardIds) {
                $q->whereIn('student_id', $wardIds)->where('status', 'active');
            });
        }

        return $query;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHostelBeds::route('/'),
            'create' => CreateHostelBed::route('/create'),
            'edit' => EditHostelBed::route('/{record}/edit'),
        ];
    }
}
