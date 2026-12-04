<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ApprovedLocations\Pages\CreateApprovedLocation;
use App\Filament\Resources\ApprovedLocations\Pages\EditApprovedLocation;
use App\Filament\Resources\ApprovedLocations\Pages\ListApprovedLocations;
use App\Models\ApprovedLocation;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ApprovedLocationResource extends Resource
{
    protected static ?string $model = ApprovedLocation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|\UnitEnum|null $navigationGroup = 'Smart Attendance & Security';

    protected static ?string $navigationLabel = 'Geofences & Gates';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Gate / Campus Boundary Definition')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Location / Gate Name')
                            ->placeholder('e.g., Block A Main Gate')
                            ->required()
                            ->maxLength(128),

                        Select::make('hostel_building_id')
                            ->label('Hostel Building (blank = Campus-Wide Gate)')
                            ->relationship('hostelBuilding', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Select::make('location_type')
                            ->options([
                                'HOSTEL_GATE' => 'Hostel Gate',
                                'CAMPUS_MAIN_GATE' => 'Campus Main Gate',
                                'WARDEN_DESK' => 'Warden Desk Terminal',
                            ])
                            ->default('HOSTEL_GATE')
                            ->required(),

                        Toggle::make('is_active')
                            ->label('Active Geofence')
                            ->default(true),

                        TextInput::make('center_latitude')
                            ->label('Center Latitude')
                            ->numeric()
                            ->step('0.0000001')
                            ->default(20.3412510)
                            ->required()
                            ->live(onBlur: true),

                        TextInput::make('center_longitude')
                            ->label('Center Longitude')
                            ->numeric()
                            ->step('0.0000001')
                            ->default(85.8065120)
                            ->required()
                            ->live(onBlur: true),

                        TextInput::make('radius_meters')
                            ->label('Circular Radius (meters)')
                            ->numeric()
                            ->minValue(5)
                            ->maxValue(2000)
                            ->default(45)
                            ->required()
                            ->live(onBlur: true),

                        TagsInput::make('wifi_bssid_hashes')
                            ->label('Approved Gate Wi-Fi BSSID SHA-256 Hashes')
                            ->placeholder('Add SHA-256 BSSID hash'),

                        Textarea::make('polygon_geojson')
                            ->label('Optional GeoJSON Polygon (RFC 7946)')
                            ->rows(4)
                            ->columnSpanFull()
                            ->formatStateUsing(fn ($state): ?string => is_array($state) ? json_encode($state, JSON_PRETTY_PRINT) : $state)
                            ->dehydrateStateUsing(fn (?string $state): ?array => filled($state) ? json_decode($state, true) : null)
                            ->rule('nullable|json')
                            ->live(onBlur: true),
                    ]),

                Section::make('OpenStreetMap Interactive Geofence Preview')
                    ->description('Click anywhere on the map to reposition the geofence center, or edit Latitude/Longitude/Radius above.')
                    ->schema([
                        View::make('filament.components.leaflet-geofence-preview')
                            ->columnSpanFull(),
                    ]),

                Section::make('Geofence & AI Threshold Settings')
                    ->relationship('geofenceSetting')
                    ->columns(3)
                    ->schema([
                        TextInput::make('max_gps_accuracy_meters')
                            ->label('Max GPS Accuracy (m)')
                            ->numeric()
                            ->default(35)
                            ->minValue(5)
                            ->maxValue(200)
                            ->required(),

                        TextInput::make('max_plausible_speed_kmh')
                            ->label('Max Plausible Speed (km/h)')
                            ->numeric()
                            ->default(120)
                            ->minValue(10)
                            ->maxValue(500)
                            ->required(),

                        TextInput::make('min_liveness_score')
                            ->label('Min Liveness Score')
                            ->numeric()
                            ->step('0.001')
                            ->default(0.850)
                            ->minValue(0.5)
                            ->maxValue(0.999)
                            ->required(),

                        TextInput::make('min_face_match_1to1')
                            ->label('SFace 1:1 Threshold')
                            ->numeric()
                            ->step('0.001')
                            ->default(0.400)
                            ->minValue(0.2)
                            ->maxValue(0.95)
                            ->required(),

                        TextInput::make('min_face_match_1ton')
                            ->label('SFace 1:N Threshold')
                            ->numeric()
                            ->step('0.001')
                            ->default(0.480)
                            ->minValue(0.2)
                            ->maxValue(0.95)
                            ->required(),

                        Toggle::make('block_mock_location')
                            ->label('Block Mock GPS')
                            ->default(true),

                        Toggle::make('allow_wifi_bssid_fallback')
                            ->label('Allow Wi-Fi BSSID Fallback')
                            ->default(true),

                        Toggle::make('allow_dynamic_qr_fallback')
                            ->label('Allow Dynamic 30s Gate QR')
                            ->default(true),

                        Hidden::make('updated_by_user_id')
                            ->default(fn () => auth()->id())
                            ->dehydrateStateUsing(fn () => auth()->id()),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('hostelBuilding.name')
                    ->label('Hostel')
                    ->placeholder('Campus-Wide')
                    ->badge()
                    ->color('primary'),

                TextColumn::make('location_type')
                    ->badge()
                    ->color('info'),

                TextColumn::make('center_latitude')
                    ->label('Lat')
                    ->numeric(6),

                TextColumn::make('center_longitude')
                    ->label('Lng')
                    ->numeric(6),

                TextColumn::make('radius_meters')
                    ->label('Radius')
                    ->suffix(' m')
                    ->sortable(),

                TextColumn::make('geofenceSetting.min_liveness_score')
                    ->label('Liveness Min')
                    ->placeholder('0.850'),

                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('location_type')
                    ->options([
                        'HOSTEL_GATE' => 'Hostel Gate',
                        'CAMPUS_MAIN_GATE' => 'Campus Main Gate',
                        'WARDEN_DESK' => 'Warden Desk',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListApprovedLocations::route('/'),
            'create' => CreateApprovedLocation::route('/create'),
            'edit' => EditApprovedLocation::route('/{record}/edit'),
        ];
    }
}
