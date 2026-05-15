<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Support\Facades\Route;

class Report extends Page implements \Filament\Tables\Contracts\HasTable
{
    use \Filament\Tables\Concerns\InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|\UnitEnum|null $navigationGroup = 'Reports';

    protected static ?string $title = 'Reports';

    protected string $view = 'filament.pages.report';

    public static function getNavigationLabel(): string
    {
        return 'Reports';
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn () => $this->getTableRecords())
            ->heading('Available Reports')
            ->description('Access and manage all system reports')
            ->recordUrl(fn ($record) => $record && isset($record['route']) && $record['route'] !== '#' ? route($record['route']) : null)
            ->columns([
                IconColumn::make('icon')
                    ->label('')
                    ->icon(fn ($state): string => match ($state) {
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
                
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn ($state): string => match ($state) {
                        'Active' => 'success',
                        'Coming Soon' => 'warning',
                        default => 'gray',
                    }),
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

    public function getTableRecords(): \Illuminate\Support\Collection
    {
        return collect([
            [
                'id' => 'cttc-capacity-planning',
                '__key' => 'cttc-capacity-planning',
                'name' => 'CTTC Capacity Planning',
                'description' => 'Analyze capacity planning and resource utilization',
                'icon' => 'chart-bar',
                'route' => 'filament.admin.pages.cttc-capacity-planning-report',
                'status' => 'Active',
            ],
            [
                'id' => 'employee-report',
                '__key' => 'employee-report',
                'name' => 'Employee Report',
                'description' => 'Generate employee-related reports and analytics',
                'icon' => 'users',
                'route' => '#',
                'status' => 'Coming Soon',
            ],
            [
                'id' => 'attendance-report',
                '__key' => 'attendance-report',
                'name' => 'Attendance Report',
                'description' => 'View attendance tracking and statistics',
                'icon' => 'calendar',
                'route' => '#',
                'status' => 'Coming Soon',
            ],
            [
                'id' => 'form-report',
                '__key' => 'form-report',
                'name' => 'Form Report',
                'description' => 'Analyze form submissions and responses',
                'icon' => 'document-text',
                'route' => '#',
                'status' => 'Coming Soon',
            ],
        ]);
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

