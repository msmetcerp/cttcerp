<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HostelFloors\Pages\CreateHostelFloor;
use App\Filament\Resources\HostelFloors\Pages\EditHostelFloor;
use App\Filament\Resources\HostelFloors\Pages\ListHostelFloors;
use App\Models\HostelFloor;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class HostelFloorResource extends Resource
{
    protected static ?string $model = HostelFloor::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|\UnitEnum|null $navigationGroup = 'Hostel Management';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Floor Information')
                    ->columns(2)
                    ->schema([
                        Select::make('building_id')
                            ->label('Hostel Building')
                            ->relationship('building', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),

                        TextInput::make('floor_number')
                            ->label('Floor Number')
                            ->numeric()
                            ->required()
                            ->helperText('0 for Ground, 1 for 1st Floor, etc.'),

                        TextInput::make('floor_name')
                            ->label('Floor Name')
                            ->placeholder('e.g. Ground Floor, 1st Floor')
                            ->required()
                            ->maxLength(100),

                        TextInput::make('rooms_count')
                            ->label('Configured Rooms')
                            ->numeric()
                            ->default(0),

                        Select::make('warden_id')
                            ->label('Floor / Resident Warden')
                            ->relationship('warden', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Select::make('status')
                            ->options([
                                'active' => 'Active',
                                'inactive' => 'Inactive',
                                'maintenance' => 'Maintenance',
                            ])
                            ->default('active')
                            ->required(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('building.name')
                    ->label('Building')
                    ->sortable()
                    ->searchable()
                    ->badge()
                    ->color('primary'),

                TextColumn::make('floor_name')
                    ->sortable()
                    ->searchable()
                    ->weight('bold'),

                TextColumn::make('floor_number')
                    ->label('Floor No.')
                    ->sortable(),

                TextColumn::make('rooms_count')
                    ->label('Rooms Count')
                    ->sortable(),

                TextColumn::make('warden.name')
                    ->label('Floor Warden')
                    ->placeholder('Unassigned'),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'maintenance' => 'warning',
                        'inactive' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('building_id')
                    ->label('Building')
                    ->relationship('building', 'name'),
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
            return $query->where(function ($q) use ($user) {
                $q->whereHas('building', fn ($b) => $b->where('warden_id', $user->id))
                  ->orWhere('warden_id', $user->id);
            });
        }

        if ($user->hasRole('student')) {
            $floorId = $user->student?->activeAllocation?->bed?->room?->floor_id;
            return $floorId ? $query->where('id', $floorId) : $query->whereRaw('1 = 0');
        }

        if ($user->hasRole('parent')) {
            $wardIds = $user->getVerifiedWardIds();
            return $query->whereHas('rooms.beds.allocations', function ($q) use ($wardIds) {
                $q->whereIn('student_id', $wardIds)->where('status', 'active');
            });
        }

        return $query;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHostelFloors::route('/'),
            'create' => CreateHostelFloor::route('/create'),
            'edit' => EditHostelFloor::route('/{record}/edit'),
        ];
    }
}
