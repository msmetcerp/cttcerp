<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Support\Facades\Route;

class Report extends Page implements \Filament\Tables\Contracts\HasTable
{
    use \Filament\Tables\Concerns\InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static ?string $title = 'Reports';

    public static function getNavigationLabel(): string
    {
        return 'Reports';
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn () => collect($this->getReportTypes())->map(function ($report) {
                return [
                    'id' => $report['id'],
                    'name' => $report['name'],
                    'description' => $report['description'],
                    'icon' => $report['icon'],
                    'route' => $report['route'],
                    'status' => $report['route'] !== '#' ? 'Active' : 'Coming Soon',
                ];
            })->toArray())
            ->heading('Available Reports')
            ->description('Access and manage all system reports')
            ->columns([
                IconColumn::make('icon')
                    ->label('')
                    ->icon(fn (string $state): string => match ($state) {
                        'chart-bar' => 'heroicon-o-chart-bar',
                        'users' => 'heroicon-o-users',
                        'calendar' => 'heroicon-o-calendar',
                        'document-text' => 'heroicon-o-document-text',
                        default => 'heroicon-o-document',
                    })
                    ->color('primary'),
                
                TextColumn::make('name')
                    ->label('Report Name')
                    ->searchable()
                    ->sortable()
                    ->weight('font-semibold'),
                
                TextColumn::make('description')
                    ->label('Description')
                    ->searchable()
                    ->wrap()
                    ->color('gray'),
                
                BadgeColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Active' => 'success',
                        'Coming Soon' => 'warning',
                        default => 'gray',
                    }),
                
                TextColumn::make('action')
                    ->label('')
                    ->formatStateUsing(fn () => 'View →')
                    ->url(fn ($record) => $record && isset($record['route']) && $record['route'] !== '#' ? route($record['route']) : null)
                    ->openUrlInNewTab(false)
                    ->color('primary')
                    ->badge()
                    ->hidden(fn ($record) => !$record || !isset($record['route']) || $record['route'] === '#'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'Active' => 'Active',
                        'Coming Soon' => 'Coming Soon',
                    ]),
            ])
            ->striped()
            ->paginated(false);
    }

    public function getReportTypes(): array
    {
        return [
            [
                'id' => 'cttc-capacity-planning',
                'name' => 'CTTC Capacity Planning',
                'description' => 'Analyze capacity planning and resource utilization',
                'icon' => 'chart-bar',
                'route' => 'filament.admin.pages.cttc-capacity-planning-report',
            ],
            [
                'id' => 'employee-report',
                'name' => 'Employee Report',
                'description' => 'Generate employee-related reports and analytics',
                'icon' => 'users',
                'route' => '#',
            ],
            [
                'id' => 'attendance-report',
                'name' => 'Attendance Report',
                'description' => 'View attendance tracking and statistics',
                'icon' => 'calendar',
                'route' => '#',
            ],
            [
                'id' => 'form-report',
                'name' => 'Form Report',
                'description' => 'Analyze form submissions and responses',
                'icon' => 'document-text',
                'route' => '#',
            ],
        ];
    }
}
