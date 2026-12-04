<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AuditLogs\Pages\ListAuditLogs;
use App\Filament\Resources\AuditLogs\Pages\ViewAuditLog;
use App\Models\AuditLog;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|\UnitEnum|null $navigationGroup = 'Smart Attendance & Security';

    protected static ?string $navigationLabel = 'Forensic Audit Chain';

    protected static ?int $navigationSort = 7;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Immutable Forensic Record')
                ->columns(3)
                ->schema([
                    TextEntry::make('id')->label('Sequence #'),
                    TextEntry::make('created_at')->label('Timestamp (UTC)')->dateTime('d M Y, H:i:s'),
                    TextEntry::make('action')->badge()->color('primary'),
                    TextEntry::make('actor.name')->label('Actor User')->placeholder('System Cron'),
                    TextEntry::make('actor_role')->badge(),
                    TextEntry::make('ip_address')->label('Client IP')->placeholder('-'),
                    TextEntry::make('entity_type')->label('Entity Table'),
                    TextEntry::make('entity_id')->label('Entity ID'),
                ]),

            Section::make('Cryptographic SHA-256 Hash Chain')
                ->columns(1)
                ->schema([
                    TextEntry::make('prev_hash')->label('Previous Row Hash')->copyable(),
                    TextEntry::make('record_hash')->label('Record Digest Hash')->copyable(),
                ]),

            Section::make('State Diff Snapshot')
                ->columns(2)
                ->schema([
                    KeyValueEntry::make('old_values')->label('Prior State'),
                    KeyValueEntry::make('new_values')->label('New State'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('Seq #')
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('created_at')
                    ->label('Timestamp')
                    ->dateTime('d M Y, H:i:s')
                    ->sortable(),

                TextColumn::make('actor.name')
                    ->label('Actor')
                    ->placeholder('System'),

                TextColumn::make('actor_role')
                    ->label('Role')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('action')
                    ->badge()
                    ->color('primary')
                    ->searchable(),

                TextColumn::make('entity_type')
                    ->label('Entity')
                    ->searchable(),

                TextColumn::make('entity_id')
                    ->label('ID'),

                TextColumn::make('record_hash')
                    ->label('SHA-256 Hash')
                    ->limit(16)
                    ->copyable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('actor_role')
                    ->options([
                        'super_admin' => 'Super Admin',
                        'hostel_warden' => 'Hostel Warden',
                        'attendance_admin' => 'Attendance Admin',
                        'student' => 'Student',
                        'system' => 'System',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['actor']);
        $user = auth()->user();

        if (! $user) {
            return $query;
        }

        if ($user->hasRole(['Super Admin', 'Admin', 'super_admin', 'Director', 'director', 'attendance_admin', 'management_principal', 'hostel_warden'])) {
            return $query;
        }

        return $query->whereRaw('1 = 0');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAuditLogs::route('/'),
            'view' => ViewAuditLog::route('/{record}'),
        ];
    }
}
