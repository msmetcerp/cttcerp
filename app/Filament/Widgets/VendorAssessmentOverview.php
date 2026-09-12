<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\MyAssessmentQueue;
use App\Models\Vendor;
use App\Support\SkillGapAuthorization;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class VendorAssessmentOverview extends TableWidget
{
    protected static ?int $sort = -8;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Vendor assessment breakdown';

    public static function canView(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        return SkillGapAuthorization::isSuperAdmin($user)
            || SkillGapAuthorization::hasAssignedAssessments($user);
    }

    public function table(Table $table): Table
    {
        $user = auth()->user();
        $isSuperAdmin = SkillGapAuthorization::isSuperAdmin($user);
        $userId = $user?->id;

        return $table
            ->query(function () use ($isSuperAdmin, $userId): Builder {
                if ($isSuperAdmin) {
                    return Vendor::query()
                        ->withCount([
                            'skillGapAssignments as total_assigned',
                            'skillGapAssignments as pending_count' => function ($q) {
                                $q->where('status', 'released')->whereNull('skill_gap_assessment_id');
                            },
                            'skillGapAssignments as assessed_count' => function ($q) {
                                $q->whereNotNull('skill_gap_assessment_id');
                            },
                        ])
                        ->orderBy('name');
                }

                return Vendor::query()
                    ->whereHas('skillGapAssignments', function ($q) use ($userId) {
                        $q->where('assessor_id', $userId);
                    })
                    ->withCount([
                        'skillGapAssignments as total_assigned' => function ($q) use ($userId) {
                            $q->where('assessor_id', $userId);
                        },
                        'skillGapAssignments as pending_count' => function ($q) use ($userId) {
                            $q->where('assessor_id', $userId)
                                ->where('status', 'released')
                                ->whereNull('skill_gap_assessment_id');
                        },
                        'skillGapAssignments as assessed_count' => function ($q) use ($userId) {
                            $q->where('assessor_id', $userId)
                                ->whereNotNull('skill_gap_assessment_id');
                        },
                    ])
                    ->orderBy('name');
            })
            ->columns([
                TextColumn::make('id')
                    ->label('Vendor ID')
                    ->formatStateUsing(fn ($state): string => '#' . $state)
                    ->badge()
                    ->color('gray'),
                TextColumn::make('name')
                    ->label('Vendor / Company')
                    ->weight('bold')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('total_assigned')
                    ->label('Total Candidates')
                    ->alignCenter()
                    ->formatStateUsing(fn ($state): string => number_format((int) $state))
                    ->weight('semibold'),
                TextColumn::make('pending_count')
                    ->label('Pending Assessment')
                    ->alignCenter()
                    ->badge()
                    ->color('warning')
                    ->formatStateUsing(fn ($state): string => number_format((int) $state)),
                TextColumn::make('assessed_count')
                    ->label('Completed Assessed')
                    ->alignCenter()
                    ->badge()
                    ->color('success')
                    ->formatStateUsing(fn ($state): string => number_format((int) $state)),
                TextColumn::make('completion_rate')
                    ->label('Completion %')
                    ->alignCenter()
                    ->state(function (Vendor $record): string {
                        $total = (int) ($record->total_assigned ?? 0);
                        $assessed = (int) ($record->assessed_count ?? 0);
                        if ($total <= 0) {
                            return '0.0%';
                        }
                        return number_format(($assessed / $total) * 100, 1) . '%';
                    })
                    ->badge()
                    ->color(function (string $state): string {
                        $val = (float) rtrim($state, '%');
                        return match (true) {
                            $val >= 100 => 'success',
                            $val > 0 => 'info',
                            default => 'gray',
                        };
                    }),
            ])
            ->paginated(false)
            ->recordActions([
                Action::make('viewInQueue')
                    ->label('View in queue')
                    ->icon('heroicon-o-arrow-right')
                    ->url(fn (Vendor $record): string => MyAssessmentQueue::getUrl([
                        'activeTab' => 'all',
                        'vendor_id' => $record->id,
                    ]))
                    ->visible(fn (): bool => !$isSuperAdmin),
            ])
            ->headerActions([
                Action::make('openQueue')
                    ->label('Open assessment queue')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('primary')
                    ->url(fn (): string => MyAssessmentQueue::getUrl(['activeTab' => 'all']))
                    ->visible(fn (): bool => !$isSuperAdmin),
            ]);
    }
}
