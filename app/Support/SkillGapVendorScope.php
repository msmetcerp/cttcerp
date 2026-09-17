<?php

namespace App\Support;

use App\Models\Vendor;

class SkillGapVendorScope
{
    public static function getSessionVendorLabel(): string
    {
        if (! session('sga.scope_confirmed', false)) {
            return 'Vendor not selected';
        }

        $ids = session('sga.active_vendor_ids', []);

        return self::formatVendorLabel(is_array($ids) ? $ids : []);
    }

    /**
     * @param list<int> $vendorIds
     */
    public static function formatVendorLabel(array $vendorIds): string
    {
        if ($vendorIds === []) {
            return 'All vendors';
        }

        if (count($vendorIds) === 1) {
            return Vendor::query()->whereKey($vendorIds[0])->value('name')
                ?? 'Selected vendor';
        }

        $names = Vendor::query()
            ->whereIn('id', $vendorIds)
            ->orderBy('name')
            ->pluck('name')
            ->all();

        if ($names === []) {
            return count($vendorIds).' vendors';
        }

        if (count($names) <= 2) {
            return implode(', ', $names);
        }

        return $names[0].', '.$names[1].' +'.(count($names) - 2).' more';
    }
}
