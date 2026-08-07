<?php

namespace App\Filament\Resources\VendorEmployees\Tables;

use App\Models\SkillGapAssessment;
use App\Models\VendorEmployee;
use App\Models\VendorSkillGapAssignment;
use App\Models\JobRole;
use App\Models\Vendor;
use App\Support\VendorEmployeeMerger;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class VendorEmployeesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->persistFiltersInSession()
            ->persistSearchInSession()
            ->columns([
                TextColumn::make('vendor.name')
                    ->label('Vendor')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('jobRole.name')
                    ->label('Job Role')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('employee_ref_no')
                    ->label('Employee ID')
                    ->searchable(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('reports')
                    ->label('Reports')
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'success' : 'gray')
                    ->state(fn (VendorEmployee $record): int => SkillGapAssessment::where('vendor_employee_id', $record->id)->count()),
                TextColumn::make('gate_pass_no')
                    ->searchable(),
                TextColumn::make('gender')
                    ->searchable(),
                TextColumn::make('basic_qualification')
                    ->searchable(),
                TextColumn::make('grade')
                    ->searchable(),
                TextColumn::make('plant_area_location')
                    ->searchable(),
                TextColumn::make('department')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('designation')
                    ->searchable(),
                TextColumn::make('trade')
                    ->searchable(),
                TextColumn::make('id_type')
                    ->searchable(),
                TextColumn::make('id_proof_no')
                    ->searchable(),
                TextColumn::make('phone_number')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('vendor_id')
                    ->label('Vendor')
                    ->options(fn (): array => Vendor::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->preload()
                    ->default(fn () => session('sga.active_vendor_id'))
                    ->query(function (Builder $query, array $data): Builder {
                        $vendorId = $data['value'] ?? null;

                        if (filled($vendorId)) {
                            session(['sga.active_vendor_id' => (int) $vendorId]);

                            return $query->where('vendor_id', $vendorId);
                        }

                        session()->forget('sga.active_vendor_id');

                        return $query;
                    }),
                SelectFilter::make('job_role_id')
                    ->label('Job role')
                    ->options(fn (): array => JobRole::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->preload(),
                SelectFilter::make('department')
                    ->label('Department')
                    ->options(fn (): array => VendorEmployee::query()
                        ->whereNotNull('department')
                        ->where('department', '!=', '')
                        ->orderBy('department')
                        ->distinct()
                        ->pluck('department', 'department')
                        ->all())
                    ->searchable(),
                Filter::make('duplicate_names')
                    ->label('Duplicate names (same vendor)')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereExists(function ($sub) {
                        $sub->selectRaw('1')
                            ->from('vendor_employees as dup')
                            ->whereColumn('dup.vendor_id', 'vendor_employees.vendor_id')
                            ->whereColumn('dup.id', '!=', 'vendor_employees.id')
                            ->whereRaw('LOWER(TRIM(dup.name)) = LOWER(TRIM(vendor_employees.name))');
                    })),
                Filter::make('has_assessment')
                    ->label('Has skill gap report')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereHas('assessments')),
                Filter::make('no_assessment')
                    ->label('No skill gap report yet')
                    ->toggle()
                    ->query(fn (Builder $query): Builder => $query->whereDoesntHave('assessments')),
            ])
            ->filtersFormColumns(2)
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    self::mergeBulkAction(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    protected static function mergeBulkAction(): BulkAction
    {
        return BulkAction::make('mergeDuplicates')
            ->label('Merge selected')
            ->icon('heroicon-o-arrows-pointing-in')
            ->color('warning')
            ->modalHeading('Merge selected employees')
            ->modalDescription('Choose the record to KEEP. Every skill gap report and assignment belonging to the others will be moved onto the kept record, blank details are filled in from the others, then the duplicates are removed. This cannot be undone.')
            ->modalSubmitActionLabel('Merge')
            ->schema(fn (Collection $records): array => [
                Radio::make('keeper_id')
                    ->label('Keep this record (others merge into it)')
                    ->options(self::recordOptions($records))
                    ->default(self::suggestedKeeperId($records))
                    ->required(),
            ])
            ->action(function (Collection $records, array $data): void {
                if ($records->count() < 2) {
                    Notification::make()
                        ->title('Select at least two employees to merge.')
                        ->warning()
                        ->send();

                    return;
                }

                if ($records->pluck('vendor_id')->unique()->count() > 1) {
                    Notification::make()
                        ->title('All selected employees must belong to the same vendor.')
                        ->warning()
                        ->send();

                    return;
                }

                $keeper = $records->first(fn (VendorEmployee $r): bool => (int) $r->id === (int) ($data['keeper_id'] ?? 0));

                if (! $keeper) {
                    Notification::make()
                        ->title('Please choose which record to keep.')
                        ->warning()
                        ->send();

                    return;
                }

                $losers = $records->reject(fn (VendorEmployee $r): bool => (int) $r->id === (int) $keeper->id);

                $stats = VendorEmployeeMerger::merge($keeper, $losers);

                Notification::make()
                    ->title('Employees merged')
                    ->body(sprintf(
                        'Kept "%s" (#%d). Removed %d duplicate(s); moved %d report(s) and %d assignment(s).',
                        $keeper->name,
                        $keeper->id,
                        $stats['losers_removed'],
                        $stats['assessments_moved'],
                        $stats['assignments_moved'],
                    ))
                    ->success()
                    ->send();
            })
            ->deselectRecordsAfterCompletion();
    }

    /**
     * @param  Collection<int, VendorEmployee>  $records
     * @return array<int, string>
     */
    protected static function recordOptions(Collection $records): array
    {
        return $records->mapWithKeys(function (VendorEmployee $record): array {
            $reports = SkillGapAssessment::where('vendor_employee_id', $record->id)->count();
            $assignments = VendorSkillGapAssignment::where('vendor_employee_id', $record->id)->count();

            $label = sprintf(
                '%s — Employee ID: %s — %s — %d report(s), %d assignment(s)',
                $record->name ?: '(no name)',
                $record->employee_ref_no ?: '—',
                $record->vendor?->name ?? '—',
                $reports,
                $assignments,
            );

            return [$record->id => $label];
        })->all();
    }

    /**
     * Suggest the record with the most reports + assignments (tie-break oldest).
     *
     * @param  Collection<int, VendorEmployee>  $records
     */
    protected static function suggestedKeeperId(Collection $records): ?int
    {
        return $records
            ->sortBy([
                fn (VendorEmployee $r): int => -(
                    SkillGapAssessment::where('vendor_employee_id', $r->id)->count()
                    + VendorSkillGapAssignment::where('vendor_employee_id', $r->id)->count()
                ),
                fn (VendorEmployee $r): int => (int) $r->id,
            ])
            ->first()?->id;
    }
}
