<?php

namespace App\Filament\Concerns;

use App\Models\SkillGapAssessment;
use App\Models\Vendor;
use App\Models\VendorSkillGapAssignment;
use App\Support\SkillGapAuthorization;
use Filament\Actions\Action;
use Filament\Forms\Components\ViewField;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

trait ChoosesSkillGapVendorScope
{
    /**
     * Selected vendor IDs. Empty array after confirmation means "all vendors".
     *
     * @var list<int>
     */
    public array $queueVendorIds = [];

    /** @deprecated Use $queueVendorIds. Kept for pages still reading a single id. */
    public ?int $queueVendorId = null;

    public bool $vendorScopeConfirmed = false;

    public function getSelectedVendorLabel(): string
    {
        if (! $this->vendorScopeConfirmed) {
            return 'Vendor not selected';
        }

        if ($this->queueVendorIds === []) {
            return 'All vendors';
        }

        if (count($this->queueVendorIds) === 1) {
            return Vendor::query()->whereKey($this->queueVendorIds[0])->value('name')
                ?? 'Selected vendor';
        }

        $names = Vendor::query()
            ->whereIn('id', $this->queueVendorIds)
            ->orderBy('name')
            ->pluck('name')
            ->all();

        if ($names === []) {
            return count($this->queueVendorIds).' vendors';
        }

        if (count($names) <= 2) {
            return implode(', ', $names);
        }

        return $names[0].', '.$names[1].' +'.(count($names) - 2).' more';
    }

    protected function chooseVendorHeaderAction(): Action
    {
        return Action::make('chooseVendor')
            ->label(fn (): string => $this->vendorScopeConfirmed
                ? 'Change vendors'
                : 'Select vendors')
            ->icon('heroicon-o-building-office-2')
            ->color('gray')
            ->modalHeading('Select vendor(s)')
            ->modalDescription('Select one or more company cards. Use All vendors to include everyone you can access.')
            ->modalSubmitActionLabel('Show records')
            ->modalWidth('5xl')
            ->modalCancelAction(false)
            ->closeModalByClickingAway(false)
            ->closeModalByEscaping(false)
            ->modalCloseButton(false)
            ->fillForm(fn (): array => [
                'vendor_scope' => $this->vendorScopeFormValue(),
            ])
            ->schema([
                ViewField::make('vendor_scope')
                    ->hiddenLabel()
                    ->disableLabel()
                    ->view('filament.forms.components.vendor-scope-cards')
                    ->viewData(fn (): array => [
                        'cards' => $this->vendorScopeCardData(),
                        'helperText' => $this->vendorScopeHelperText(),
                    ])
                    ->required()
                    ->rules(['required', 'array', 'min:1']),
            ])
            ->action(function (array $data): void {
                $raw = $data['vendor_scope'] ?? [];

                if (is_string($raw)) {
                    $raw = [$raw];
                }

                if (! is_array($raw) || $raw === []) {
                    throw ValidationException::withMessages([
                        'mountedActionsData.0.vendor_scope' => 'Select at least one vendor (or All vendors).',
                    ]);
                }

                $selected = collect($raw)
                    ->map(fn ($v) => (string) $v)
                    ->filter(fn (string $v) => $v !== '')
                    ->unique()
                    ->values();

                if ($selected->contains('all') || $selected->isEmpty()) {
                    $this->queueVendorIds = [];
                    $this->queueVendorId = null;
                    session()->forget('sga.active_vendor_id');
                    session(['sga.active_vendor_ids' => []]);
                    session(['sga.scope_confirmed' => true]);
                } else {
                    $ids = $selected
                        ->filter(fn (string $v) => ctype_digit($v) || is_numeric($v))
                        ->map(fn (string $v) => (int) $v)
                        ->unique()
                        ->values()
                        ->all();

                    if ($ids === []) {
                        throw ValidationException::withMessages([
                            'mountedActionsData.0.vendor_scope' => 'Select at least one vendor (or All vendors).',
                        ]);
                    }

                    $this->queueVendorIds = $ids;
                    $this->queueVendorId = count($ids) === 1 ? $ids[0] : null;
                    session(['sga.active_vendor_ids' => $ids]);
                    session(['sga.scope_confirmed' => true]);
                    if (count($ids) === 1) {
                        session(['sga.active_vendor_id' => $ids[0]]);
                    } else {
                        session()->forget('sga.active_vendor_id');
                    }
                }

                $this->vendorScopeConfirmed = true;

                if (method_exists($this, 'resetTable')) {
                    $this->resetTable();
                }

                if (property_exists($this, 'activeTab') || method_exists($this, 'getTabs')) {
                    $this->dispatch('$refresh');
                }
            });
    }

    /**
     * @return list<string>
     */
    protected function vendorScopeFormValue(): array
    {
        if ($this->queueVendorIds === []) {
            return ['all'];
        }

        return array_map(strval(...), $this->queueVendorIds);
    }

    /**
     * Card data for the vendor picker modal.
     *
     * @return list<array{value: string, title: string, subtitle: string, logo_url: ?string, is_all: bool}>
     */
    protected function vendorScopeCardData(): array
    {
        $cards = [
            [
                'value' => 'all',
                'title' => 'All vendors',
                'subtitle' => $this->allVendorsDescription(),
                'logo_url' => null,
                'is_all' => true,
            ],
        ];

        $vendors = Vendor::query()
            ->whereIn('id', $this->availableVendorIdsForCurrentUser())
            ->orderBy('name')
            ->get(['id', 'name', 'logo_path']);

        foreach ($vendors as $vendor) {
            $cards[] = [
                'value' => (string) $vendor->id,
                'title' => $vendor->name,
                'subtitle' => $this->vendorScopeCountDescription((int) $vendor->id),
                'logo_url' => $vendor->logo_url,
                'is_all' => false,
            ];
        }

        return $cards;
    }

    protected function openVendorScopeModalOnMount(): void
    {
        if ($this->vendorScopeConfirmed) {
            return;
        }

        $this->js(<<<'JS'
            queueMicrotask(() => {
                try {
                    $wire.mountAction('chooseVendor')
                } catch (e) {
                    setTimeout(() => $wire.mountAction('chooseVendor'), 100)
                }
            })
        JS);
    }

    public function openChooseVendorIfNeeded(): void
    {
        if ($this->vendorScopeConfirmed) {
            return;
        }

        if (filled($this->mountedActions ?? [])) {
            return;
        }

        $this->mountAction('chooseVendor');
    }

    protected function vendorScopeHelperText(): string
    {
        $user = Auth::user();

        if (SkillGapAuthorization::isSuperAdmin($user)) {
            return 'Click cards to multi-select companies. All vendors includes every company you can access.';
        }

        if (SkillGapAuthorization::hasAssignedAssessments($user)) {
            return 'Click one or more assigned vendor cards. Only vendors assigned to you are listed.';
        }

        return 'Click one or more vendor cards linked to your skill gap assessments.';
    }

    protected function allVendorsDescription(): string
    {
        $user = Auth::user();

        if (SkillGapAuthorization::isSuperAdmin($user)) {
            return 'Show assessments / roster rows for every vendor.';
        }

        if (SkillGapAuthorization::hasAssignedAssessments($user)) {
            return 'Show every vendor employee assigned to you across all vendors.';
        }

        return 'Show all of your assessments across every vendor you have worked on.';
    }

    protected function vendorScopeCountDescription(int $vendorId): string
    {
        $user = Auth::user();

        if (SkillGapAuthorization::hasAssignedAssessments($user) && ! SkillGapAuthorization::isSuperAdmin($user)) {
            $count = VendorSkillGapAssignment::query()
                ->where('assessor_id', $user->id)
                ->where('vendor_id', $vendorId)
                ->count();

            return "{$count} assigned employee(s)";
        }

        $query = SkillGapAssessment::query()
            ->whereHas('vendorEmployee', fn (Builder $q) => $q->where('vendor_id', $vendorId));

        if (! SkillGapAuthorization::isSuperAdmin($user)) {
            $query->where('assessor_id', $user->id);
        }

        $count = $query->count();

        return "{$count} assessment(s)";
    }

    /**
     * @return list<int>
     */
    protected function availableVendorIdsForCurrentUser(): array
    {
        $user = Auth::user();

        if (! $user) {
            return [];
        }

        if (SkillGapAuthorization::isSuperAdmin($user)) {
            return Vendor::query()
                ->orderBy('id')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();
        }

        if (SkillGapAuthorization::hasAssignedAssessments($user)) {
            return VendorSkillGapAssignment::query()
                ->where('assessor_id', $user->id)
                ->whereNotNull('vendor_id')
                ->distinct()
                ->orderBy('vendor_id')
                ->pluck('vendor_id')
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();
        }

        return SkillGapAssessment::query()
            ->where('assessor_id', $user->id)
            ->whereHas('vendorEmployee', fn (Builder $q) => $q->whereNotNull('vendor_id'))
            ->with('vendorEmployee:id,vendor_id')
            ->get()
            ->pluck('vendorEmployee.vendor_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    protected function applyVendorScopeToAssessmentQuery(Builder $query): Builder
    {
        if (! $this->vendorScopeConfirmed) {
            return $query->whereRaw('0 = 1');
        }

        if ($this->queueVendorIds !== []) {
            $query->whereHas(
                'vendorEmployee',
                fn (Builder $employeeQuery): Builder => $employeeQuery->whereIn('vendor_id', $this->queueVendorIds),
            );
        }

        return $query;
    }

    protected function applyVendorScopeToAssignmentQuery(Builder $query): Builder
    {
        if (! $this->vendorScopeConfirmed) {
            return $query->whereRaw('0 = 1');
        }

        if ($this->queueVendorIds !== []) {
            $query->whereIn('vendor_id', $this->queueVendorIds);
        }

        return $query;
    }

    /**
     * Restore previous vendor selection from session, URL query, or auto-select if single vendor.
     * Only opens modal if multiple vendors exist and no prior selection is found.
     */
    protected function restoreOrInitializeVendorScope(): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $available = $this->availableVendorIdsForCurrentUser();

        // 1. If URL specifies vendor_id, prioritize it
        $reqVendorId = request()->query('vendor_id');
        if ($reqVendorId && in_array((int) $reqVendorId, $available, true)) {
            $singleId = (int) $reqVendorId;
            $this->queueVendorIds = [$singleId];
            $this->queueVendorId = $singleId;
            $this->vendorScopeConfirmed = true;
            session([
                'sga.active_vendor_ids' => [$singleId],
                'sga.active_vendor_id' => $singleId,
                'sga.scope_confirmed' => true,
            ]);
            return;
        }

        // 2. If user only has access to exactly one vendor, auto-select it immediately without popup
        if (count($available) === 1) {
            $singleId = $available[0];
            $this->queueVendorIds = [$singleId];
            $this->queueVendorId = $singleId;
            $this->vendorScopeConfirmed = true;
            session([
                'sga.active_vendor_ids' => [$singleId],
                'sga.active_vendor_id' => $singleId,
                'sga.scope_confirmed' => true,
            ]);
            return;
        }

        // 3. Check if session already has confirmed vendor scope
        if (session('sga.scope_confirmed', false)) {
            $storedIds = session('sga.active_vendor_ids');

            // Empty array in session means 'All vendors' was selected
            if (is_array($storedIds) && empty($storedIds)) {
                $this->queueVendorIds = [];
                $this->queueVendorId = null;
                $this->vendorScopeConfirmed = true;
                return;
            }

            if (is_array($storedIds) && !empty($storedIds)) {
                $valid = array_values(array_intersect($storedIds, $available));
                if ($valid !== []) {
                    $this->queueVendorIds = $valid;
                    $this->queueVendorId = count($valid) === 1 ? $valid[0] : null;
                    $this->vendorScopeConfirmed = true;
                    return;
                }
            }
        }

        // 4. First time visiting with multiple vendors: require selection and open modal
        $this->vendorScopeConfirmed = false;
        $this->queueVendorIds = [];
        $this->queueVendorId = null;
        $this->openVendorScopeModalOnMount();
    }

    /**
     * Reset scope selection (page mount helper).
     */
    protected function resetVendorScopeSelection(): void
    {
        $this->vendorScopeConfirmed = false;
        $this->queueVendorIds = [];
        $this->queueVendorId = null;
        session()->forget('sga.scope_confirmed');
        session()->forget('sga.active_vendor_ids');
        session()->forget('sga.active_vendor_id');
    }
}
