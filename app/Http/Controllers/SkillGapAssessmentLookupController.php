<?php

namespace App\Http\Controllers;

use App\Models\JobRole;
use App\Models\Vendor;
use App\Models\VendorEmployee;
use App\Support\SkillGapAuthorization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class SkillGapAssessmentLookupController extends Controller
{
    private const LIMIT = 50;

    public function vendors(Request $request): JsonResponse
    {
        $this->authorizeLookup();

        $search = trim((string) $request->query('q', ''));
        $selectedId = $request->integer('selected') ?: null;

        $query = Vendor::query()->orderBy('name');

        if (Schema::hasColumn('vendors', 'is_active')) {
            $query->where(function ($builder) {
                $builder->where('is_active', true)->orWhereNull('is_active');
            });
        }

        if ($search !== '') {
            $query->where('name', 'like', '%' . $search . '%');
        }

        $results = $query
            ->limit(self::LIMIT)
            ->get(['id', 'name'])
            ->map(fn (Vendor $vendor): array => [
                'value' => (string) $vendor->id,
                'text' => $vendor->name,
            ])
            ->values();

        if ($selectedId) {
            $results = $this->ensureSelectedOption(
                $results,
                (string) $selectedId,
                fn () => Vendor::query()->whereKey($selectedId)->value('name')
            );
        }

        return response()->json(['results' => $results]);
    }

    public function employees(Request $request): JsonResponse
    {
        $this->authorizeLookup();

        $request->validate([
            'vendor_id' => ['required', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
            'selected' => ['nullable', 'integer'],
        ]);

        $vendorId = $request->integer('vendor_id');
        $search = trim((string) $request->query('q', ''));
        $selectedId = $request->integer('selected') ?: null;

        $query = VendorEmployee::query()
            ->where('vendor_id', $vendorId)
            ->orderBy('name');

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder
                    ->where('name', 'like', '%' . $search . '%')
                    ->orWhere('employee_ref_no', 'like', '%' . $search . '%')
                    ->orWhere('gate_pass_no', 'like', '%' . $search . '%');
            });
        }

        $results = $query
            ->limit(self::LIMIT)
            ->get(['id', 'name', 'employee_ref_no'])
            ->map(fn (VendorEmployee $employee): array => [
                'value' => (string) $employee->id,
                'text' => $this->formatEmployeeLabel($employee),
            ])
            ->values();

        if ($selectedId) {
            $results = $this->ensureSelectedOption(
                $results,
                (string) $selectedId,
                function () use ($selectedId) {
                    $employee = VendorEmployee::query()
                        ->select(['id', 'name', 'employee_ref_no'])
                        ->find($selectedId);

                    return $employee ? $this->formatEmployeeLabel($employee) : null;
                }
            );
        }

        return response()->json(['results' => $results]);
    }

    public function jobRoles(Request $request): JsonResponse
    {
        $this->authorizeLookup();

        $search = trim((string) $request->query('q', ''));
        $selectedId = $request->integer('selected') ?: null;

        $query = JobRole::query()->orderBy('name');

        if ($search !== '') {
            $query->where('name', 'like', '%' . $search . '%');
        }

        $results = $query
            ->limit(self::LIMIT)
            ->get(['id', 'name'])
            ->map(fn (JobRole $role): array => [
                'value' => (string) $role->id,
                'text' => $role->name,
            ])
            ->values();

        if ($selectedId) {
            $results = $this->ensureSelectedOption(
                $results,
                (string) $selectedId,
                fn () => JobRole::query()->whereKey($selectedId)->value('name')
            );
        }

        return response()->json(['results' => $results]);
    }

    public function companyBpNames(Request $request): JsonResponse
    {
        $this->authorizeLookup();

        $request->validate([
            'vendor_id' => ['required', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
            'selected' => ['nullable', 'string', 'max:255'],
        ]);

        $vendor = Vendor::query()->findOrFail($request->integer('vendor_id'));
        $search = mb_strtolower(trim((string) $request->query('q', '')));
        $selected = trim((string) $request->query('selected', ''));

        $options = collect([$vendor->name])
            ->merge($vendor->partner_names ?? [])
            ->filter()
            ->unique()
            ->values();

        if ($search !== '') {
            $options = $options->filter(
                fn (string $name): bool => str_contains(mb_strtolower($name), $search)
            )->values();
        }

        $results = $options
            ->take(self::LIMIT)
            ->map(fn (string $name): array => [
                'value' => $name,
                'text' => $name,
            ])
            ->values();

        if ($selected !== '' && !$results->contains(fn (array $row): bool => $row['value'] === $selected)) {
            $results->prepend([
                'value' => $selected,
                'text' => $selected,
            ]);
        }

        return response()->json(['results' => $results]);
    }

    private function authorizeLookup(): void
    {
        $user = auth()->user();

        if (
            !$user
            || !(
                SkillGapAuthorization::isSuperAdmin($user)
                || SkillGapAuthorization::canAssess($user)
                || SkillGapAuthorization::hasAssignedAssessments($user)
            )
        ) {
            abort(403);
        }
    }

    private function formatEmployeeLabel(VendorEmployee $employee): string
    {
        $label = $employee->name;

        if ($employee->employee_ref_no) {
            $label .= ' (' . $employee->employee_ref_no . ')';
        }

        return $label;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, array{value: string, text: string}>  $results
     * @return \Illuminate\Support\Collection<int, array{value: string, text: string}>
     */
    private function ensureSelectedOption($results, string $selectedValue, callable $labelResolver)
    {
        if ($results->contains(fn (array $row): bool => $row['value'] === $selectedValue)) {
            return $results;
        }

        $label = $labelResolver();

        if (!$label) {
            return $results;
        }

        return $results->prepend([
            'value' => $selectedValue,
            'text' => $label,
        ]);
    }
}
