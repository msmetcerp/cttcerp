<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HostelBuildings\Pages\CreateHostelBuilding;
use App\Filament\Resources\HostelBuildings\Pages\EditHostelBuilding;
use App\Filament\Resources\HostelBuildings\Pages\ListHostelBuildings;
use App\Models\HostelBuilding;
use App\Models\User;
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

class HostelBuildingResource extends Resource
{
    protected static ?string $model = HostelBuilding::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|\UnitEnum|null $navigationGroup = 'Hostel Management';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Building Details')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Building Name')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('code')
                            ->label('Building Code')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50),

                        Select::make('gender_type')
                            ->label('Gender Policy')
                            ->options([
                                'boys' => 'Boys Hostel',
                                'girls' => 'Girls Hostel',
                                'coed' => 'Co-ed / Combined',
                            ])
                            ->required()
                            ->default('boys'),

                        TextInput::make('total_floors')
                            ->label('Total Floors')
                            ->numeric()
                            ->default(1)
                            ->required(),

                        Select::make('warden_id')
                            ->label('Chief Warden')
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

                        TextInput::make('contact_number')
                            ->tel()
                            ->maxLength(20),

                        Textarea::make('address')
                            ->columnSpanFull()
                            ->rows(3),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('gray'),

                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('gender_type')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'boys' => 'info',
                        'girls' => 'danger',
                        'coed' => 'warning',
                        default => 'gray',
                    }),

                TextColumn::make('total_floors')
                    ->label('Floors')
                    ->sortable(),

                TextColumn::make('warden.name')
                    ->label('Chief Warden')
                    ->searchable()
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
                SelectFilter::make('gender_type')
                    ->options([
                        'boys' => 'Boys',
                        'girls' => 'Girls',
                        'coed' => 'Co-ed',
                    ]),
                SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                        'maintenance' => 'Maintenance',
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
            return $query->where('warden_id', $user->id);
        }

        if ($user->hasRole('student')) {
            $buildingId = $user->student?->activeAllocation?->bed?->room?->floor?->building_id;
            return $buildingId ? $query->where('id', $buildingId) : $query->whereRaw('1 = 0');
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
            'index' => ListHostelBuildings::route('/'),
            'create' => CreateHostelBuilding::route('/create'),
            'edit' => EditHostelBuilding::route('/{record}/edit'),
        ];
    }
}
